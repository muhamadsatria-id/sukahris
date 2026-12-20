<?php

namespace App\Support;

use App\Models\AppSetting;
use App\Models\AttendanceCorrection;
use App\Models\Employee;
use Illuminate\Support\Carbon;

class CorrectionRules
{
    /** @return list<string> */
    public static function checkFormData(array $raw, ?int $ignoreId = null): array
    {
        $employee = ! empty($raw['employee_id']) ? Employee::query()->find($raw['employee_id']) : null;

        if (! $employee || blank($raw['attendance_date'] ?? null)) {
            return [];
        }

        $errors = [];
        $date = Carbon::parse($raw['attendance_date'])->startOfDay();
        $type = $raw['type'] ?? null;
        $type = $type instanceof \BackedEnum ? $type->value : $type;
        $skip = (bool) ($raw['skip_rules'] ?? false) && (bool) auth()->user()?->can('approval_rules.override');

        if ($date->isFuture()) {
            $errors[] = 'Tanggal absen susulan tidak boleh di masa depan.';
        }

        $max = (int) AppSetting::current()->max_days_late_submission;
        if (! $skip && $max > 0 && $date->lt(today()->subDays($max))) {
            $errors[] = "Absen susulan hanya bisa diajukan maksimal H+{$max} (paling lama tanggal ".today()->subDays($max)->translatedFormat('d F Y').').';
        }

        $needIn = in_array($type, ['missed_check_in', 'both'], true);
        $needOut = in_array($type, ['missed_check_out', 'both'], true);

        if ($needIn && blank($raw['check_in_time'] ?? null)) {
            $errors[] = 'Jam masuk wajib diisi.';
        }
        if ($needOut && blank($raw['check_out_time'] ?? null)) {
            $errors[] = 'Jam pulang wajib diisi.';
        }
        if ($type === 'both' && filled($raw['check_in_time'] ?? null) && filled($raw['check_out_time'] ?? null)
            && strcmp((string) $raw['check_out_time'], (string) $raw['check_in_time']) <= 0) {
            $errors[] = 'Jam pulang harus setelah jam masuk.';
        }

        $dup = AttendanceCorrection::query()->where('employee_id', $employee->getKey())
            ->whereDate('attendance_date', $date->toDateString())->where('status', 'pending')
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists();

        if ($dup) {
            $errors[] = 'Sudah ada pengajuan absen susulan yang menunggu persetujuan untuk tanggal ini.';
        }

        return $errors;
    }
}
