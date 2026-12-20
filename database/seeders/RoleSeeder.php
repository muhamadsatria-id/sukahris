<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['super_admin', 'Super Admin', 'Akses penuh ke seluruh sistem.', true, []],
            ['admin', 'Admin/HR', 'Mengelola data kepegawaian (saat ini full akses).', true, []],
            ['approver', 'Atasan/Approver', 'Memproses persetujuan pengajuan bawahan.', false,
                ['panel.access', 'calendar.view', 'employees.view', 'leaves.view', 'leaves.approve', 'attendances.view', 'attendance_corrections.view', 'attendance_corrections.approve', 'overtimes.view', 'overtimes.approve']],
            ['employee', 'Karyawan', 'Pengguna aplikasi mobile. Tidak punya akses web admin.', false, []],
        ];

        foreach ($roles as [$slug, $name, $desc, $full, $perms]) {
            $role = Role::query()->firstOrNew(['slug' => $slug]);
            $role->fill(['name' => $role->exists ? $role->name : $name, 'description' => $role->description ?: $desc, 'is_system' => true]);

            if (! $role->exists) {
                $role->is_full_access = $full;
                $role->permissions = $perms;
            }

            $role->save();
        }
    }
}
