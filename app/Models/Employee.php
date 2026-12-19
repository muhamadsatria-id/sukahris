<?php

namespace App\Models;

use App\Enums\AttendanceMode;
use App\Enums\Gender;
use App\Enums\MaritalStatus;
use App\Enums\SalaryType;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * Employee = akun login sekaligus data karyawan.
 */
class Employee extends Authenticatable implements \Filament\Models\Contracts\FilamentUser
{
    use HasApiTokens, Notifiable;

    protected $guarded = [];

    protected $hidden = ['password', 'remember_token'];

    protected static function booted(): void
    {
        // Jika WhatsApp = nomor HP, salin otomatis.
        static::saving(function (self $employee) {
            if ($employee->whatsapp_same_as_phone) {
                $employee->whatsapp = $employee->phone;
            }
        });
    }

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'is_approver' => 'boolean',
            'whatsapp_same_as_phone' => 'boolean',
            'mobile_menu_overrides' => 'array',
            'gender' => Gender::class,
            'marital_status' => MaritalStatus::class,
            'birth_date' => 'date',
            'attendance_mode' => AttendanceMode::class,
            'join_date' => 'date',
            'contract_end_date' => 'date',
            'resign_date' => 'date',
            'annual_leave_quota' => 'decimal:1',
            'salary_type' => SalaryType::class,
            'salary_amount' => 'decimal:2',
        ];
    }

    // --- Filament
    public function canAccessPanel(\Filament\Panel $panel): bool
    {
        return (bool) $this->is_active && $this->hasPermission('panel.access');
    }

    public function getNameAttribute(): string
    {
        return (string) $this->full_name;
    }

    /** Link chat WhatsApp (08xx -> 628xx). */
    public function getWhatsappUrlAttribute(): ?string
    {
        $number = preg_replace('/\D+/', '', (string) ($this->whatsapp_same_as_phone ? $this->phone : $this->whatsapp));

        if (blank($number)) {
            return null;
        }

        if (str_starts_with($number, '0')) {
            $number = '62'.substr($number, 1);
        }

        return 'https://wa.me/'.$number;
    }

    // --- Hak akses
    public function isFullAccess(): bool
    {
        return (bool) $this->role?->is_full_access;
    }

    public function hasPermission(string $key): bool
    {
        $role = $this->role;

        return $role !== null && ($role->is_full_access || in_array($key, $role->permissions ?? [], true));
    }

    // --- Relasi
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    public function employmentStatus(): BelongsTo
    {
        return $this->belongsTo(EmploymentStatus::class);
    }

    public function workShift(): BelongsTo
    {
        return $this->belongsTo(WorkShift::class);
    }

    public function workLocation(): BelongsTo
    {
        return $this->belongsTo(WorkLocation::class);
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

    public function approvalRulesAsApprover(): HasMany
    {
        return $this->hasMany(ApprovalRule::class, 'approver_id');
    }
}
