<?php

namespace App\Providers;

use App\Models\SystemSetting;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

/** Menerapkan pengaturan sistem (nama aplikasi, zona waktu, SMTP) saat aplikasi berjalan. */
class SystemSettingsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        try {
            if (! Schema::hasTable('system_settings')) {
                return;
            }

            if ($name = SystemSetting::get('company_name')) {
                config(['app.name' => $name]);
            }

            if ($tz = SystemSetting::get('timezone')) {
                config(['app.timezone' => $tz]);
                date_default_timezone_set($tz);
            }

            if (SystemSetting::get('mail_host')) {
                config([
                    'mail.default' => 'smtp',
                    'mail.mailers.smtp.host' => SystemSetting::get('mail_host'),
                    'mail.mailers.smtp.port' => (int) SystemSetting::get('mail_port', 587),
                    'mail.mailers.smtp.username' => SystemSetting::get('mail_username'),
                    'mail.mailers.smtp.password' => SystemSetting::get('mail_password'),
                    'mail.mailers.smtp.encryption' => SystemSetting::get('mail_encryption') ?: null,
                    'mail.from.address' => SystemSetting::get('mail_from_address', config('mail.from.address')),
                    'mail.from.name' => SystemSetting::get('mail_from_name', config('app.name')),
                ]);
            }
        } catch (\Throwable) {
            // tabel belum dimigrasi / koneksi bermasalah: abaikan
        }
    }
}
