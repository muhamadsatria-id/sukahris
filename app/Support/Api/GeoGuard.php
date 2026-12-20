<?php

namespace App\Support\Api;

use App\Models\AppSetting;
use App\Models\Employee;
use App\Models\SystemSetting;
use App\Models\WorkLocation;
use App\Support\ActivityLogger;
use Illuminate\Http\Request;

/** Validasi lokasi: Fake GPS, akurasi GPS, dan radius lokasi kerja (WFO). */
class GeoGuard
{
    /** @return array{lat:float,lng:float,mock:bool,distance:?float,location:?WorkLocation,inside:bool} */
    public static function check(Employee $employee, Request $request, bool $enforceRadius): array
    {
        $lat = (float) $request->input('latitude');
        $lng = (float) $request->input('longitude');
        $mock = $request->boolean('is_mock_location');

        if ($mock && AppSetting::current()->block_mock_location) {
            ActivityLogger::log('blocked', 'Absen ditolak: terdeteksi Fake GPS', null, ['lat' => $lat, 'lng' => $lng], 'Absensi');
            throw new ApiException('Terdeteksi penggunaan lokasi palsu (Fake GPS). Matikan aplikasi lokasi palsu lalu coba lagi.', 422, 'MOCK_LOCATION');
        }

        $maxAccuracy = (float) SystemSetting::get('gps_min_accuracy_meters', 50);
        if ($request->filled('accuracy') && $maxAccuracy > 0 && (float) $request->input('accuracy') > $maxAccuracy) {
            throw new ApiException("Akurasi GPS kurang baik (maks. {$maxAccuracy} m). Pindah ke area terbuka lalu coba lagi.", 422, 'LOW_ACCURACY');
        }

        $location = $employee->workLocation;
        $distance = $location ? Geo::distanceMeters($lat, $lng, (float) $location->latitude, (float) $location->longitude) : null;
        $inside = $location && $distance <= (float) $location->radius_meter;
        $isWfo = ($employee->attendance_mode?->value ?? $employee->attendance_mode) === 'wfo';

        if ($enforceRadius && $isWfo) {
            if (! $location) {
                throw new ApiException('Lokasi kerja Anda belum diatur. Hubungi admin.', 422, 'NO_WORK_LOCATION');
            }

            if (! $inside) {
                throw new ApiException(
                    'Anda berada di luar radius lokasi kerja ('.round($distance).' m dari '.$location->name.', maks. '.$location->radius_meter.' m).',
                    422, 'OUT_OF_RADIUS',
                    ['distance_m' => round($distance), 'radius_m' => (int) $location->radius_meter, 'location' => $location->name],
                );
            }
        }

        return ['lat' => $lat, 'lng' => $lng, 'mock' => $mock, 'distance' => $distance, 'location' => $inside ? $location : null, 'inside' => (bool) $inside];
    }
}
