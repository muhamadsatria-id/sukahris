<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Api\ApiException;
use App\Support\Api\ApiFormat;
use App\Support\Api\ApiResponse;
use App\Enums\AttendanceMethod;
use App\Models\AppSetting;
use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\Leave;
use App\Models\SystemSetting;
use App\Support\ActivityLogger;
use App\Support\AttendanceCalculator;
use App\Support\CorrectionRules;
use App\Support\WorkCalendar;
use App\Support\Api\FaceGuard;
use App\Support\Api\GeoGuard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class AttendanceController extends Controller
{
    use ApiResponse;

    /** Status absensi hari ini + jadwal shift (untuk beranda aplikasi). */
    public function today(Request $request): JsonResponse
    {
        $e = $request->user();
        $date = today();
        $att = Attendance::query()->where('employee_id', $e->id)->whereDate('date', $date)->first();
        $detail = AttendanceCalculator::shiftDetail($e, $date);
        $holiday = Holiday::query()->whereDate('date', $date)->first();
        $onLeave = $this->onLeave($e, $date);
        $working = in_array($date->dayOfWeekIso, WorkCalendar::workingWeekdays($e), true);
        $free = $working && ! $holiday && ! $onLeave;

        return $this->ok([
            'date' => $date->toDateString(),
            'server_time' => now()->toIso8601String(),
            'is_working_day' => $working,
            'holiday' => $holiday?->name,
            'on_leave' => $onLeave,
            'shift' => $detail ? [
                'name' => $e->workShift?->name,
                'check_in_time' => $detail->check_in_time ? substr($detail->check_in_time, 0, 5) : null,
                'check_out_time' => $detail->check_out_time ? substr($detail->check_out_time, 0, 5) : null,
                'break_start' => $detail->break_start ? substr($detail->break_start, 0, 5) : null,
                'break_end' => $detail->break_end ? substr($detail->break_end, 0, 5) : null,
                'late_tolerance_minutes' => (int) $detail->late_tolerance_minutes,
                'max_late_minutes' => $detail->max_late_minutes,
                'auto_checkin_radius' => (bool) $detail->auto_checkin_radius,
                'auto_checkout_enabled' => (bool) $detail->auto_checkout_enabled,
            ] : null,
            'attendance' => ApiFormat::attendance($att),
            'can_check_in' => $free && ! $att?->check_in_at,
            'can_check_out' => (bool) ($att?->check_in_at && ! $att?->check_out_at),
            'require_selfie' => SystemSetting::bool('selfie_required', true),
            'require_face' => (bool) AppSetting::current()->require_face_recognition,
        ]);
    }

    public function checkIn(Request $request): JsonResponse
    {
        $e = $request->user();
        $this->feature($e, 'show_attendance', 'Absensi');
        $data = $this->validatePunch($request);
        $now = now();
        $date = today();

        if (Holiday::query()->whereDate('date', $date)->exists() || ! in_array($date->dayOfWeekIso, WorkCalendar::workingWeekdays($e), true)) {
            throw new ApiException('Hari ini bukan hari kerja.', 422, 'NOT_WORKING_DAY');
        }

        if ($this->onLeave($e, $date)) {
            throw new ApiException('Anda sedang izin/cuti hari ini.', 422, 'ON_LEAVE');
        }

        $att = Attendance::query()->firstOrNew(['employee_id' => $e->id, 'date' => $date->toDateString()]);

        if ($att->check_in_at) {
            throw new ApiException('Anda sudah absen masuk hari ini.', 409, 'ALREADY_CHECKED_IN');
        }

        $method = $data['method'] ?? 'manual';
        $detail = AttendanceCalculator::shiftDetail($e, $date);

        if ($method === 'auto_radius') {
            $this->feature($e, 'show_auto_attendance', 'Absen otomatis');
            if (! $detail?->auto_checkin_radius) {
                throw new ApiException('Absen otomatis tidak diaktifkan pada jadwal Anda.', 403, 'AUTO_NOT_ALLOWED');
            }
        }

        if ($detail?->check_in_time) {
            $start = $date->copy()->setTimeFromTimeString($detail->check_in_time);
            $early = (int) SystemSetting::get('early_checkin_minutes', 60);

            if ($now->lt($start->copy()->subMinutes($early))) {
                throw new ApiException('Belum waktunya absen masuk (mulai '.$start->copy()->subMinutes($early)->format('H:i').').', 422, 'TOO_EARLY');
            }

            if ($detail->max_late_minutes && $now->gt($start->copy()->addMinutes((int) $detail->max_late_minutes))) {
                throw new ApiException('Batas waktu absen masuk terlewati. Ajukan absen susulan.', 422, 'LATE_LIMIT');
            }
        }

        $geo = GeoGuard::check($e, $request, true);
        FaceGuard::verify($e, $request->input('face_score'));

        $att->fill([
            'check_in_at' => $now,
            'check_in_latitude' => $geo['lat'], 'check_in_longitude' => $geo['lng'],
            'check_in_photo' => $request->hasFile('photo') ? $request->file('photo')->store('absensi/'.$date->format('Y/m'), 'public') : null,
            'check_in_method' => $method === 'auto_radius' ? AttendanceMethod::AutoRadius : AttendanceMethod::Manual,
            'is_mock_location' => $geo['mock'],
            'work_location_id' => $geo['location']?->id ?? $e->work_location_id,
        ]);
        $att->fill(AttendanceCalculator::compute($e, $date, $now, null))->save();

        ActivityLogger::log('check_in', 'Absen masuk '.$now->format('H:i').' ('.$att->status?->label().')', $att, [], 'Absensi');

        return $this->ok(ApiFormat::attendance($att->refresh()), 'Absen masuk berhasil', 201);
    }

    public function checkOut(Request $request): JsonResponse
    {
        $e = $request->user();
        $this->feature($e, 'show_attendance', 'Absensi');
        $data = $this->validatePunch($request);
        $now = now();
        $date = today();

        $att = Attendance::query()->where('employee_id', $e->id)->whereDate('date', $date)->first();

        if (! $att?->check_in_at) {
            throw new ApiException('Anda belum absen masuk hari ini.', 422, 'NOT_CHECKED_IN');
        }

        if ($att->check_out_at) {
            throw new ApiException('Anda sudah absen pulang hari ini.', 409, 'ALREADY_CHECKED_OUT');
        }

        $geo = GeoGuard::check($e, $request, true);
        FaceGuard::verify($e, $request->input('face_score'));

        $att->fill([
            'check_out_at' => $now,
            'check_out_latitude' => $geo['lat'], 'check_out_longitude' => $geo['lng'],
            'check_out_photo' => $request->hasFile('photo') ? $request->file('photo')->store('absensi/'.$date->format('Y/m'), 'public') : null,
            'check_out_method' => ($data['method'] ?? 'manual') === 'auto_radius' ? AttendanceMethod::AutoRadius : AttendanceMethod::Manual,
            'is_mock_location' => $att->is_mock_location || $geo['mock'],
        ]);
        $att->fill(AttendanceCalculator::compute($e, $date, $att->check_in_at, $now))->save();

        ActivityLogger::log('check_out', 'Absen pulang '.$now->format('H:i'), $att, [], 'Absensi');

        return $this->ok(ApiFormat::attendance($att->refresh()), 'Absen pulang berhasil');
    }

    /** Kalender kehadiran sebulan: ?month=2026-12 */
    public function history(Request $request): JsonResponse
    {
        $data = $request->validate(['month' => ['nullable', 'regex:/^\d{4}-\d{2}$/']]);
        $e = $request->user();
        $first = Carbon::parse(($data['month'] ?? now()->format('Y-m')).'-01')->startOfMonth();
        $last = $first->copy()->endOfMonth();

        $atts = Attendance::query()->where('employee_id', $e->id)->whereBetween('date', [$first->toDateString(), $last->toDateString()])->get()
            ->keyBy(fn (Attendance $a) => $a->date->toDateString());
        $holidays = Holiday::query()->whereBetween('date', [$first->toDateString(), $last->toDateString()])->get()->keyBy(fn ($h) => $h->date->toDateString());
        $leaves = Leave::query()->with('leaveType')->where('employee_id', $e->id)->where('status', 'approved')
            ->whereDate('start_date', '<=', $last->toDateString())->whereDate('end_date', '>=', $first->toDateString())->get();
        $weekdays = WorkCalendar::workingWeekdays($e);

        $summary = ['present' => 0, 'late' => 0, 'leave' => 0, 'absent' => 0, 'work_minutes' => 0];
        $days = [];

        for ($d = $first->copy(); $d->lte($last); $d->addDay()) {
            $key = $d->toDateString();
            $att = $atts->get($key);
            $leave = $leaves->first(fn (Leave $l) => $l->start_date->lte($d) && $l->end_date->gte($d));
            $status = $att ? ($att->status?->value ?? (string) $att->status) : ($leave ? 'leave' : null);
            $kind = $status ?? ($holidays->has($key) ? 'holiday' : (! in_array($d->dayOfWeekIso, $weekdays, true) ? 'off' : null));

            if (isset($summary[$kind])) {
                $summary[$kind]++;
            }
            $summary['work_minutes'] += (int) ($att->work_minutes ?? 0);

            $days[] = [
                'date' => $key, 'kind' => $kind, 'note' => $holidays->get($key)?->name ?? $leave?->leaveType?->name,
                'attendance' => ApiFormat::attendance($att),
            ];
        }

        return $this->ok(['month' => $first->format('Y-m'), 'summary' => $summary, 'days' => $days]);
    }

    // --- Absen susulan
    public function corrections(Request $request): JsonResponse
    {
        $this->feature($request->user(), 'show_late_submission', 'Absen susulan');

        $rows = AttendanceCorrection::query()->where('employee_id', $request->user()->id)->latest()->paginate(20);

        return $this->ok([
            'items' => $rows->getCollection()->map(fn ($c) => ApiFormat::correction($c))->values(),
            'meta' => ['page' => $rows->currentPage(), 'last_page' => $rows->lastPage(), 'total' => $rows->total()],
        ]);
    }

    public function storeCorrection(Request $request): JsonResponse
    {
        $e = $request->user();
        $this->feature($e, 'show_late_submission', 'Absen susulan');

        $data = $request->validate([
            'attendance_date' => 'required|date',
            'type' => 'required|in:missed_check_in,missed_check_out,both',
            'check_in_time' => 'nullable|date_format:H:i',
            'check_out_time' => 'nullable|date_format:H:i',
            'reason' => 'required|string|max:1000',
            'evidence_photo' => 'nullable|image|max:4096',
        ]);

        $errors = CorrectionRules::checkFormData($data + ['employee_id' => $e->id]);
        if ($errors) {
            throw new ApiException($errors[0], 422, 'RULE_VIOLATION', $errors);
        }

        $c = AttendanceCorrection::query()->create([
            'employee_id' => $e->id,
            'attendance_date' => $data['attendance_date'],
            'type' => $data['type'],
            'check_in_time' => $data['check_in_time'] ?? null,
            'check_out_time' => $data['check_out_time'] ?? null,
            'reason' => $data['reason'],
            'evidence_photo' => $request->hasFile('evidence_photo') ? $request->file('evidence_photo')->store('absen-susulan', 'public') : null,
            'status' => 'pending',
        ]);

        return $this->ok(ApiFormat::correction($c), 'Pengajuan absen susulan terkirim', 201);
    }

    private function validatePunch(Request $request): array
    {
        $selfie = SystemSetting::bool('selfie_required', true);

        return $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'accuracy' => 'nullable|numeric|min:0',
            'is_mock_location' => 'sometimes|boolean',
            'face_score' => 'nullable|numeric|between:0,1',
            'method' => 'sometimes|in:manual,auto_radius',
            'photo' => ($selfie ? 'required' : 'nullable').'|image|max:4096',
        ]);
    }

    private function onLeave(Employee $e, Carbon $date): bool
    {
        return Leave::query()->where('employee_id', $e->id)->where('status', 'approved')
            ->whereDate('start_date', '<=', $date->toDateString())->whereDate('end_date', '>=', $date->toDateString())->exists();
    }
}
