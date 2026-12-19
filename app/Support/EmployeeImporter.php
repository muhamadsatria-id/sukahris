<?php

namespace App\Support;

use App\Enums\AttendanceMode;
use App\Enums\Gender;
use App\Enums\MaritalStatus;
use App\Enums\SalaryType;
use App\Imports\EmployeeImportReader;
use App\Models\Bank;
use App\Models\Department;
use App\Models\Employee;
use App\Models\EmploymentStatus;
use App\Models\Position;
use App\Models\Role;
use App\Models\WorkLocation;
use App\Models\WorkShift;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class EmployeeImporter
{
    /** @return array{created:int, skipped:int, failed:int, messages:array<int,string>} */
    public static function import(string $absolutePath): array
    {
        $sheets = Excel::toArray(new EmployeeImportReader(), $absolutePath);
        $rows = $sheets[0] ?? [];

        $result = ['created' => 0, 'skipped' => 0, 'failed' => 0, 'messages' => []];
        $seenEmail = [];
        $seenNip = [];

        foreach ($rows as $i => $row) {
            $line = $i + 2;
            $row = array_map(fn ($v) => is_string($v) ? trim($v) : $v, $row);

            if (collect($row)->filter(fn ($v) => filled($v))->isEmpty()) {
                continue;
            }

            $email = strtolower((string) ($row['email'] ?? ''));
            $nip = (string) ($row['nip'] ?? '');

            $v = Validator::make(
                ['nama' => $row['nama_lengkap'] ?? null, 'email' => $email, 'password' => $row['password'] ?? null],
                ['nama' => 'required', 'email' => 'required|email', 'password' => 'required|min:8'],
                [
                    'nama.required' => 'Nama Lengkap wajib diisi',
                    'email.required' => 'Email wajib diisi',
                    'email.email' => 'format Email tidak valid',
                    'password.required' => 'Password wajib diisi',
                    'password.min' => 'Password minimal 8 karakter',
                ],
            );

            if ($v->fails()) {
                $result['failed']++;
                $result['messages'][] = "Baris {$line}: ".implode(', ', $v->errors()->all());

                continue;
            }

            $exists = Employee::query()->where('email', $email)->exists()
                || ($nip !== '' && Employee::query()->where('nip', $nip)->exists())
                || in_array($email, $seenEmail, true)
                || ($nip !== '' && in_array($nip, $seenNip, true));

            if ($exists) {
                $result['skipped']++;
                $result['messages'][] = "Baris {$line}: {$email} dilewati karena sudah ada";

                continue;
            }

            try {
                $phone = (string) ($row['nomor_hp'] ?? '');
                $wa = (string) ($row['nomor_whatsapp'] ?? '');

                Employee::query()->create([
                    'nip' => $nip ?: null,
                    'email' => $email,
                    'password' => (string) $row['password'],
                    'full_name' => $row['nama_lengkap'],
                    'role_id' => self::master(Role::class, $row['role'] ?? null, false) ?? Role::query()->where('slug', 'employee')->value('id'),
                    'is_active' => true,
                    'gender' => self::enum(Gender::class, $row['jenis_kelamin'] ?? null, ['l' => 'male', 'p' => 'female']),
                    'birth_date' => self::date($row['tanggal_lahir'] ?? null),
                    'marital_status' => self::enum(MaritalStatus::class, $row['status_pernikahan'] ?? null),
                    'religion' => $row['agama'] ?? null ?: null,
                    'phone' => $phone ?: null,
                    'whatsapp_same_as_phone' => $wa === '',
                    'whatsapp' => $wa ?: null,
                    'address' => $row['alamat'] ?? null ?: null,
                    'department_id' => self::master(Department::class, $row['divisi'] ?? null, true),
                    'position_id' => self::master(Position::class, $row['jabatan'] ?? null, true),
                    'employment_status_id' => self::master(EmploymentStatus::class, $row['status_karyawan'] ?? null, true),
                    'work_shift_id' => self::master(WorkShift::class, $row['jadwal_kerja'] ?? null, false),
                    'attendance_mode' => self::enum(AttendanceMode::class, $row['mode_lokasi_absen'] ?? null, ['fleksibel' => 'flexible']) ?? AttendanceMode::Wfo,
                    'work_location_id' => self::master(WorkLocation::class, $row['lokasi_kerja_utama'] ?? null, false),
                    'join_date' => self::date($row['tanggal_masuk'] ?? null),
                    'contract_end_date' => self::date($row['tanggal_berakhir_kontrak'] ?? null),
                    'annual_leave_quota' => is_numeric($row['kuota_cuti_tahunan'] ?? null) ? $row['kuota_cuti_tahunan'] : 12,
                    'salary_type' => self::enum(SalaryType::class, $row['tipe_gaji'] ?? null),
                    'salary_amount' => is_numeric($row['nominal_gaji'] ?? null) ? $row['nominal_gaji'] : null,
                    'bank_name' => self::bank($row['nama_bank'] ?? null),
                    'bank_account_number' => $row['nomor_rekening'] ?? null ?: null,
                    'bank_account_name' => $row['nama_pemilik_rekening'] ?? null ?: null,
                ]);

                $result['created']++;
                $seenEmail[] = $email;
                if ($nip !== '') {
                    $seenNip[] = $nip;
                }
            } catch (\Throwable $e) {
                $result['failed']++;
                $result['messages'][] = "Baris {$line}: gagal disimpan ({$e->getMessage()})";
            }
        }

        return $result;
    }

    private static function enum(string $enum, mixed $input, array $aliases = []): mixed
    {
        $needle = mb_strtolower(trim((string) $input));
        if ($needle === '') {
            return null;
        }

        $needle = $aliases[$needle] ?? $needle;

        foreach ($enum::cases() as $case) {
            if (mb_strtolower($case->value) === $needle || mb_strtolower($case->label()) === $needle
                || str_contains(mb_strtolower($case->label()), $needle) && strlen($needle) > 3) {
                return $case;
            }
        }

        return null;
    }

    private static function master(string $model, mixed $name, bool $create): ?int
    {
        $name = trim((string) $name);
        if ($name === '') {
            return null;
        }

        $found = $model::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->first();

        if (! $found && $create) {
            $found = $model::query()->create(['name' => $name]);
        }

        return $found?->getKey();
    }

    private static function bank(mixed $name): ?string
    {
        $name = trim((string) $name);
        if ($name === '') {
            return null;
        }

        return (Bank::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->first()
            ?? Bank::query()->create(['name' => $name]))->name;
    }

    private static function date(mixed $value): ?string
    {
        if (blank($value)) {
            return null;
        }

        try {
            if (is_numeric($value)) {
                return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $value))->toDateString();
            }

            return Carbon::parse((string) $value)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }
}
