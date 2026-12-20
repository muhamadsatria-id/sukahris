<?php

use App\Http\Controllers\Api\ApprovalController;
use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\InfoController;
use App\Http\Controllers\Api\LeaveController;
use App\Http\Controllers\Api\OvertimeController;
use App\Http\Middleware\EnsureDevice;
use App\Http\Middleware\ForceJson;
use App\Http\Middleware\MobileGate;
use Illuminate\Support\Facades\Route;

/*
| API mobile HRIS, versi 1  =>  /api/v1/...
| Header wajib setelah login: Authorization: Bearer <token>, X-Device-Id: <id perangkat>
| Header disarankan: X-App-Version, X-Platform (android|ios)
*/
Route::prefix('v1')->middleware([ForceJson::class, MobileGate::class])->group(function () {
    Route::get('config', [InfoController::class, 'config']);
    Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

    Route::middleware(['auth:sanctum', EnsureDevice::class])->group(function () {
        // Akun
        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
        Route::put('me/fcm-token', [AuthController::class, 'updateFcmToken']);
        Route::put('me/password', [AuthController::class, 'changePassword']);
        Route::get('me/face', [AuthController::class, 'faceTemplate']);
        Route::post('me/face', [AuthController::class, 'registerFace']);

        // Absensi
        Route::get('attendance/today', [AttendanceController::class, 'today']);
        Route::post('attendance/check-in', [AttendanceController::class, 'checkIn'])->middleware('throttle:20,1');
        Route::post('attendance/check-out', [AttendanceController::class, 'checkOut'])->middleware('throttle:20,1');
        Route::get('attendance/history', [AttendanceController::class, 'history']);
        Route::get('attendance/corrections', [AttendanceController::class, 'corrections']);
        Route::post('attendance/corrections', [AttendanceController::class, 'storeCorrection']);

        // Izin & cuti
        Route::get('leave-types', [LeaveController::class, 'types']);
        Route::get('leaves/balance', [LeaveController::class, 'balance']);
        Route::post('leaves/preview', [LeaveController::class, 'preview']);
        Route::get('leaves', [LeaveController::class, 'index']);
        Route::post('leaves', [LeaveController::class, 'store']);
        Route::get('leaves/{leave}', [LeaveController::class, 'show']);
        Route::post('leaves/{leave}/cancel', [LeaveController::class, 'cancel']);

        // Lembur
        Route::get('overtimes', [OvertimeController::class, 'index']);
        Route::get('overtimes/current', [OvertimeController::class, 'current']);
        Route::post('overtimes/start', [OvertimeController::class, 'start']);
        Route::post('overtimes/requests', [OvertimeController::class, 'requestPre']);
        Route::get('overtimes/{overtime}', [OvertimeController::class, 'show']);
        Route::post('overtimes/{overtime}/finish', [OvertimeController::class, 'finish']);

        // Approval (atasan / approver)
        Route::get('approvals/count', [ApprovalController::class, 'count']);
        Route::get('approvals', [ApprovalController::class, 'index']);
        Route::get('approvals/{type}/{id}', [ApprovalController::class, 'show']);
        Route::post('approvals/{type}/{id}/approve', [ApprovalController::class, 'approve']);
        Route::post('approvals/{type}/{id}/reject', [ApprovalController::class, 'reject']);

        // Lainnya
        Route::get('holidays', [InfoController::class, 'holidays']);
        Route::get('payslips', [InfoController::class, 'payslips']);
        Route::get('payslips/{id}', [InfoController::class, 'payslipShow'])->whereNumber('id');
        Route::get('activities', [InfoController::class, 'activities']);
    });
});
