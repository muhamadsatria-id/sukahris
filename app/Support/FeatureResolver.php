<?php

namespace App\Support;

use App\Models\AppSetting;
use App\Models\Employee;
use App\Models\FeatureRule;

/**
 * Menentukan fitur aplikasi mobile yang aktif untuk seorang karyawan.
 * Prioritas: aturan karyawan > aturan divisi > pengaturan global (Pengaturan Sistem > Aplikasi Mobile).
 * Dipakai API mobile untuk menampilkan / menyembunyikan menu & fitur (auto absen, absen lembur, dst.).
 */
class FeatureResolver
{
    /** @return array<string, string> kunci => label */
    public static function features(): array
    {
        return MobileMenu::options();
    }

    /** @return array<string, bool> */
    public static function forEmployee(Employee $employee): array
    {
        $global = AppSetting::current();
        $dept = $employee->department_id
            ? FeatureRule::query()->where('scope_type', 'department')->where('scope_id', $employee->department_id)->pluck('is_enabled', 'feature')
            : collect();
        $emp = FeatureRule::query()->where('scope_type', 'employee')->where('scope_id', $employee->getKey())->pluck('is_enabled', 'feature');

        $out = [];
        foreach (array_keys(self::features()) as $key) {
            $out[$key] = (bool) ($emp[$key] ?? $dept[$key] ?? $global->{$key} ?? true);
        }

        return $out;
    }

    public static function enabled(Employee $employee, string $feature): bool
    {
        return self::forEmployee($employee)[$feature] ?? false;
    }
}
