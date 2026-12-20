<?php

namespace App\Http\Middleware;

use App\Models\AppSetting;
use App\Support\Api\ApiException;
use Closure;
use Illuminate\Http\Request;

/** Mode maintenance & versi minimal aplikasi (header X-App-Version, X-Platform: android|ios). */
class MobileGate
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->is('api/v1/config')) {
            return $next($request);
        }

        $s = AppSetting::current();

        if ($s->maintenance_mode) {
            throw new ApiException('Aplikasi sedang dalam pemeliharaan. Silakan coba beberapa saat lagi.', 503, 'MAINTENANCE');
        }

        $version = (string) $request->header('X-App-Version', '');
        $platform = strtolower((string) $request->header('X-Platform', ''));
        $min = $platform === 'ios' ? $s->min_ios_version : ($platform === 'android' ? $s->min_android_version : null);

        if ($version !== '' && $min && version_compare($version, (string) $min, '<')) {
            throw new ApiException("Versi aplikasi sudah usang. Perbarui ke versi {$min} atau lebih baru.", 426, 'UPGRADE_REQUIRED', ['min_version' => $min]);
        }

        return $next($request);
    }
}
