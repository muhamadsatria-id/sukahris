<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Api\ApiException;
use App\Support\Api\ApiFormat;
use App\Support\Api\ApiResponse;
use App\Models\Employee;
use App\Models\SystemSetting;
use App\Support\ActivityLogger;
use App\Support\ApprovalFlow;
use App\Support\FeatureResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class AuthController extends Controller
{
    use ApiResponse;

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
            'device_id' => 'required|string|max:191',
            'device_name' => 'nullable|string|max:100',
            'fcm_token' => 'nullable|string',
        ]);

        $employee = Employee::query()->where('email', strtolower($data['email']))->first();

        if (! $employee || ! Hash::check($data['password'], $employee->password)) {
            ActivityLogger::log('login_failed', 'Login mobile gagal: '.$data['email'], null, [], 'Autentikasi');
            throw new ApiException('Email atau password salah.', 401, 'INVALID_CREDENTIALS');
        }

        if (! $employee->is_active) {
            throw new ApiException('Akun Anda tidak aktif. Hubungi admin.', 403, 'ACCOUNT_INACTIVE');
        }

        $single = SystemSetting::bool('force_single_device', true);

        if ($single && filled($employee->device_id) && $employee->device_id !== $data['device_id']) {
            throw new ApiException('Akun ini terdaftar di perangkat lain. Hubungi admin untuk mereset perangkat.', 403, 'DEVICE_MISMATCH');
        }

        $employee->forceFill(['device_id' => $data['device_id'], 'fcm_token' => $data['fcm_token'] ?? $employee->fcm_token])->save();

        if ($single) {
            $employee->tokens()->delete(); // satu sesi aktif
        }

        auth()->setUser($employee);
        ActivityLogger::log('login', 'Login mobile ('.($data['device_name'] ?? 'perangkat').')', $employee, [], 'Autentikasi');

        return $this->ok([
            'token' => $employee->createToken($data['device_name'] ?? 'mobile')->plainTextToken,
            'token_type' => 'Bearer',
            'employee' => ApiFormat::employee($employee),
            'features' => FeatureResolver::forEmployee($employee),
        ], 'Login berhasil');
    }

    public function logout(Request $request): JsonResponse
    {
        ActivityLogger::log('logout', 'Logout mobile', $request->user(), [], 'Autentikasi');
        $request->user()->currentAccessToken()?->delete();

        return $this->ok(null, 'Logout berhasil');
    }

    public function me(Request $request): JsonResponse
    {
        $e = $request->user();

        return $this->ok([
            'employee' => ApiFormat::employee($e),
            'features' => FeatureResolver::forEmployee($e),
            'pending_approvals' => $e->is_approver ? $this->pendingApprovals($e) : 0,
        ]);
    }

    public function updateFcmToken(Request $request): JsonResponse
    {
        $data = $request->validate(['fcm_token' => 'required|string']);
        $request->user()->forceFill(['fcm_token' => $data['fcm_token']])->save();

        return $this->ok(null, 'Token notifikasi diperbarui');
    }

    public function changePassword(Request $request): JsonResponse
    {
        $min = max(6, (int) SystemSetting::get('password_min_length', 8));
        $data = $request->validate([
            'current_password' => 'required|string',
            'password' => "required|string|min:{$min}|confirmed",
        ]);

        $e = $request->user();

        if (! Hash::check($data['current_password'], $e->password)) {
            throw new ApiException('Password saat ini salah.', 422, 'WRONG_PASSWORD');
        }

        $e->forceFill(['password' => $data['password']])->save();

        return $this->ok(null, 'Password berhasil diubah');
    }

    /** Registrasi wajah pertama kali. Registrasi ulang hanya setelah admin mengosongkan data wajah. */
    public function registerFace(Request $request): JsonResponse
    {
        $e = $request->user();

        if (filled($e->face_embedding)) {
            throw new ApiException('Wajah sudah terdaftar. Hubungi admin untuk registrasi ulang.', 403, 'FACE_ALREADY_REGISTERED');
        }

        $data = $request->validate([
            'photo' => 'required|image|max:4096',
            'embedding' => 'required|array|min:16|max:4096',
            'embedding.*' => 'numeric',
        ]);

        $e->forceFill([
            'face_photo' => $request->file('photo')->store('karyawan/wajah', 'public'),
            'face_embedding' => json_encode(array_map('floatval', $data['embedding'])),
        ])->save();

        return $this->ok(['face_registered' => true], 'Wajah berhasil didaftarkan');
    }

    /** Embedding wajah milik sendiri, untuk pencocokan di HP. */
    public function faceTemplate(Request $request): JsonResponse
    {
        $e = $request->user();

        return $this->ok([
            'face_registered' => filled($e->face_embedding),
            'embedding' => filled($e->face_embedding) ? json_decode((string) $e->face_embedding, true) : null,
            'threshold' => (float) SystemSetting::get('face_match_threshold', 0.6),
            'max_attempts' => (int) SystemSetting::get('max_face_attempts', 3),
        ]);
    }

    private function pendingApprovals(Employee $e): int
    {
        return count(ApprovalFlow::pendingIdsFor($e, \App\Models\Leave::class))
            + count(ApprovalFlow::pendingIdsFor($e, \App\Models\Overtime::class))
            + count(ApprovalFlow::pendingIdsFor($e, \App\Models\AttendanceCorrection::class));
    }
}
