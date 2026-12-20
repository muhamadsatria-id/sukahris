<?php

namespace App\Support;

use App\Enums\ApprovalStatus;
use App\Models\Employee;
use App\Models\Overtime;
use App\Models\SystemSetting;
use Illuminate\Support\Carbon;

/**
 * Logika lembur (dipakai web admin dan nanti API mobile).
 *  - Karyawan boleh langsung absen lembur; persetujuan menyusul oleh approver.
 *  - Persetujuan susulan punya batas waktu (default 7 hari); lewat batas => Kedaluwarsa.
 *  - Opsional: "wajib disetujui sebelum dimulai" (overtime_require_pre_approval).
 */
class OvertimeService
{
    public static function requirePreApproval(): bool
    {
        return SystemSetting::bool('overtime_require_pre_approval', false);
    }

    public static function deadlineDays(): int
    {
        return max(1, (int) SystemSetting::get('overtime_approval_deadline_days', 7));
    }

    public static function minMinutes(): int
    {
        return max(0, (int) SystemSetting::get('overtime_min_minutes', 30));
    }

    /** Input manual (admin / pengajuan form): hitung menit, waktu mulai-selesai, dan batas persetujuan. */
    public static function normalizeManual(array $data, bool $creating): array
    {
        if (blank($data['date'] ?? null) || blank($data['start_time'] ?? null) || blank($data['end_time'] ?? null)) {
            return $data;
        }

        $date = Carbon::parse($data['date'])->startOfDay();
        $start = $date->copy()->setTimeFromTimeString((string) $data['start_time']);
        $end = $date->copy()->setTimeFromTimeString((string) $data['end_time']);

        if ($end->lte($start)) {
            $end->addDay(); // melewati tengah malam
        }

        $data['start_at'] = $start;
        $data['end_at'] = $end;
        $data['total_minutes'] = (int) $start->diffInMinutes($end);

        if ($creating) {
            $data['source'] = $data['source'] ?? 'manual';
            $data['expires_at'] = now()->addDays(self::deadlineDays());
        }

        return $data;
    }

    /** Absen mulai lembur. */
    public static function start(Employee $employee, ?float $lat = null, ?float $lng = null, ?string $photo = null, bool $mock = false): Overtime
    {
        if (! FeatureResolver::enabled($employee, 'show_overtime_attendance')) {
            throw new \RuntimeException('Fitur absen lembur tidak aktif untuk Anda.');
        }

        if (Overtime::query()->where('employee_id', $employee->getKey())->whereNotNull('start_at')->whereNull('end_at')->exists()) {
            throw new \RuntimeException('Masih ada lembur yang berlangsung. Selesaikan dulu sebelum memulai yang baru.');
        }

        $now = now();
        $fill = [
            'start_at' => $now, 'start_time' => $now->format('H:i:s'), 'date' => $now->toDateString(),
            'start_latitude' => $lat, 'start_longitude' => $lng, 'start_photo' => $photo, 'is_mock_location' => $mock,
        ];

        if (self::requirePreApproval()) {
            $request = Overtime::query()->where('employee_id', $employee->getKey())->whereDate('date', $now->toDateString())
                ->where('source', 'request')->where('status', 'approved')->whereNull('start_at')->first();

            if (! $request) {
                throw new \RuntimeException('Lembur harus disetujui sebelum dimulai. Ajukan lembur lebih dulu.');
            }

            $request->forceFill($fill)->save();

            return $request;
        }

        return Overtime::query()->create($fill + ['employee_id' => $employee->getKey(), 'source' => 'attendance', 'status' => ApprovalStatus::Pending]);
    }

    /** Absen selesai lembur. */
    public static function finish(Overtime $overtime, ?float $lat = null, ?float $lng = null, ?string $photo = null, bool $mock = false): Overtime
    {
        if (! $overtime->isOngoing()) {
            throw new \RuntimeException('Lembur ini tidak sedang berlangsung.');
        }

        $now = now();
        $minutes = (int) $overtime->start_at->diffInMinutes($now);

        $overtime->forceFill([
            'end_at' => $now, 'end_time' => $now->format('H:i:s'), 'total_minutes' => $minutes,
            'end_latitude' => $lat, 'end_longitude' => $lng, 'end_photo' => $photo,
            'is_mock_location' => $overtime->is_mock_location || $mock,
        ]);

        if ($minutes < self::minMinutes()) {
            $overtime->status = ApprovalStatus::Cancelled;
            $overtime->description = trim(($overtime->description ?? '').' [Durasi kurang dari minimal '.self::minMinutes().' menit, tidak dihitung]');
        } elseif ($overtime->source !== 'request') {
            $overtime->expires_at = $now->copy()->addDays(self::deadlineDays());
        }

        $overtime->save();

        return $overtime;
    }

    /** Menandai Kedaluwarsa pengajuan yang melewati batas persetujuan. @return int jumlah */
    public static function expireDue(): int
    {
        $due = Overtime::query()->where('status', 'pending')->whereNotNull('expires_at')->where('expires_at', '<', now())
            ->whereNotNull('end_at')->get();

        foreach ($due as $o) {
            $o->forceFill(['status' => ApprovalStatus::Expired, 'processed_at' => now()])->save();
        }

        if ($due->isNotEmpty()) {
            ActivityLogger::log('expired', "{$due->count()} pengajuan lembur kedaluwarsa (melewati batas persetujuan)", null, [], 'Lembur');
        }

        return $due->count();
    }

    public static function reopen(Overtime $overtime): void
    {
        $overtime->forceFill(['status' => ApprovalStatus::Pending, 'processed_at' => null, 'expires_at' => now()->addDays(self::deadlineDays())])->save();
        ActivityLogger::log('reopened', "Membuka kembali pengajuan lembur #{$overtime->getKey()}", $overtime, [], 'Lembur');
    }

    public static function format(int $minutes): string
    {
        return intdiv($minutes, 60).'j '.($minutes % 60).'m';
    }
}
