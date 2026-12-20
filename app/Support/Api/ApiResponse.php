<?php

namespace App\Support\Api;

use App\Models\Employee;
use App\Support\FeatureResolver;
use Illuminate\Http\JsonResponse;

trait ApiResponse
{
    protected function ok(mixed $data = null, string $message = 'OK', int $status = 200): JsonResponse
    {
        return response()->json(['success' => true, 'message' => $message, 'data' => $data], $status);
    }

    /** Pastikan fitur aktif untuk karyawan (aturan karyawan > divisi > global). */
    protected function feature(Employee $employee, string $key, string $label = 'Fitur ini'): void
    {
        if (! FeatureResolver::enabled($employee, $key)) {
            throw new ApiException("{$label} tidak aktif untuk akun Anda.", 403, 'FEATURE_DISABLED');
        }
    }
}
