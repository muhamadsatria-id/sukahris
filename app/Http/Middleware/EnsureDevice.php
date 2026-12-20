<?php

namespace App\Http\Middleware;

use App\Models\SystemSetting;
use App\Support\Api\ApiException;
use Closure;
use Illuminate\Http\Request;

/** Akun hanya boleh dipakai di perangkat terdaftar (header X-Device-Id) dan harus aktif. */
class EnsureDevice
{
    public function handle(Request $request, Closure $next)
    {
        $employee = $request->user();

        if (! $employee || ! $employee->is_active) {
            $employee?->currentAccessToken()?->delete();
            throw new ApiException('Akun Anda tidak aktif.', 403, 'ACCOUNT_INACTIVE');
        }

        if (SystemSetting::bool('force_single_device', true) && filled($employee->device_id)) {
            $device = (string) $request->header('X-Device-Id', '');

            if ($device === '' || $device !== $employee->device_id) {
                throw new ApiException('Perangkat tidak dikenali. Login ulang atau hubungi admin untuk mereset perangkat.', 403, 'DEVICE_MISMATCH');
            }
        }

        return $next($request);
    }
}
