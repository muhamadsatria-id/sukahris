<?php

namespace App\Support;

class MobileMenu
{
    /** key (sama dengan kolom feature flag di app_settings) => label */
    public static function options(): array
    {
        return [
            'show_attendance' => 'Absensi',
            'show_auto_attendance' => 'Absen Otomatis',
            'show_late_submission' => 'Absen Susulan',
            'show_leave_permission' => 'Izin & Cuti',
            'show_overtime' => 'Lembur',
            'show_overtime_attendance' => 'Absen Lembur',
            'show_payslip' => 'Slip Gaji',
            'show_activity_log' => 'Riwayat Aktivitas',
        ];
    }
}
