<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\AppSetting;
use App\Models\Employee;
use App\Models\LeaveType;
use App\Models\PayrollSetting;
use Illuminate\Database\Seeder;

class HrisSeeder extends Seeder
{
    public function run(): void
    {
        AppSetting::current();
        PayrollSetting::current();

        $leaveTypes = [
            ['name' => 'Cuti Tahunan', 'deduct_annual_quota' => true, 'is_paid' => true, 'require_attachment' => false, 'min_days_before_annual_leave' => 3],
            ['name' => 'Sakit dengan Surat Dokter', 'deduct_annual_quota' => false, 'is_paid' => true, 'require_attachment' => true, 'max_days_after_sick_leave' => 2],
            ['name' => 'Sakit tanpa Surat Dokter', 'deduct_annual_quota' => false, 'is_paid' => false, 'require_attachment' => false, 'max_days_per_request' => 1, 'max_days_after_sick_leave' => 2],
            ['name' => 'Izin Keperluan Pribadi', 'deduct_annual_quota' => false, 'is_paid' => false, 'require_attachment' => false],
            ['name' => 'Cuti Melahirkan', 'deduct_annual_quota' => false, 'is_paid' => true, 'require_attachment' => true],
        ];

        foreach ($leaveTypes as $type) {
            LeaveType::updateOrCreate(['name' => $type['name']], $type);
        }

        // Akun awal untuk login ke panel Filament. GANTI password setelah login pertama.
        Employee::updateOrCreate(['nip' => 'ADM001'], [
            'email' => 'admin@example.com',
            'password' => 'password',
            'full_name' => 'Super Admin',
            'role' => Role::SuperAdmin,
            'is_active' => true,
        ]);
    }
}
