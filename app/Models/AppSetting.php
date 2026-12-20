<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppSetting extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'show_attendance' => 'boolean',
            'show_auto_attendance' => 'boolean',
            'show_late_submission' => 'boolean',
            'show_leave_permission' => 'boolean',
            'show_overtime' => 'boolean',
            'show_overtime_attendance' => 'boolean',
            'show_payslip' => 'boolean',
            'show_activity_log' => 'boolean',
            'require_face_recognition' => 'boolean',
            'block_mock_location' => 'boolean',
            'maintenance_mode' => 'boolean',
            'max_days_late_submission' => 'integer',
            'max_days_overtime_submission' => 'integer',
        ];
    }

    /** Tabel ini singleton: selalu satu baris. */
    public static function current(): static
    {
        return static::query()->firstOrCreate([])->refresh();
    }
}
