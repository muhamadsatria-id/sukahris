<?php

namespace Database\Seeders;

use App\Models\AppSetting;
use App\Models\Bank;
use App\Models\Employee;
use App\Models\EmploymentStatus;
use App\Models\LeaveType;
use App\Models\PayrollSetting;
use App\Models\Role;
use Illuminate\Database\Seeder;

class HrisSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RoleSeeder::class);

        AppSetting::current();
        PayrollSetting::current();

        foreach (['Tetap', 'Kontrak', 'Probation', 'Harian Lepas', 'Magang'] as $name) {
            EmploymentStatus::firstOrCreate(['name' => $name]);
        }

        foreach (['BCA', 'BRI', 'BNI', 'Mandiri', 'BSI', 'CIMB Niaga', 'Permata', 'Danamon', 'BTN', 'Bank Jago', 'Jenius (BTPN)', 'OCBC', 'Panin', 'Maybank'] as $name) {
            Bank::firstOrCreate(['name' => $name]);
        }

        // Jenis cuti/izin sesuai ketentuan ketenagakerjaan.
        // [kode, nama, jatah/durasi, potong kuota, dibayar, wajib lampiran, keterangan, maks hari, gender, extra]
        $types = [
            ['CT', 'Cuti Tahunan', 'Minimal 12 hari/tahun', true, true, false, 'Berlaku setelah masa kerja 12 bulan berturut-turut', null, null, ['min_service_months' => 12, 'min_days_before_annual_leave' => 3]],
            ['CS', 'Cuti / Izin Sakit', 'Sesuai surat dokter', false, true, true, 'Wajib melampirkan surat keterangan dokter (upah bertingkat jika jangka panjang)', null, null, ['max_days_after_sick_leave' => 2]],
            ['CH', 'Cuti Haid', 'Maksimal 2 hari/bulan', false, true, false, 'Khusus pekerja perempuan pada hari ke-1 dan ke-2 masa haid', 2, 'female', []],
            ['CM', 'Cuti Melahirkan', '3 bulan', false, true, false, '1,5 bulan sebelum dan 1,5 bulan sesudah melahirkan', 90, 'female', ['count_calendar_days' => true]],
            ['CK', 'Cuti Keguguran', '1,5 bulan', false, true, true, 'Atau sesuai surat keterangan dokter/bidan', 45, 'female', ['count_calendar_days' => true]],
            ['IK-1', 'Izin Menikah', '3 hari', false, true, false, 'Pernikahan pekerja sendiri', 3, null, []],
            ['IK-2', 'Izin Menikahkan Anak', '2 hari', false, true, false, 'Pernikahan anak sah pekerja', 2, null, []],
            ['IK-3', 'Izin Khitan / Baptis Anak', '2 hari', false, true, false, 'Mengkhitankan atau membaptiskan anak', 2, null, []],
            ['IK-4', 'Izin Istri Melahirkan / Keguguran', '2 - 3 hari', false, true, false, 'Pendampingan istri melahirkan atau keguguran kandungan', 3, 'male', []],
            ['IK-5', 'Izin Duka Keluarga Inti', '2 hari', false, true, false, 'Suami/istri, orang tua/mertua, atau anak/menantu meninggal dunia', 2, null, []],
            ['IK-6', 'Izin Duka Anggota Serumah', '1 hari', false, true, false, 'Anggota keluarga lain yang tinggal dalam satu rumah meninggal dunia', 1, null, []],
            ['CI', 'Cuti Ibadah / Haji', 'Sesuai kebutuhan', false, true, false, 'Menjalankan kewajiban ibadah (misal: haji pertama kali)', null, null, []],
            ['CN', 'Izin Kewajiban Negara', 'Sesuai kebutuhan', false, true, false, 'Memenuhi panggilan/kewajiban negara yang sah', null, null, []],
            ['UL', 'Unpaid Leave (Izin di Luar Tanggungan)', 'Sesuai kebijakan', false, false, false, 'Memotong gaji harian (no work no pay), opsional sesuai kebijakan perusahaan', null, null, []],
        ];

        // hapus jenis lama dari seeder versi sebelumnya (jika belum dipakai)
        LeaveType::query()
            ->whereNull('code')
            ->whereIn('name', ['Sakit dengan Surat Dokter', 'Sakit tanpa Surat Dokter', 'Izin Keperluan Pribadi'])
            ->whereDoesntHave('leaves')
            ->delete();

        foreach ($types as [$code, $name, $duration, $deduct, $paid, $attach, $desc, $maxDays, $gender, $extra]) {
            $existing = LeaveType::query()->where('code', $code)->orWhere(fn ($q) => $q->whereNull('code')->where('name', $name))->first();

            ($existing ?? new LeaveType())->fill([
                'code' => $code,
                'name' => $name,
                'duration_text' => $duration,
                'deduct_annual_quota' => $deduct,
                'is_paid' => $paid,
                'require_attachment' => $attach,
                'description' => $desc,
                'max_days_per_request' => $maxDays,
                'gender_restriction' => $gender,
                'is_active' => true,
            ] + $extra)->save();
        }

        Employee::updateOrCreate(['email' => 'admin@example.com'], [
            'nip' => 'ADM001',
            'password' => 'password',
            'full_name' => 'Super Admin',
            'role_id' => Role::query()->where('slug', 'super_admin')->value('id'),
            'is_active' => true,
        ]);
    }
}
