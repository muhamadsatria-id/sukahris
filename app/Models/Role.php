<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Role extends Model
{
    protected $guarded = [];

    /** kelompok => daftar kunci hak akses (juga dipakai form: field virtual perm_<kelompok>) */
    public const GROUPS = [
        'umum' => ['panel.access', 'calendar.view'],
        'employees' => ['employees.view', 'employees.create', 'employees.edit', 'employees.delete', 'employees.import', 'employees.export', 'employees.reset_device'],
        'leaves' => ['leaves.view', 'leaves.create', 'leaves.edit', 'leaves.delete', 'leaves.approve'],
        'attendances' => ['attendances.view', 'attendances.create', 'attendances.edit', 'attendances.delete', 'attendances.export'],
        'attendance_corrections' => ['attendance_corrections.view', 'attendance_corrections.create', 'attendance_corrections.edit', 'attendance_corrections.delete', 'attendance_corrections.approve'],
        'overtimes' => ['overtimes.view', 'overtimes.create', 'overtimes.edit', 'overtimes.delete', 'overtimes.approve', 'overtimes.export'],
        'feature_rules' => ['feature_rules.view', 'feature_rules.create', 'feature_rules.edit', 'feature_rules.delete'],
        'approval_rules' => ['approval_rules.view', 'approval_rules.create', 'approval_rules.edit', 'approval_rules.delete', 'approval_rules.override'],
        'departments' => ['departments.view', 'departments.create', 'departments.edit', 'departments.delete'],
        'positions' => ['positions.view', 'positions.create', 'positions.edit', 'positions.delete'],
        'employment_statuses' => ['employment_statuses.view', 'employment_statuses.create', 'employment_statuses.edit', 'employment_statuses.delete'],
        'banks' => ['banks.view', 'banks.create', 'banks.edit', 'banks.delete'],
        'work_locations' => ['work_locations.view', 'work_locations.create', 'work_locations.edit', 'work_locations.delete'],
        'work_shifts' => ['work_shifts.view', 'work_shifts.create', 'work_shifts.edit', 'work_shifts.delete'],
        'holidays' => ['holidays.view', 'holidays.create', 'holidays.edit', 'holidays.delete'],
        'leave_types' => ['leave_types.view', 'leave_types.create', 'leave_types.edit', 'leave_types.delete'],
        'roles' => ['roles.view', 'roles.create', 'roles.edit', 'roles.delete'],
        'activity_logs' => ['activity_logs.view'],
        'settings' => ['settings.manage'],
    ];

    protected $appends = ['perm_umum', 'perm_employees', 'perm_leaves', 'perm_attendances', 'perm_attendance_corrections', 'perm_overtimes', 'perm_feature_rules', 'perm_approval_rules', 'perm_departments', 'perm_positions', 'perm_employment_statuses', 'perm_banks', 'perm_work_locations', 'perm_work_shifts', 'perm_holidays', 'perm_leave_types', 'perm_roles', 'perm_activity_logs', 'perm_settings'];

    protected function casts(): array
    {
        return [
            'permissions' => 'array',
            'is_full_access' => 'boolean',
            'is_system' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $role) {
            if (blank($role->slug)) {
                $role->slug = Str::slug((string) $role->name, '_');
            }

            // Super Admin selalu full akses
            if ($role->slug === 'super_admin') {
                $role->is_full_access = true;
            }
        });
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    public function groupPermissions(string $group): array
    {
        return array_values(array_intersect($this->permissions ?? [], self::GROUPS[$group] ?? []));
    }

    public function setGroupPermissions(string $group, array $keys): void
    {
        $groupKeys = self::GROUPS[$group] ?? [];
        $keep = array_diff($this->permissions ?? [], $groupKeys);

        $this->permissions = array_values(array_unique(array_merge($keep, array_intersect($keys, $groupKeys))));
    }

    public function getPermUmumAttribute(): array
    {
        return $this->groupPermissions('umum');
    }

    public function setPermUmumAttribute(mixed $value): void
    {
        $this->setGroupPermissions('umum', (array) $value);
    }

    public function getPermEmployeesAttribute(): array
    {
        return $this->groupPermissions('employees');
    }

    public function setPermEmployeesAttribute(mixed $value): void
    {
        $this->setGroupPermissions('employees', (array) $value);
    }

    public function getPermLeavesAttribute(): array
    {
        return $this->groupPermissions('leaves');
    }

    public function setPermLeavesAttribute(mixed $value): void
    {
        $this->setGroupPermissions('leaves', (array) $value);
    }

    public function getPermAttendancesAttribute(): array
    {
        return $this->groupPermissions('attendances');
    }

    public function setPermAttendancesAttribute(mixed $value): void
    {
        $this->setGroupPermissions('attendances', (array) $value);
    }

    public function getPermAttendanceCorrectionsAttribute(): array
    {
        return $this->groupPermissions('attendance_corrections');
    }

    public function setPermAttendanceCorrectionsAttribute(mixed $value): void
    {
        $this->setGroupPermissions('attendance_corrections', (array) $value);
    }

    public function getPermOvertimesAttribute(): array
    {
        return $this->groupPermissions('overtimes');
    }

    public function setPermOvertimesAttribute(mixed $value): void
    {
        $this->setGroupPermissions('overtimes', (array) $value);
    }

    public function getPermFeatureRulesAttribute(): array
    {
        return $this->groupPermissions('feature_rules');
    }

    public function setPermFeatureRulesAttribute(mixed $value): void
    {
        $this->setGroupPermissions('feature_rules', (array) $value);
    }

    public function getPermApprovalRulesAttribute(): array
    {
        return $this->groupPermissions('approval_rules');
    }

    public function setPermApprovalRulesAttribute(mixed $value): void
    {
        $this->setGroupPermissions('approval_rules', (array) $value);
    }

    public function getPermDepartmentsAttribute(): array
    {
        return $this->groupPermissions('departments');
    }

    public function setPermDepartmentsAttribute(mixed $value): void
    {
        $this->setGroupPermissions('departments', (array) $value);
    }

    public function getPermPositionsAttribute(): array
    {
        return $this->groupPermissions('positions');
    }

    public function setPermPositionsAttribute(mixed $value): void
    {
        $this->setGroupPermissions('positions', (array) $value);
    }

    public function getPermEmploymentStatusesAttribute(): array
    {
        return $this->groupPermissions('employment_statuses');
    }

    public function setPermEmploymentStatusesAttribute(mixed $value): void
    {
        $this->setGroupPermissions('employment_statuses', (array) $value);
    }

    public function getPermBanksAttribute(): array
    {
        return $this->groupPermissions('banks');
    }

    public function setPermBanksAttribute(mixed $value): void
    {
        $this->setGroupPermissions('banks', (array) $value);
    }

    public function getPermWorkLocationsAttribute(): array
    {
        return $this->groupPermissions('work_locations');
    }

    public function setPermWorkLocationsAttribute(mixed $value): void
    {
        $this->setGroupPermissions('work_locations', (array) $value);
    }

    public function getPermWorkShiftsAttribute(): array
    {
        return $this->groupPermissions('work_shifts');
    }

    public function setPermWorkShiftsAttribute(mixed $value): void
    {
        $this->setGroupPermissions('work_shifts', (array) $value);
    }

    public function getPermHolidaysAttribute(): array
    {
        return $this->groupPermissions('holidays');
    }

    public function setPermHolidaysAttribute(mixed $value): void
    {
        $this->setGroupPermissions('holidays', (array) $value);
    }

    public function getPermLeaveTypesAttribute(): array
    {
        return $this->groupPermissions('leave_types');
    }

    public function setPermLeaveTypesAttribute(mixed $value): void
    {
        $this->setGroupPermissions('leave_types', (array) $value);
    }

    public function getPermRolesAttribute(): array
    {
        return $this->groupPermissions('roles');
    }

    public function setPermRolesAttribute(mixed $value): void
    {
        $this->setGroupPermissions('roles', (array) $value);
    }

    public function getPermActivityLogsAttribute(): array
    {
        return $this->groupPermissions('activity_logs');
    }

    public function setPermActivityLogsAttribute(mixed $value): void
    {
        $this->setGroupPermissions('activity_logs', (array) $value);
    }

    public function getPermSettingsAttribute(): array
    {
        return $this->groupPermissions('settings');
    }

    public function setPermSettingsAttribute(mixed $value): void
    {
        $this->setGroupPermissions('settings', (array) $value);
    }
}
