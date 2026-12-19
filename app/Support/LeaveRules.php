<?php

namespace App\Support;

use App\Models\Employee;
use App\Models\Leave;
use App\Models\LeaveType;
use Illuminate\Support\Carbon;

/** Validasi pengajuan izin/cuti (dipakai form web, dan nanti API mobile). */
class LeaveRules
{
    /** @return list<string> daftar pelanggaran aturan (kosong = lolos) */
    public static function check(Employee $employee, LeaveType $type, Carbon $start, Carbon $end, float $days, bool $hasAttachment, ?int $ignoreId = null, bool $skipTiming = false): array
    {
        $errors = [];
        $start = $start->copy()->startOfDay();
        $end = $end->copy()->startOfDay();

        if (! $type->is_active) {
            $errors[] = 'Jenis izin/cuti ini sedang tidak aktif.';
        }

        if ($end->lt($start)) {
            return ['Tanggal selesai tidak boleh sebelum tanggal mulai.'];
        }

        if ($type->gender_restriction && ($employee->gender?->value !== $type->gender_restriction)) {
            $errors[] = 'Jenis ini khusus karyawan '.($type->gender_restriction === 'female' ? 'perempuan' : 'laki-laki').'.';
        }

        if ($type->min_service_months && $employee->join_date) {
            $eligible = $employee->join_date->copy()->addMonths((int) $type->min_service_months);
            if ($eligible->gt($start)) {
                $errors[] = "Belum memenuhi masa kerja minimal {$type->min_service_months} bulan (berhak mulai ".$eligible->translatedFormat('d F Y').').';
            }
        }

        if ($days <= 0) {
            $errors[] = 'Rentang tanggal hanya berisi akhir pekan / hari libur, tidak perlu mengajukan.';
        }

        if ($type->max_days_per_request && $days > (float) $type->max_days_per_request) {
            $errors[] = "Maksimal {$type->max_days_per_request} hari per pengajuan (diajukan {$days} hari).";
        }

        if (! $skipTiming) {
            if ($type->min_days_before_annual_leave !== null) {
                $latest = today()->addDays((int) $type->min_days_before_annual_leave);
                if ($start->lt($latest)) {
                    $errors[] = "Harus diajukan minimal H-{$type->min_days_before_annual_leave} sebelum tanggal mulai (tanggal mulai paling cepat ".$latest->translatedFormat('d F Y').').';
                }
            }

            if ($type->max_days_after_sick_leave !== null) {
                $deadline = $end->copy()->addDays((int) $type->max_days_after_sick_leave);
                if (today()->gt($deadline)) {
                    $errors[] = "Hanya bisa diajukan maksimal H+{$type->max_days_after_sick_leave} setelah tanggal tidak masuk (batas ".$deadline->translatedFormat('d F Y').').';
                }
            }
        }

        if ($type->require_attachment && ! $hasAttachment) {
            $errors[] = 'Jenis ini wajib melampirkan foto / surat keterangan.';
        }

        $overlap = Leave::query()
            ->where('employee_id', $employee->getKey())
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->whereIn('status', ['pending', 'approved'])
            ->whereDate('start_date', '<=', $end->toDateString())
            ->whereDate('end_date', '>=', $start->toDateString())
            ->first();

        if ($overlap) {
            $errors[] = 'Bentrok dengan pengajuan lain pada '.$overlap->start_date->translatedFormat('d M Y').' - '.$overlap->end_date->translatedFormat('d M Y').'.';
        }

        if ($type->deduct_annual_quota && $days > (float) $employee->annual_leave_quota) {
            $errors[] = 'Sisa kuota cuti tahunan '.self::fmt((float) $employee->annual_leave_quota)." hari tidak cukup untuk {$days} hari.";
        }

        return $errors;
    }

    /** @param array<string, mixed> $raw state mentah form */
    public static function checkFormData(array $raw, ?int $ignoreId = null): array
    {
        $employee = ! empty($raw['employee_id']) ? Employee::query()->find($raw['employee_id']) : null;
        $type = ! empty($raw['leave_type_id']) ? LeaveType::query()->find($raw['leave_type_id']) : null;

        if (! $employee || ! $type || blank($raw['start_date'] ?? null) || blank($raw['end_date'] ?? null)) {
            return []; // validasi "wajib diisi" ditangani form
        }

        $start = Carbon::parse($raw['start_date']);
        $end = Carbon::parse($raw['end_date']);
        $days = self::daysFor($employee, $type, $start, $end, $raw['total_days'] ?? null);
        $skip = (bool) ($raw['skip_rules'] ?? false) && (bool) auth()->user()?->can('approval_rules.override');

        return self::check($employee, $type, $start, $end, $days, ! empty($raw['attachment']), $ignoreId, $skip);
    }

    /** Jumlah hari: otomatis; khusus 1 hari boleh 0,5 (setengah hari). */
    public static function daysFor(Employee $employee, LeaveType $type, Carbon $start, Carbon $end, mixed $requested = null): float
    {
        $effective = WorkCalendar::effectiveDays($employee, $start, $end, (bool) $type->count_calendar_days);

        if ($start->isSameDay($end) && $effective >= 1 && is_numeric($requested) && (float) $requested > 0 && (float) $requested < 1) {
            return 0.5;
        }

        return $effective;
    }

    public static function normalize(array $data): array
    {
        $employee = ! empty($data['employee_id']) ? Employee::query()->find($data['employee_id']) : null;
        $type = ! empty($data['leave_type_id']) ? LeaveType::query()->find($data['leave_type_id']) : null;

        if ($employee && $type && filled($data['start_date'] ?? null) && filled($data['end_date'] ?? null)) {
            $data['total_days'] = self::daysFor($employee, $type, Carbon::parse($data['start_date']), Carbon::parse($data['end_date']), $data['total_days'] ?? null);
        }

        return $data;
    }

    public static function hint(mixed $typeId): ?string
    {
        $t = $typeId ? LeaveType::query()->find($typeId) : null;
        if (! $t) {
            return null;
        }

        $p = [];
        if ($t->duration_text) {
            $p[] = 'Jatah/durasi: '.$t->duration_text;
        }
        if ($t->description) {
            $p[] = $t->description;
        }
        if ($t->max_days_per_request) {
            $p[] = "Maks. {$t->max_days_per_request} hari";
        }
        if ($t->min_days_before_annual_leave !== null) {
            $p[] = "Ajukan minimal H-{$t->min_days_before_annual_leave}";
        }
        if ($t->max_days_after_sick_leave !== null) {
            $p[] = "Boleh diajukan sampai H+{$t->max_days_after_sick_leave} setelah tidak masuk";
        }
        if ($t->require_attachment) {
            $p[] = 'Wajib lampiran';
        }
        if ($t->count_calendar_days) {
            $p[] = 'Dihitung hari kalender';
        }

        return implode(' • ', $p) ?: null;
    }

    private static function fmt(float $n): string
    {
        return rtrim(rtrim(number_format($n, 1, '.', ''), '0'), '.');
    }
}
