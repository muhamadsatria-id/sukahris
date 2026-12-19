<?php

namespace App\Providers;

use App\Support\ActivityLogger;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

/** Mencatat otomatis semua perubahan data model + login/logout ke tabel activity_logs. */
class ActivityLogServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        foreach (['created', 'updated', 'deleted'] as $event) {
            Event::listen("eloquent.{$event}: *", function (string $name, array $payload) use ($event) {
                $model = $payload[0] ?? null;
                if ($model instanceof Model) {
                    ActivityLogger::model($event, $model);
                }
            });
        }

        Event::listen(Login::class, fn (Login $e) => ActivityLogger::log('login', 'Login ke sistem', $e->user instanceof Model ? $e->user : null, [], 'Autentikasi'));
        Event::listen(Logout::class, fn (Logout $e) => ActivityLogger::log('logout', 'Logout dari sistem', $e->user instanceof Model ? $e->user : null, [], 'Autentikasi'));
        Event::listen(Failed::class, fn (Failed $e) => ActivityLogger::log('login_failed', 'Percobaan login gagal: '.($e->credentials['email'] ?? '-'), null, [], 'Autentikasi'));
    }
}
