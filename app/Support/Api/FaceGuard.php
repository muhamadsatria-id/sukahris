<?php

namespace App\Support\Api;

use App\Models\AppSetting;
use App\Models\Employee;
use App\Models\SystemSetting;

/**
 * Verifikasi wajah dilakukan DI HP (sesuai keputusan); server memeriksa bahwa wajah sudah terdaftar
 * dan skor kecocokan yang dikirim aplikasi memenuhi ambang (Pengaturan Sistem > Absensi).
 */
class FaceGuard
{
    public static function verify(Employee $employee, mixed $score): void
    {
        if (! AppSetting::current()->require_face_recognition) {
            return;
        }

        if (blank($employee->face_embedding)) {
            throw new ApiException('Wajah Anda belum terdaftar. Daftarkan wajah terlebih dahulu.', 422, 'FACE_NOT_REGISTERED');
        }

        $threshold = (float) SystemSetting::get('face_match_threshold', 0.6);

        if (! is_numeric($score) || (float) $score < $threshold) {
            throw new ApiException('Wajah tidak cocok. Coba lagi dengan pencahayaan yang cukup.', 422, 'FACE_MISMATCH', ['threshold' => $threshold]);
        }
    }
}
