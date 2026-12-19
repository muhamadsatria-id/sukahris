<?php

namespace App\Providers;

use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Leave;
use App\Models\Overtime;
use App\Models\Payroll;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

/**
 * Alias morph supaya kolom *_type berisi 'employee', 'leave', dst.
 * (sesuai blueprint), bukan nama class PHP lengkap.
 */
class MorphMapServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Relation::morphMap([
            'employee' => Employee::class,
            'department' => Department::class,
            'leave' => Leave::class,
            'overtime' => Overtime::class,
            'attendance_correction' => AttendanceCorrection::class,
            'attendance' => Attendance::class,
            'payroll' => Payroll::class,
        ]);
    }
}
