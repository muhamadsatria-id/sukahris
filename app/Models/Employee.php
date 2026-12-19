<?php

namespace App\Models;

use App\Enums\AttendanceMode;
use App\Enums\EmploymentStatus;
use App\Enums\Gender;
use App\Enums\MaritalStatus;
use App\Enums\Role;
use App\Enums\SalaryType;
use Database\Factories\EmployeeFactory;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * Employee = akun login sekaligus data karyawan.
 *
 * Setelah Filament terpasang, tambahkan `implements \Filament\Models\Contracts\FilamentUser`
 * pada class ini (method canAccessPanel() di bawah sudah disiapkan).
 */
class Employee extends Authenticatable
{
    /** @use HasFactory<EmployeeFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $guarded = [];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'role' => Role::class,
            'is_active' => 'boolean',
            'is_approver' => 'boolean',
            'mobile_menu_overrides' => 'array',
            'gender' => Gender::class,
            'marital_status' => MaritalStatus::class,
            'birth_date' => 'date',
            'employment_status' => EmploymentStatus::class,
            'attendance_mode' => AttendanceMode::class,
            'join_date' => 'date',
            'contract_end_date' => 'date',
            'resign_date' => 'date',
            'annual_leave_quota' => 'decimal:1',
            'salary_type' => SalaryType::class,
            'salary_amount' => 'decimal:2',
            'whatsapp_same_as_phone' => 'boolean',
        ];
    }

    // --- Filament
    protected static function booted(): void
    {
        static::saving(function (self $employee): void {
            if (blank($employee->nip)) {
                $employee->nip = null;
            }

            if ($employee->whatsapp_same_as_phone) {
                $employee->whatsapp_number = $employee->phone;
            }

            if (blank($employee->employment_status_id)) {
                return;
            }

            $status = $employee->relationLoaded('employeeStatus')
                ? $employee->employeeStatus
                : EmployeeStatus::query()->find($employee->employment_status_id);

            $legacyMap = [
                'Tetap' => EmploymentStatus::Permanent,
                'Kontrak' => EmploymentStatus::Contract,
                'Probation' => EmploymentStatus::Probation,
                'Harian Lepas' => EmploymentStatus::Daily,
                'Magang' => EmploymentStatus::Intern,
            ];

            if ($status && isset($legacyMap[$status->name])) {
                $employee->employment_status = $legacyMap[$status->name];
            }
        });
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_active
            && in_array($this->role, [Role::SuperAdmin, Role::Admin], true);
    }

    /** Filament membaca `name` untuk menampilkan nama user. */
    public function getNameAttribute(): string
    {
        return (string) $this->full_name;
    }

    // --- Relasi
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    public function workShift(): BelongsTo
    {
        return $this->belongsTo(WorkShift::class);
    }

    public function workLocation(): BelongsTo
    {
        return $this->belongsTo(WorkLocation::class);
    }

    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class);
    }

    public function employeeStatus(): BelongsTo
    {
        return $this->belongsTo(EmployeeStatus::class, 'employment_status_id');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function attendanceCorrections(): HasMany
    {
        return $this->hasMany(AttendanceCorrection::class);
    }

    public function leaves(): HasMany
    {
        return $this->hasMany(Leave::class);
    }

    public function overtimes(): HasMany
    {
        return $this->hasMany(Overtime::class);
    }

    public function payrolls(): HasMany
    {
        return $this->hasMany(Payroll::class);
    }

    public function locationLogs(): HasMany
    {
        return $this->hasMany(LocationLog::class);
    }

    /** Aturan approval di mana karyawan ini menjadi approver. */
    public function approvalRulesAsApprover(): HasMany
    {
        return $this->hasMany(ApprovalRule::class, 'approver_id');
    }
}
