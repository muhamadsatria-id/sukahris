<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Api\ApiException;
use App\Support\Api\ApiFormat;
use App\Support\Api\ApiResponse;
use App\Models\ActivityLog;
use App\Models\AppSetting;
use App\Models\Holiday;
use App\Models\Payroll;
use App\Models\SystemSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InfoController extends Controller
{
    use ApiResponse;

    /** Publik (tanpa login): dipakai splash screen. */
    public function config(): JsonResponse
    {
        $s = AppSetting::current();

        return $this->ok([
            'app_name' => config('app.name'),
            'maintenance_mode' => (bool) $s->maintenance_mode,
            'min_android_version' => $s->min_android_version,
            'min_ios_version' => $s->min_ios_version,
            'server_time' => now()->toIso8601String(),
            'timezone' => config('app.timezone'),
            'company_logo' => ApiFormat::url(SystemSetting::get('company_logo')),
        ]);
    }

    public function holidays(Request $request): JsonResponse
    {
        $year = (int) $request->query('year', now()->year);

        return $this->ok(Holiday::query()->whereYear('date', $year)->orderBy('date')->get()->map(fn ($h) => [
            'date' => $h->date->toDateString(), 'name' => $h->name, 'type' => $h->is_national_holiday ? 'holiday' : 'leave',
        ])->values());
    }

    public function payslips(Request $request): JsonResponse
    {
        $this->feature($request->user(), 'show_payslip', 'Slip gaji');

        return $this->ok(Payroll::query()->where('employee_id', $request->user()->id)->where('status', 'published')
            ->orderByDesc('period_year')->orderByDesc('period_month')->get()->map(fn ($p) => $this->payslip($p))->values());
    }

    public function payslipShow(Request $request, int $id): JsonResponse
    {
        $this->feature($request->user(), 'show_payslip', 'Slip gaji');
        $p = Payroll::query()->where('employee_id', $request->user()->id)->where('status', 'published')->findOrFail($id);

        return $this->ok($this->payslip($p));
    }

    private function payslip(Payroll $payroll): array
    {
        return [
            'id' => $payroll->id, 'period_month' => (int) $payroll->period_month, 'period_year' => (int) $payroll->period_year,
            'base_pay' => (float) $payroll->base_pay, 'overtime_pay' => (float) $payroll->overtime_pay,
            'additional_amount' => (float) $payroll->additional_amount, 'late_deduction' => (float) $payroll->late_deduction,
            'absent_deduction' => (float) $payroll->absent_deduction, 'other_deduction' => (float) $payroll->other_deduction,
            'net_salary' => (float) $payroll->net_salary, 'details' => $payroll->details, 'published_at' => $payroll->published_at?->toIso8601String(),
        ];
    }

    public function activities(Request $request): JsonResponse
    {
        $this->feature($request->user(), 'show_activity_log', 'Riwayat aktivitas');

        return $this->ok(ActivityLog::query()->where('employee_id', $request->user()->id)->latest()->limit(50)->get()->map(fn ($l) => [
            'action' => $l->action, 'module' => $l->module, 'description' => $l->description, 'at' => $l->created_at?->toIso8601String(),
        ])->values());
    }
}
