<?php

namespace App\Support;

class Permissions
{
    /** @return array<string, array{label:string, permissions:array<string,string>}> */
    public static function groups(): array
    {
        return [
            'umum' => ['label' => 'Umum', 'permissions' => [
                'panel.access' => 'Boleh masuk web admin',
                'calendar.view' => 'Lihat Kalender Karyawan'
            ]],
            'employees' => ['label' => 'Data Karyawan', 'permissions' => [
                'employees.view' => 'Lihat',
                'employees.create' => 'Tambah',
                'employees.edit' => 'Ubah',
                'employees.delete' => 'Hapus',
                'employees.import' => 'Import',
                'employees.export' => 'Export',
                'employees.reset_device' => 'Reset Device ID'
            ]],
            'leaves' => ['label' => 'Izin & Cuti', 'permissions' => [
                'leaves.view' => 'Lihat',
                'leaves.create' => 'Tambah',
                'leaves.edit' => 'Ubah',
                'leaves.delete' => 'Hapus',
                'leaves.approve' => 'Setujui / Tolak'
            ]],
            'attendances' => ['label' => 'Absensi', 'permissions' => [
                'attendances.view' => 'Lihat',
                'attendances.create' => 'Tambah',
                'attendances.edit' => 'Ubah',
                'attendances.delete' => 'Hapus',
                'attendances.export' => 'Export'
            ]],
            'attendance_corrections' => ['label' => 'Absen Susulan', 'permissions' => [
                'attendance_corrections.view' => 'Lihat',
                'attendance_corrections.create' => 'Tambah',
                'attendance_corrections.edit' => 'Ubah',
                'attendance_corrections.delete' => 'Hapus',
                'attendance_corrections.approve' => 'Setujui / Tolak'
            ]],
            'overtimes' => ['label' => 'Lembur', 'permissions' => [
                'overtimes.view' => 'Lihat',
                'overtimes.create' => 'Tambah',
                'overtimes.edit' => 'Ubah',
                'overtimes.delete' => 'Hapus',
                'overtimes.approve' => 'Setujui / Tolak',
                'overtimes.export' => 'Export'
            ]],
            'feature_rules' => ['label' => 'Aturan Fitur Karyawan', 'permissions' => [
                'feature_rules.view' => 'Lihat',
                'feature_rules.create' => 'Tambah',
                'feature_rules.edit' => 'Ubah',
                'feature_rules.delete' => 'Hapus'
            ]],
            'approval_rules' => ['label' => 'Aturan Approval', 'permissions' => [
                'approval_rules.view' => 'Lihat',
                'approval_rules.create' => 'Tambah',
                'approval_rules.edit' => 'Ubah',
                'approval_rules.delete' => 'Hapus',
                'approval_rules.override' => 'Proses di semua level (override)'
            ]],
            'departments' => ['label' => 'Divisi', 'permissions' => [
                'departments.view' => 'Lihat',
                'departments.create' => 'Tambah',
                'departments.edit' => 'Ubah',
                'departments.delete' => 'Hapus'
            ]],
            'positions' => ['label' => 'Jabatan', 'permissions' => [
                'positions.view' => 'Lihat',
                'positions.create' => 'Tambah',
                'positions.edit' => 'Ubah',
                'positions.delete' => 'Hapus'
            ]],
            'employment_statuses' => ['label' => 'Status Karyawan', 'permissions' => [
                'employment_statuses.view' => 'Lihat',
                'employment_statuses.create' => 'Tambah',
                'employment_statuses.edit' => 'Ubah',
                'employment_statuses.delete' => 'Hapus'
            ]],
            'banks' => ['label' => 'Bank', 'permissions' => [
                'banks.view' => 'Lihat',
                'banks.create' => 'Tambah',
                'banks.edit' => 'Ubah',
                'banks.delete' => 'Hapus'
            ]],
            'work_locations' => ['label' => 'Lokasi Kerja', 'permissions' => [
                'work_locations.view' => 'Lihat',
                'work_locations.create' => 'Tambah',
                'work_locations.edit' => 'Ubah',
                'work_locations.delete' => 'Hapus'
            ]],
            'work_shifts' => ['label' => 'Jadwal Kerja (Shift)', 'permissions' => [
                'work_shifts.view' => 'Lihat',
                'work_shifts.create' => 'Tambah',
                'work_shifts.edit' => 'Ubah',
                'work_shifts.delete' => 'Hapus'
            ]],
            'holidays' => ['label' => 'Hari Libur', 'permissions' => [
                'holidays.view' => 'Lihat',
                'holidays.create' => 'Tambah',
                'holidays.edit' => 'Ubah',
                'holidays.delete' => 'Hapus'
            ]],
            'leave_types' => ['label' => 'Jenis Izin & Cuti', 'permissions' => [
                'leave_types.view' => 'Lihat',
                'leave_types.create' => 'Tambah',
                'leave_types.edit' => 'Ubah',
                'leave_types.delete' => 'Hapus'
            ]],
            'roles' => ['label' => 'Role & Hak Akses', 'permissions' => [
                'roles.view' => 'Lihat',
                'roles.create' => 'Tambah',
                'roles.edit' => 'Ubah',
                'roles.delete' => 'Hapus'
            ]],
            'activity_logs' => ['label' => 'Log Aktivitas', 'permissions' => [
                'activity_logs.view' => 'Lihat'
            ]],
            'settings' => ['label' => 'Pengaturan Sistem', 'permissions' => [
                'settings.manage' => 'Kelola'
            ]],
        ];
    }

    /** @return list<string> */
    public static function all(): array
    {
        return array_merge(...array_map(fn ($g) => array_keys($g['permissions']), array_values(self::groups())));
    }

    public static function exists(string $key): bool
    {
        return in_array($key, self::all(), true);
    }

    /** model => awalan hak akses */
    public static function modelPrefixes(): array
    {
        return [
            \App\Models\Employee::class => 'employees',
            \App\Models\Department::class => 'departments',
            \App\Models\Position::class => 'positions',
            \App\Models\EmploymentStatus::class => 'employment_statuses',
            \App\Models\Bank::class => 'banks',
            \App\Models\WorkLocation::class => 'work_locations',
            \App\Models\WorkShift::class => 'work_shifts',
            \App\Models\Holiday::class => 'holidays',
            \App\Models\LeaveType::class => 'leave_types',
            \App\Models\Leave::class => 'leaves',
            \App\Models\Attendance::class => 'attendances',
            \App\Models\Overtime::class => 'overtimes',
            \App\Models\AttendanceCorrection::class => 'attendance_corrections',
            \App\Models\FeatureRule::class => 'feature_rules',
            \App\Models\ApprovalRule::class => 'approval_rules',
            \App\Models\Role::class => 'roles',
            \App\Models\ActivityLog::class => 'activity_logs',
        ];
    }

    public static function prefixFor(string $modelClass): ?string
    {
        return self::modelPrefixes()[$modelClass] ?? null;
    }

    /** ability Laravel/Filament => aksi hak akses (view/create/edit/delete) */
    public static function actionFor(string $ability): ?string
    {
        return match ($ability) {
            'viewAny', 'view' => 'view',
            'create', 'replicate' => 'create',
            'update', 'reorder' => 'edit',
            'delete', 'deleteAny', 'forceDelete', 'forceDeleteAny', 'restore', 'restoreAny' => 'delete',
            default => null,
        };
    }
}
