<?php

namespace App\Support;

use App\Models\AppSetting;
use App\Models\Employee;
use App\Models\Overtime;
use Illuminate\Support\Carbon;

class OvertimeRules
{
    /** @return list<string> */
    public static function checkFormData(array $raw, ?int $ignoreId = null): array
    {
        $employee = ! empty($raw['employee_id']) ? Employee::query()->find($raw['employee_id']) : null;

        if (! $employee || blank($raw['date'] ?? null) || blank($raw['start_time'] ?? null) || blank($raw['end_time'] ?? null)) {
            return [];
        }

        $errors = [];
        $date = Carbon::parse($raw['date'])->startOfDay();
        $data = OvertimeService::normalizeManual($raw, false);
        $start = $data['start_at'];
        $end = $data['end_at'];
        $minutes = (int) $data['total_minutes'];
        $skip = (bool) ($raw['skip_rules'] ?? false) && (bool) auth()->user()?->can('approval_rules.override');

        if ($date->isFuture()) {
            $errors[] = 'Tanggal lembur tidak boleh di masa depan.';
        }

        $max = (int) AppSetting::current()->max_days_overtime_submission;
        if (! $skip && $max > 0 && $date->lt(today()->subDays($max))) {
            $errors[] = "Lembur hanya bisa diinput maksimal H+{$max} (paling lama tanggal ".today()->subDays($max)->translatedFormat('d F Y').').';
        }

        if ($minutes < OvertimeService::minMinutes()) {
            $errors[] = 'Durasi lembur minimal '.OvertimeService::minMinutes().' menit (diisi '.$minutes.' menit).';
        }

        if ($minutes > 16 * 60) {
            $errors[] = 'Durasi lembur melebihi 16 jam, periksa kembali jam mulai dan selesai.';
        }

        $overlap = Overtime::query()->where('employee_id', $employee->getKey())
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->whereNotIn('status', ['rejected', 'cancelled', 'expired'])
            ->whereNotNull('start_at')
            ->where('start_at', '<', $end)
            ->where(fn ($q) => $q->whereNull('end_at')->orWhere('end_at', '>', $start))
            ->exists();

        if ($overlap) {
            $errors[] = 'Bentrok dengan data lembur lain pada rentang waktu tersebut.';
        }

        return $errors;
    }
}
