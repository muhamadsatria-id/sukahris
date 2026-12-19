<?php

namespace App\Filament\Resources\Employees\Schemas;

use App\Enums\AttendanceMode;
use App\Enums\Gender;
use App\Enums\MaritalStatus;
use App\Enums\SalaryType;
use App\Models\Bank;
use App\Models\Role;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class EmployeeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('Karyawan')->columnSpanFull()->persistTabInQueryString()->tabs([
                self::akunTab(),
                self::biodataTab(),
                self::fotoWajahTab(),
                self::kepegawaianTab(),
                self::gajiBankTab(),
            ]),
        ]);
    }

    private static function isWfo(mixed $mode): bool
    {
        return $mode === AttendanceMode::Wfo || $mode === AttendanceMode::Wfo->value;
    }

    private static function akunTab(): Tab
    {
        return Tab::make('Akun')->icon(Heroicon::OutlinedKey)->columns(2)->schema([
            TextInput::make('nip')->label('NIP')->maxLength(50)->unique(ignoreRecord: true)
                ->placeholder('EMP001')->helperText('Nomor Induk Karyawan (opsional, harus unik jika diisi).'),
            TextInput::make('email')->label('Email (untuk login)')->email()->required()->maxLength(255)->unique(ignoreRecord: true),
            TextInput::make('password')->label('Password')->password()->revealable()->minLength(8)
                ->required(fn (string $operation): bool => $operation === 'create')
                ->dehydrated(fn (?string $state): bool => filled($state))
                ->helperText(fn (string $operation): ?string => $operation === 'edit' ? 'Kosongkan jika tidak ingin mengubah password.' : null),
            Select::make('role_id')->label('Role / Hak Akses')->relationship('role', 'name')->searchable()->preload()->required()
                ->default(fn () => Role::query()->where('slug', 'employee')->value('id'))
                ->createOptionModalHeading('Tambah Role Baru')
                ->createOptionForm([
                    TextInput::make('name')->label('Nama Role')->required()->unique('roles', 'name'),
                    Textarea::make('description')->label('Keterangan')->rows(2),
                ])
                ->helperText('Hak akses tiap role diatur di menu Pengaturan > Role & Hak Akses.'),
            Toggle::make('is_active')->label('Akun Aktif')->default(true)->inline(false),
            Toggle::make('is_approver')->label('Status Approver')->inline(false)
                ->helperText('Jika aktif, menu Approval Inbox muncul di aplikasi HP.'),
            Section::make('Perangkat Mobile')
                ->description('Terisi otomatis saat karyawan login pertama di HP. Gunakan "Reset Device ID" di daftar karyawan jika ganti HP. Pengecualian menu mobile diatur di menu Pengaturan > Pengecualian Menu Mobile.')
                ->visibleOn('edit')->columns(2)->columnSpanFull()->schema([
                    TextInput::make('device_id')->label('Device ID')->disabled()->dehydrated(false)->placeholder('Belum terdaftar'),
                    TextInput::make('fcm_token')->label('FCM Token')->disabled()->dehydrated(false)->placeholder('Belum terdaftar'),
                ]),
        ]);
    }

    private static function biodataTab(): Tab
    {
        return Tab::make('Biodata')->icon(Heroicon::OutlinedIdentification)->columns(2)->schema([
            TextInput::make('full_name')->label('Nama Lengkap')->required()->maxLength(255)->columnSpanFull(),
            Select::make('gender')->label('Jenis Kelamin')->options(Gender::class)->native(false),
            DatePicker::make('birth_date')->label('Tanggal Lahir')->native(false)->displayFormat('d F Y')->maxDate(now()),
            Select::make('marital_status')->label('Status Pernikahan')->options(MaritalStatus::class)->native(false),
            Select::make('religion')->label('Agama')->native(false)->options([
                'Islam' => 'Islam', 'Kristen' => 'Kristen', 'Katolik' => 'Katolik', 'Hindu' => 'Hindu',
                'Buddha' => 'Buddha', 'Konghucu' => 'Konghucu', 'Lainnya' => 'Lainnya',
            ]),
            TextInput::make('phone')->label('Nomor HP / Telepon')->tel()->maxLength(30)->live(onBlur: true),
            Checkbox::make('whatsapp_same_as_phone')->label('Nomor WhatsApp sama dengan Nomor HP')->default(true)->live()->inline(false),
            TextInput::make('whatsapp')->label('Nomor WhatsApp')->tel()->maxLength(30)
                ->visible(fn (Get $get): bool => ! $get('whatsapp_same_as_phone'))
                ->helperText('Isi jika nomor WhatsApp berbeda dari nomor HP.')->columnSpanFull(),
            Textarea::make('address')->label('Alamat Lengkap')->rows(3)->columnSpanFull(),
        ]);
    }

    private static function fotoWajahTab(): Tab
    {
        return Tab::make('Foto & Wajah')->icon(Heroicon::OutlinedCamera)->columns(2)->schema([
            FileUpload::make('profile_photo')->label('Foto Profil')->image()->imageEditor()->disk('public')->visibility('public')
                ->directory('karyawan/profil')->maxSize(2048),
            FileUpload::make('face_photo')->label('Foto Referensi Wajah')
                ->helperText('Wajah lurus ke depan, dipakai untuk pencocokan saat absen.')
                ->image()->disk('public')->visibility('public')->directory('karyawan/wajah')->maxSize(2048),
            Textarea::make('face_embedding')->label('Face Embedding')
                ->helperText('Data vektor wajah, terisi otomatis dari aplikasi HP (read-only).')
                ->rows(3)->disabled()->dehydrated(false)->columnSpanFull(),
        ]);
    }

    private static function kepegawaianTab(): Tab
    {
        return Tab::make('Kepegawaian')->icon(Heroicon::OutlinedBriefcase)->columns(2)->schema([
            Select::make('department_id')->label('Divisi / Departemen')->relationship('department', 'name')->searchable()->preload()
                ->createOptionModalHeading('Tambah Divisi')
                ->createOptionForm([TextInput::make('name')->label('Nama Divisi')->required()->unique('departments', 'name')]),
            Select::make('position_id')->label('Jabatan')->relationship('position', 'name')->searchable()->preload()
                ->createOptionModalHeading('Tambah Jabatan')
                ->createOptionForm([TextInput::make('name')->label('Nama Jabatan')->required()->unique('positions', 'name')]),
            Select::make('employment_status_id')->label('Status Karyawan')->relationship('employmentStatus', 'name')->searchable()->preload()->required()
                ->createOptionModalHeading('Tambah Status Karyawan')
                ->createOptionForm([TextInput::make('name')->label('Nama Status')->required()->unique('employment_statuses', 'name')]),
            Select::make('work_shift_id')->label('Jadwal Kerja / Shift')->relationship('workShift', 'name')->searchable()->preload(),
            Select::make('attendance_mode')->label('Mode Lokasi Absen')->options(AttendanceMode::class)
                ->default(AttendanceMode::Wfo->value)->required()->native(false)->live(),
            Select::make('work_location_id')->label('Lokasi Kerja Utama')->relationship('workLocation', 'name')->searchable()->preload()
                ->required(fn (Get $get): bool => self::isWfo($get('attendance_mode')))
                ->helperText('Wajib untuk mode WFO, opsional untuk Sales / WFH.'),
            DatePicker::make('join_date')->label('Tanggal Masuk')->native(false)->displayFormat('d F Y'),
            DatePicker::make('contract_end_date')->label('Tanggal Berakhir Kontrak')->native(false)->displayFormat('d F Y'),
            DatePicker::make('resign_date')->label('Tanggal Berhenti / Resign')->native(false)->displayFormat('d F Y'),
            TextInput::make('annual_leave_quota')->label('Kuota Cuti Tahunan')->numeric()->minValue(0)->step(0.5)->default(12)->suffix('hari'),
        ]);
    }

    private static function gajiBankTab(): Tab
    {
        return Tab::make('Gaji & Bank')->icon(Heroicon::OutlinedBanknotes)->columns(2)->schema([
            Select::make('salary_type')->label('Skema / Tipe Gaji')->options(SalaryType::class)->native(false)->placeholder('Belum ditentukan'),
            TextInput::make('salary_amount')->label('Nominal Gaji')->numeric()->minValue(0)->prefix('Rp')
                ->helperText('Sesuai tipe gaji: per jam, per hari, atau per bulan.'),
            Select::make('bank_name')->label('Nama Bank')->searchable()->native(false)
                ->options(fn (): array => Bank::query()->orderBy('name')->pluck('name', 'name')->all())
                ->createOptionModalHeading('Tambah Bank')
                ->createOptionForm([TextInput::make('name')->label('Nama Bank')->required()->unique('banks', 'name')])
                ->createOptionUsing(function (array $data): string {
                    Bank::query()->create($data);

                    return $data['name'];
                }),
            TextInput::make('bank_account_number')->label('Nomor Rekening')->maxLength(50),
            TextInput::make('bank_account_name')->label('Nama Pemilik Rekening')->maxLength(255)->columnSpanFull(),
        ]);
    }
}
