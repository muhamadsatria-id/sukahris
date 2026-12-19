<?php

namespace App\Providers;

use App\Models\Employee;
use App\Policies\AllowAllPolicy;
use App\Support\Permissions;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/**
 * Menghubungkan role/hak akses ke otorisasi Laravel & Filament.
 *  - $user->can('leaves.approve')      => cek hak akses langsung
 *  - viewAny/create/update/delete model => dipetakan ke "<modul>.view/create/edit/delete"
 *  - role "Full akses" selalu diizinkan
 */
class PermissionServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        foreach (array_keys(Permissions::modelPrefixes()) as $model) {
            Gate::policy($model, AllowAllPolicy::class);
        }

        Gate::before(function ($user, string $ability, array $arguments = []) {
            if (! $user instanceof Employee) {
                return null;
            }

            if ($user->isFullAccess()) {
                return true;
            }

            if (Permissions::exists($ability)) {
                return $user->hasPermission($ability);
            }

            $subject = $arguments[0] ?? null;
            $class = is_object($subject) ? $subject::class : (is_string($subject) ? $subject : null);
            $prefix = $class ? Permissions::prefixFor($class) : null;
            $action = Permissions::actionFor($ability);

            if ($prefix === null || $action === null) {
                return null;
            }

            return $user->hasPermission("{$prefix}.{$action}");
        });
    }
}
