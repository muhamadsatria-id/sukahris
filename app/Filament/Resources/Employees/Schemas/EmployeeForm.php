<?php

namespace App\Filament\Resources\Employees\Schemas;

use App\Enums\AttendanceMode;
use App\Enums\Gender;
use App\Enums\MaritalStatus;
use App\Enums\Role;
use App\Enums\SalaryType;
use App\Models\Bank;
use App\Models\EmployeeStatus;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class EmployeeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Karyawan')
                    ->columnSpanFull()
                    ->persistTabInQueryString()
                    ->tabs([
                        self::akunTab(),
                        self::biodataTab(),
                        self::fotoWajahTab(),
                        self::kepegawaianTab(),
                        self::gajiBankTab(),
                    ]),
            ]);
    }

    private static function akunTab(): Tab
    {
        return Tab::make('Akun')
            ->icon(Heroicon::OutlinedKey)
            ->columns(2)
            ->schema([
                TextInput::make('nip')
                    ->label('NIP')
                    ->maxLength(50)
                    ->unique(ignoreRecord: true)
                    ->placeholder('EMP001')
                    ->helperText('Nomor Induk Karyawan, harus unik jika diisi.'),
                TextInput::make('email')
                    ->label('Email (untuk login)')
                    ->email()
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true),
                TextInput::make('password')
                    ->label('Password')
                    ->password()
                    ->revealable()
                    ->minLength(8)
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->dehydrated(fn (?string $state): bool => filled($state))
                    ->helperText(fn (string $operation): ?string => $operation === 'edit'
                        ? 'Kosongkan jika tidak ingin mengubah password.'
                        : null),
                Select::make('role')
                    ->label('Role / Hak Akses')
                    ->options(Role::class)
                    ->default(Role::Employee->value)
                    ->required()
                    ->native(false),
                Toggle::make('is_active')
                    ->label('Akun Aktif')
                    ->default(true)
                    ->inline(false),
                Toggle::make('is_approver')
                    ->label('Status Approver')
                    ->helperText('Jika aktif, menu Approval Inbox muncul di aplikasi HP.')
                    ->inline(false),
                CheckboxList::make('mobile_menu_overrides')
                    ->label('Menu Mobile yang Disembunyikan untuk Karyawan Ini')
                    ->helperText('Pengecualian terhadap Pengaturan Aplikasi Mobile. Biarkan kosong untuk mengikuti pengaturan global.')
                    ->options([
                        'show_attendance' => 'Absensi',
                        'show_auto_attendance' => 'Absen Otomatis',
                        'show_late_submission' => 'Absen Susulan',
                        'show_leave_permission' => 'Izin & Cuti',
                        'show_overtime' => 'Lembur',
                        'show_payslip' => 'Slip Gaji',
                        'show_activity_log' => 'Riwayat Aktivitas',
                    ])
                    ->columns(3)
                    ->columnSpanFull(),
                Section::make('Perangkat Mobile')
                    ->description('Terisi otomatis saat karyawan login pertama kali di HP. Gunakan tombol "Reset Device ID" di daftar karyawan jika ganti HP.')
                    ->visibleOn('edit')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('device_id')
                            ->label('Device ID')
                            ->disabled()
                            ->dehydrated(false)
                            ->placeholder('Belum terdaftar'),
                        TextInput::make('fcm_token')
                            ->label('FCM Token')
                            ->disabled()
                            ->dehydrated(false)
                            ->placeholder('Belum terdaftar'),
                    ]),
            ]);
    }

    private static function biodataTab(): Tab
    {
        return Tab::make('Biodata')
            ->icon(Heroicon::OutlinedIdentification)
            ->columns(2)
            ->schema([
                TextInput::make('full_name')
                    ->label('Nama Lengkap')
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),
                Select::make('gender')
                    ->label('Jenis Kelamin')
                    ->options(Gender::class)
                    ->native(false),
                DatePicker::make('birth_date')
                    ->label('Tanggal Lahir')
                    ->native(false)
                    ->displayFormat('d F Y')
                    ->maxDate(now()),
                Select::make('marital_status')
                    ->label('Status Pernikahan')
                    ->options(MaritalStatus::class)
                    ->native(false),
                Select::make('religion')
                    ->label('Agama')
                    ->options([
                        'Islam' => 'Islam',
                        'Kristen' => 'Kristen',
                        'Katolik' => 'Katolik',
                        'Hindu' => 'Hindu',
                        'Buddha' => 'Buddha',
                        'Konghucu' => 'Konghucu',
                        'Lainnya' => 'Lainnya',
                    ])
                    ->native(false),
                TextInput::make('phone')
                    ->label('Nomor HP / Telepon')
                    ->tel()
                    ->maxLength(30)
                    ->helperText('Nomor kontak utama karyawan.'),
                Toggle::make('whatsapp_same_as_phone')
                    ->label('Nomor WhatsApp sama dengan nomor HP')
                    ->default(false)
                    ->live()
                    ->inline(false)
                    ->afterStateUpdated(function (bool $state, callable $set, Get $get): void {
                        if ($state) {
                            $set('whatsapp_number', $get('phone'));
                        }
                    }),
                TextInput::make('whatsapp_number')
                    ->label('Nomor WhatsApp')
                    ->maxLength(30)
                    ->rule(fn (Get $get): \Closure => function (string $attribute, $value, \Closure $fail) use ($get): void {
                        if ((bool) $get('whatsapp_same_as_phone')) {
                            return;
                        }

                        if (filled($value) && ! preg_match('/^[0-9+\-\s()]+$/', (string) $value)) {
                            $fail('Format nomor WhatsApp tidak valid.');
                        }
                    })
                    ->disabled(fn (Get $get): bool => (bool) $get('whatsapp_same_as_phone'))
                    ->dehydrated(fn (Get $get): bool => ! (bool) $get('whatsapp_same_as_phone'))
                    ->nullable()
                    ->helperText(fn (Get $get): ?string => (bool) $get('whatsapp_same_as_phone')
                        ? 'Mengikuti nomor HP / telepon.'
                        : 'Isi jika nomor WhatsApp berbeda dengan nomor HP.'),
                Textarea::make('address')
                    ->label('Alamat Lengkap')
                    ->rows(3)
                    ->columnSpanFull(),
            ]);
    }

    private static function fotoWajahTab(): Tab
    {
        return Tab::make('Foto & Wajah')
            ->icon(Heroicon::OutlinedCamera)
            ->columns(2)
            ->schema([
                FileUpload::make('profile_photo')
                    ->label('Foto Profil')
                    ->image()
                    ->imageEditor()
                    ->directory('karyawan/profil')
                    ->maxSize(2048),
                FileUpload::make('face_photo')
                    ->label('Foto Referensi Wajah')
                    ->helperText('Wajah lurus ke depan, dipakai untuk pencocokan saat absen kamera.')
                    ->image()
                    ->directory('karyawan/wajah')
                    ->maxSize(2048),
                Textarea::make('face_embedding')
                    ->label('Face Embedding')
                    ->helperText('Data vektor wajah, terisi otomatis dari aplikasi HP (read-only).')
                    ->rows(3)
                    ->disabled()
                    ->dehydrated(false)
                    ->columnSpanFull(),
            ]);
    }

    private static function kepegawaianTab(): Tab
    {
        return Tab::make('Kepegawaian')
            ->icon(Heroicon::OutlinedBriefcase)
            ->columns(2)
            ->schema([
                Select::make('department_id')
                    ->label('Divisi / Departemen')
                    ->relationship('department', 'name')
                    ->searchable()
                    ->preload()
                    ->createOptionForm([
                        TextInput::make('name')->label('Nama Divisi')->required()->unique('departments', 'name'),
                    ]),
                Select::make('position_id')
                    ->label('Jabatan')
                    ->relationship('position', 'name')
                    ->searchable()
                    ->preload()
                    ->createOptionForm([
                        TextInput::make('name')->label('Nama Jabatan')->required()->unique('positions', 'name'),
                    ]),
                Select::make('employment_status_id')
                    ->label('Status Karyawan')
                    ->relationship(
                        'employeeStatus',
                        'name',
                        modifyQueryUsing: fn ($query) => $query->where('is_active', true)->orderBy('sort_order')->orderBy('name'),
                    )
                    ->searchable()
                    ->preload()
                    ->native(false)
                    ->createOptionForm([
                        TextInput::make('name')
                            ->label('Nama Status')
                            ->required()
                            ->maxLength(100)
                            ->unique(EmployeeStatus::class, 'name'),
                    ])
                    ->createOptionUsing(fn (array $data): int => EmployeeStatus::query()->create([
                        'name' => $data['name'],
                        'is_active' => true,
                    ])->getKey())
                    ->helperText('Pilih status dari master data atau tambah status baru.'),
                Select::make('work_shift_id')
                    ->label('Jadwal Kerja / Shift')
                    ->relationship('workShift', 'name')
                    ->searchable()
                    ->preload(),
                Select::make('attendance_mode')
                    ->label('Mode Lokasi Absen')
                    ->options(AttendanceMode::class)
                    ->default(AttendanceMode::Wfo->value)
                    ->required()
                    ->native(false)
                    ->live(),
                Select::make('work_location_id')
                    ->label('Lokasi Kerja Utama')
                    ->relationship('workLocation', 'name')
                    ->searchable()
                    ->preload()
                    ->required(fn (Get $get): bool => $get('attendance_mode') === AttendanceMode::Wfo->value)
                    ->helperText('Wajib diisi untuk mode WFO, opsional untuk Sales / WFH.'),
                DatePicker::make('join_date')
                    ->label('Tanggal Masuk')
                    ->native(false)
                    ->displayFormat('d F Y'),
                DatePicker::make('contract_end_date')
                    ->label('Tanggal Berakhir Kontrak')
                    ->native(false)
                    ->displayFormat('d F Y')
                    ->helperText('Diisi jika status Kontrak / Probation.'),
                DatePicker::make('resign_date')
                    ->label('Tanggal Berhenti / Resign')
                    ->native(false)
                    ->displayFormat('d F Y')
                    ->helperText('Diisi jika karyawan sudah keluar.'),
                TextInput::make('annual_leave_quota')
                    ->label('Kuota Cuti Tahunan')
                    ->numeric()
                    ->minValue(0)
                    ->step(0.5)
                    ->default(12)
                    ->suffix('hari'),
            ]);
    }

    private static function gajiBankTab(): Tab
    {
        return Tab::make('Gaji & Bank')
            ->icon(Heroicon::OutlinedBanknotes)
            ->columns(2)
            ->schema([
                Select::make('salary_type')
                    ->label('Skema / Tipe Gaji')
                    ->options(SalaryType::class)
                    ->native(false)
                    ->placeholder('Belum diatur')
                    ->helperText('Opsional. Pilih jika skema gaji karyawan sudah ditentukan.'),
                TextInput::make('salary_amount')
                    ->label('Nominal Gaji')
                    ->numeric()
                    ->minValue(0)
                    ->prefix('Rp')
                    ->placeholder('Belum diatur')
                    ->helperText('Opsional. Isi sesuai tipe gaji: per jam, per hari, atau per bulan.'),
                Select::make('bank_id')
                    ->label('Nama Bank')
                    ->relationship(
                        'bank',
                        'name',
                        modifyQueryUsing: fn ($query) => $query->where('is_active', true)->orderBy('name'),
                    )
                    ->searchable()
                    ->preload()
                    ->native(false)
                    ->createOptionForm([
                        TextInput::make('name')
                            ->label('Nama Bank')
                            ->required()
                            ->maxLength(100)
                            ->unique(Bank::class, 'name'),
                    ])
                    ->createOptionUsing(fn (array $data): int => Bank::query()->create([
                        'name' => $data['name'],
                        'is_active' => true,
                    ])->getKey())
                    ->helperText('Pilih bank dari master data atau tambah bank baru.'),
                TextInput::make('bank_account_number')
                    ->label('Nomor Rekening')
                    ->maxLength(50),
                TextInput::make('bank_account_name')
                    ->label('Nama Pemilik Rekening')
                    ->maxLength(255)
                    ->columnSpanFull(),
            ]);
    }
}
