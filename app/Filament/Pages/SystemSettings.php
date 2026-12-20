<?php

namespace App\Filament\Pages;

use App\Enums\OvertimeRateType;
use App\Enums\LateDeductionType;
use App\Models\AppSetting;
use App\Models\PayrollSetting;
use App\Models\SystemSetting;
use App\Support\MobileMenu;
use BackedEnum;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class SystemSettings extends Page
{
    protected string $view = 'filament.pages.system-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Pengaturan Sistem';

    protected static ?string $title = 'Pengaturan Sistem';

    protected static ?string $slug = 'pengaturan-sistem';

    /** @var array<string, mixed> */
    public ?array $data = [];

    /** grup => [key => nilai bawaan] (disimpan di tabel system_settings) */
    private const KV = [
        'general' => ['company_name' => '', 'company_address' => '', 'company_phone' => '', 'company_email' => '', 'company_logo' => null, 'timezone' => 'Asia/Jakarta'],
        'attendance' => ['gps_min_accuracy_meters' => 50, 'face_match_threshold' => 0.6, 'max_face_attempts' => 3, 'early_checkin_minutes' => 60, 'selfie_required' => true, 'force_single_device' => true],
        'integration' => ['holiday_api_provider' => 'upset', 'holiday_api_url' => 'https://tanggalmerah.upset.dev/api', 'glianalabs_api_key' => '', 'geocoding_provider' => 'nominatim', 'google_maps_api_key' => '', 'firebase_project_id' => '', 'firebase_service_account' => '', 'whatsapp_gateway_url' => '', 'whatsapp_gateway_token' => ''],
        'notification' => ['notify_email' => false, 'notify_push' => true, 'notify_whatsapp' => false, 'reminder_checkin' => true, 'reminder_minutes_before' => 15, 'mail_host' => '', 'mail_port' => 587, 'mail_encryption' => 'tls', 'mail_username' => '', 'mail_password' => '', 'mail_from_address' => '', 'mail_from_name' => ''],
        'overtime' => ['overtime_require_pre_approval' => false, 'overtime_approval_deadline_days' => 7, 'overtime_min_minutes' => 30],
        'leave' => ['annual_leave_mode' => 'disabled', 'annual_leave_days' => 12, 'annual_leave_carry_over' => false, 'annual_leave_carry_max' => 5],
        'security' => ['password_min_length' => 8, 'max_login_attempts' => 5, 'lockout_minutes' => 15, 'activity_log_retention_days' => 365],
    ];

    private const SECRETS = ['google_maps_api_key', 'firebase_service_account', 'whatsapp_gateway_token', 'glianalabs_api_key', 'mail_password'];

    private const BOOLS = ['selfie_required', 'force_single_device', 'notify_email', 'notify_push', 'notify_whatsapp', 'reminder_checkin', 'annual_leave_carry_over', 'overtime_require_pre_approval'];

    private const MOBILE_KEYS = ['show_attendance', 'show_auto_attendance', 'show_late_submission', 'show_leave_permission', 'show_overtime', 'show_payslip', 'show_activity_log', 'show_overtime_attendance',
        'require_face_recognition', 'block_mock_location', 'max_days_late_submission', 'max_days_overtime_submission', 'min_android_version', 'min_ios_version', 'maintenance_mode'];

    private const PAYROLL_KEYS = ['overtime_rate_type', 'overtime_rate_amount', 'late_deduction_type', 'late_deduction_amount', 'absent_deduction_amount', 'work_days_per_month', 'work_hours_per_day'];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can('settings.manage');
    }

    public function mount(): void
    {
        $data = [];

        foreach (self::KV as $group => $fields) {
            foreach ($fields as $key => $default) {
                $data[$group][$key] = in_array($key, self::BOOLS, true)
                    ? SystemSetting::bool($key, $default)
                    : SystemSetting::get($key, $default);
            }
        }

        $data['mobile'] = AppSetting::current()->only(self::MOBILE_KEYS);
        $data['payroll'] = PayrollSetting::current()->only(self::PAYROLL_KEYS);

        $this->form->fill($data);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('Pengaturan')->columnSpanFull()->persistTabInQueryString()->tabs([
                Tab::make('Umum')->icon(Heroicon::OutlinedBuildingOffice2)->schema([
                    Section::make('Profil Perusahaan')->columns(2)->columnSpanFull()->schema([
                        TextInput::make('general.company_name')->label('Nama Perusahaan / Aplikasi')->maxLength(255),
                        TextInput::make('general.company_email')->label('Email Perusahaan')->email(),
                        TextInput::make('general.company_phone')->label('Telepon')->tel(),
                        Select::make('general.timezone')->label('Zona Waktu')->native(false)->options([
                            'Asia/Jakarta' => 'WIB (Asia/Jakarta)', 'Asia/Makassar' => 'WITA (Asia/Makassar)', 'Asia/Jayapura' => 'WIT (Asia/Jayapura)',
                        ]),
                        Textarea::make('general.company_address')->label('Alamat')->rows(2)->columnSpanFull(),
                        FileUpload::make('general.company_logo')->label('Logo')->image()->disk('public')->visibility('public')->directory('pengaturan')->maxSize(2048),
                    ]),
                ]),
                Tab::make('Absensi')->icon(Heroicon::OutlinedFingerPrint)->schema([
                    Section::make('Aturan Absensi Global')->description('Dipakai oleh aplikasi mobile / API saat memvalidasi absen.')->columns(2)->columnSpanFull()->schema([
                        TextInput::make('attendance.gps_min_accuracy_meters')->label('Akurasi GPS Maksimal')->numeric()->suffix('meter')->helperText('Absen ditolak jika akurasi GPS lebih buruk dari ini.'),
                        TextInput::make('attendance.face_match_threshold')->label('Ambang Kecocokan Wajah')->numeric()->step(0.05)->minValue(0)->maxValue(1)->helperText('0-1. Semakin tinggi semakin ketat.'),
                        TextInput::make('attendance.max_face_attempts')->label('Maks. Percobaan Verifikasi Wajah')->numeric()->minValue(1),
                        TextInput::make('attendance.early_checkin_minutes')->label('Boleh Absen Masuk Lebih Awal')->numeric()->suffix('menit')->helperText('Sebelum jam masuk shift.'),
                        Toggle::make('attendance.selfie_required')->label('Wajib Foto Selfie Saat Absen')->inline(false),
                        Toggle::make('attendance.force_single_device')->label('Kunci 1 Akun = 1 Perangkat (Device ID)')->inline(false),
                    ]),
                ]),
                Tab::make('Aplikasi Mobile')->icon(Heroicon::OutlinedDevicePhoneMobile)->schema([
                    Section::make('Menu yang Ditampilkan')->description('Berlaku untuk semua karyawan. Aturan per divisi / karyawan diatur di menu "Aturan Fitur Karyawan".')->columns(3)->columnSpanFull()->schema(
                        collect(MobileMenu::options())->map(fn (string $label, string $key) => Toggle::make("mobile.{$key}")->label($label)->inline(false))->values()->all()
                    ),
                    Section::make('Keamanan & Versi')->columns(2)->columnSpanFull()->schema([
                        Toggle::make('mobile.require_face_recognition')->label('Wajib Verifikasi Wajah')->inline(false),
                        Toggle::make('mobile.block_mock_location')->label('Blokir Fake GPS')->inline(false),
                        Toggle::make('mobile.maintenance_mode')->label('Mode Maintenance')->inline(false)->helperText('Aplikasi mobile menampilkan halaman pemeliharaan.'),
                        TextInput::make('mobile.max_days_late_submission')->label('Maks. Hari Pengajuan Absen Susulan (H+)')->numeric()->minValue(0),
                        TextInput::make('mobile.max_days_overtime_submission')->label('Maks. Hari Pengajuan Lembur')->numeric()->minValue(0),
                        TextInput::make('mobile.min_android_version')->label('Versi Minimal Android')->placeholder('1.0.0'),
                        TextInput::make('mobile.min_ios_version')->label('Versi Minimal iOS')->placeholder('1.0.0'),
                    ]),
                ]),
                Tab::make('Lembur')->icon(Heroicon::OutlinedMoon)->schema([
                    Section::make('Aturan Lembur')->columns(2)->columnSpanFull()->schema([
                        Toggle::make('overtime.overtime_require_pre_approval')->label('Lembur wajib disetujui sebelum dimulai')->inline(false)
                            ->helperText('Nonaktif (disarankan): karyawan langsung absen lembur, atasan menyetujui menyusul, jadi lembur tidak tertunda bila approver sedang tidak membuka aplikasi.')
                            ->columnSpanFull(),
                        TextInput::make('overtime.overtime_approval_deadline_days')->label('Batas Persetujuan Susulan')->numeric()->minValue(1)->suffix('hari')
                            ->helperText('Pengajuan yang belum diproses setelah batas ini menjadi "Kedaluwarsa" (admin dapat membukanya kembali).'),
                        TextInput::make('overtime.overtime_min_minutes')->label('Durasi Lembur Minimal')->numeric()->minValue(0)->suffix('menit')
                            ->helperText('Lembur yang lebih singkat dari ini tidak dihitung.'),
                    ]),
                ]),
                Tab::make('Cuti')->icon(Heroicon::OutlinedCalendarDays)->schema([
                    Section::make('Jatah Cuti Tahunan')
                        ->description('Atur cara jatah cuti tahunan diberikan. Berlaku untuk karyawan aktif yang sudah memenuhi masa kerja minimal (lihat Jenis Izin & Cuti > Cuti Tahunan).')
                        ->columns(2)->columnSpanFull()->schema([
                            Select::make('leave.annual_leave_mode')->label('Mode Pemberian')->native(false)->live()
                                ->options([
                                    'disabled' => 'Nonaktif (kuota diatur manual)',
                                    'yearly' => 'Per tahun: jatah diberikan sekaligus tiap awal tahun',
                                    'monthly' => 'Per bulan: jatah bertambah tiap bulan',
                                ])->columnSpanFull(),
                            TextInput::make('leave.annual_leave_days')->label('Jatah per Tahun')->numeric()->minValue(0)->suffix('hari')
                                ->visible(fn (\Filament\Schemas\Components\Utilities\Get $get): bool => $get('leave.annual_leave_mode') !== 'disabled')
                                ->helperText('Mode per bulan: jatah dibagi 12 (12 hari = +1 hari/bulan).'),
                            Toggle::make('leave.annual_leave_carry_over')->label('Sisa cuti dibawa ke tahun berikutnya')->inline(false)->live()
                                ->visible(fn (\Filament\Schemas\Components\Utilities\Get $get): bool => $get('leave.annual_leave_mode') !== 'disabled'),
                            TextInput::make('leave.annual_leave_carry_max')->label('Maksimal Sisa yang Dibawa')->numeric()->minValue(0)->suffix('hari')
                                ->visible(fn (\Filament\Schemas\Components\Utilities\Get $get): bool => $get('leave.annual_leave_mode') !== 'disabled' && (bool) $get('leave.annual_leave_carry_over')),
                        ]),
                    Section::make('Penjadwalan Otomatis')
                        ->description('Pemberian jatah dijalankan setiap hari oleh perintah "hris:accrue-leave" (lihat README Paket B untuk pengaturan scheduler). Tombol "Proses Jatah Cuti Sekarang" di atas menjalankannya manual; periode yang sudah diproses dilewati.')
                        ->columnSpanFull()->schema([]),
                ]),
                Tab::make('Penggajian')->icon(Heroicon::OutlinedBanknotes)->schema([
                    Section::make('Rumus Lembur & Potongan')->columns(2)->columnSpanFull()->schema([
                        Select::make('payroll.overtime_rate_type')->label('Perhitungan Lembur')->options(OvertimeRateType::class)->native(false),
                        TextInput::make('payroll.overtime_rate_amount')->label('Nominal / Pengali Lembur per Jam')->numeric()->helperText('Nominal rupiah atau pengali (misal 1.5).'),
                        Select::make('payroll.late_deduction_type')->label('Potongan Keterlambatan')->options(LateDeductionType::class)->native(false),
                        TextInput::make('payroll.late_deduction_amount')->label('Nominal Potongan Telat')->numeric()->prefix('Rp'),
                        TextInput::make('payroll.absent_deduction_amount')->label('Potongan Alpa / Tanpa Izin')->numeric()->prefix('Rp'),
                    ]),
                    Section::make('Pembagi Gaji')->description('Dipakai untuk konversi gaji bulanan menjadi harian dan per jam.')->columns(2)->columnSpanFull()->schema([
                        TextInput::make('payroll.work_days_per_month')->label('Hari Kerja per Bulan')->numeric()->minValue(1),
                        TextInput::make('payroll.work_hours_per_day')->label('Jam Kerja per Hari')->numeric()->minValue(1),
                    ]),
                ]),
                Tab::make('Integrasi & API')->icon(Heroicon::OutlinedKey)->schema([
                    Section::make('Kalender Hari Libur Nasional')->columns(2)->columnSpanFull()->schema([
                        Select::make('integration.holiday_api_provider')->label('Penyedia API')->native(false)
                            ->options(['upset' => 'tanggalmerah.upset.dev (gratis)', 'glianalabs' => 'api.glianalabs.com']),
                        TextInput::make('integration.holiday_api_url')->label('Alamat API')->url()->helperText('Dipakai tombol "Tarik dari Kalender Nasional" di halaman Hari Libur.'),
                        TextInput::make('integration.glianalabs_api_key')->label('API Key Glianalabs')->password()->revealable()->columnSpanFull(),
                    ]),
                    Section::make('Peta & Lokasi')->columns(2)->columnSpanFull()->schema([
                        Select::make('integration.geocoding_provider')->label('Pencarian Alamat')->native(false)->options(['nominatim' => 'OpenStreetMap Nominatim (gratis)', 'google' => 'Google Maps']),
                        TextInput::make('integration.google_maps_api_key')->label('Google Maps API Key')->password()->revealable(),
                    ]),
                    Section::make('Push Notification (Firebase)')->columns(2)->columnSpanFull()->schema([
                        TextInput::make('integration.firebase_project_id')->label('Firebase Project ID'),
                        Textarea::make('integration.firebase_service_account')->label('Service Account JSON')->rows(4)->columnSpanFull()
                            ->helperText('Disimpan terenkripsi. Kosongkan jika tidak ingin mengubah.'),
                    ]),
                    Section::make('WhatsApp Gateway')->columns(2)->columnSpanFull()->schema([
                        TextInput::make('integration.whatsapp_gateway_url')->label('URL Gateway')->url(),
                        TextInput::make('integration.whatsapp_gateway_token')->label('Token')->password()->revealable(),
                    ]),
                ]),
                Tab::make('Notifikasi & Email')->icon(Heroicon::OutlinedBell)->schema([
                    Section::make('Saluran Notifikasi')->columns(3)->columnSpanFull()->schema([
                        Toggle::make('notification.notify_email')->label('Email')->inline(false),
                        Toggle::make('notification.notify_push')->label('Push Notification')->inline(false),
                        Toggle::make('notification.notify_whatsapp')->label('WhatsApp')->inline(false),
                        Toggle::make('notification.reminder_checkin')->label('Pengingat Absen Masuk')->inline(false),
                        TextInput::make('notification.reminder_minutes_before')->label('Kirim Pengingat')->numeric()->suffix('menit sebelum jam masuk'),
                    ]),
                    Section::make('Server Email (SMTP)')->columns(2)->columnSpanFull()->schema([
                        TextInput::make('notification.mail_host')->label('Host'),
                        TextInput::make('notification.mail_port')->label('Port')->numeric(),
                        TextInput::make('notification.mail_username')->label('Username'),
                        TextInput::make('notification.mail_password')->label('Password')->password()->revealable(),
                        Select::make('notification.mail_encryption')->label('Enkripsi')->native(false)->options(['tls' => 'TLS', 'ssl' => 'SSL'])->placeholder('Tanpa enkripsi'),
                        TextInput::make('notification.mail_from_address')->label('Alamat Pengirim')->email(),
                        TextInput::make('notification.mail_from_name')->label('Nama Pengirim'),
                    ]),
                ]),
                Tab::make('Keamanan & Data')->icon(Heroicon::OutlinedShieldCheck)->schema([
                    Section::make('Keamanan Login')->columns(2)->columnSpanFull()->schema([
                        TextInput::make('security.password_min_length')->label('Panjang Password Minimal')->numeric()->minValue(6),
                        TextInput::make('security.max_login_attempts')->label('Maks. Percobaan Login')->numeric()->minValue(1),
                        TextInput::make('security.lockout_minutes')->label('Durasi Terkunci')->numeric()->suffix('menit'),
                    ]),
                    Section::make('Retensi Data')->columns(2)->columnSpanFull()->schema([
                        TextInput::make('security.activity_log_retention_days')->label('Simpan Log Aktivitas')->numeric()->suffix('hari'),
                    ]),
                ]),
            ]),
        ])->statePath('data');
    }

    protected function getHeaderActions(): array
    {
        return [
            \Filament\Actions\Action::make('prosesCuti')
                ->label('Proses Jatah Cuti Sekarang')
                ->icon('heroicon-o-calendar-days')->color('gray')
                ->requiresConfirmation()
                ->modalHeading('Proses jatah cuti sekarang?')
                ->modalDescription('Menjalankan pemberian jatah cuti sesuai mode di tab Cuti (simpan pengaturan lebih dulu). Aman diulang: periode yang sudah diproses dilewati.')
                ->action(function (): void {
                    $r = \App\Support\LeaveAccrualService::run();
                    \Filament\Notifications\Notification::make()->title($r['message'])->success()->send();
                }),
        ];
    }

    public function save(): void
    {
        $state = $this->form->getState();

        foreach (self::KV as $group => $fields) {
            foreach (array_keys($fields) as $key) {
                $value = $state[$group][$key] ?? null;
                $secret = in_array($key, self::SECRETS, true);

                if ($secret && blank($value) && filled(SystemSetting::get($key))) {
                    continue; // kosong = pertahankan nilai lama
                }

                SystemSetting::put($key, $value, $group, $secret);
            }
        }

        AppSetting::current()->update($state['mobile'] ?? []);
        PayrollSetting::current()->update($state['payroll'] ?? []);

        Notification::make()->title('Pengaturan berhasil disimpan')->success()->send();
    }
}
