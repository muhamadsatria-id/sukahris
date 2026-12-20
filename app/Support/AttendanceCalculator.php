<?php

namespace App\Support;

use App\Enums\AttendanceMethod;
use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\Employee;
use App\Models\WorkShiftDetail;
use Illuminate\Support\Carbon;

class AttendanceCalculator
{
    public static function shiftDetail(Employee $employee, Carbon $date): ?WorkShiftDetail
    {
        return $employee->loadMissing('workShift.details')->workShift?->details->firstWhere('day_of_week', $date->dayOfWeekIso);
    }

    /** @return array{status:string, late_minutes:int, work_minutes:int} */
    public static function compute(Employee $employee, Carbon $date, ?Carbon $in, ?Carbon $out): array
    {
        $date = $date->copy()->startOfDay();
        $detail = self::shiftDetail($employee, $date);
        $late = 0;
        $work = 0;

        if ($in && $detail?->check_in_time) {
            $start = $date->copy()->setTimeFromTimeString($detail->check_in_time);
            $diff = $in->gt($start) ? (int) $start->diffInMinutes($in) : 0;

            if ($diff > (int) $detail->late_tolerance_minutes) {
                $late = $diff;
            }
        }

        if ($in && $out && $out->gt($in)) {
            $work = (int) $in->diffInMinutes($out);

            if ($detail?->break_start && $detail?->break_end) {
                $bs = $date->copy()->setTimeFromTimeString($detail->break_start);
                $be = $date->copy()->setTimeFromTimeString($detail->break_end);

                if ($in->lte($bs) && $out->gte($be)) {
                    $work -= (int) $bs->diffInMinutes($be);
                }
            }
        }

        return [
            'status' => ! $in ? 'absent' : ($late > 0 ? 'late' : 'present'),
            'late_minutes' => $late,
            'work_minutes' => max(0, $work),
        ];
    }

    /** Melengkapi data form admin (status otomatis, menit telat, jam kerja). */
    public static function enrich(array $data, bool $creating = false): array
    {
        $employee = ! empty($data['employee_id']) ? Employee::query()->find($data['employee_id']) : null;

        if (! $employee || blank($data['date'] ?? null)) {
            return $data;
        }

        $date = Carbon::parse($data['date']);
        $in = filled($data['check_in_at'] ?? null) ? Carbon::parse($data['check_in_at']) : null;
        $out = filled($data['check_out_at'] ?? null) ? Carbon::parse($data['check_out_at']) : null;
        $calc = self::compute($employee, $date, $in, $out);

        $manual = $data['status'] ?? 'auto';
        $manual = $manual instanceof \BackedEnum ? $manual->value : $manual;
        $data['status'] = $manual === 'auto' ? $calc['status'] : $manual;
        $data['late_minutes'] = $calc['late_minutes'];
        $data['work_minutes'] = $calc['work_minutes'];

        if ($creating) {
            $in && $data['check_in_method'] = AttendanceMethod::AdminCorrection->value;
            $out && $data['check_out_method'] = AttendanceMethod::AdminCorrection->value;
        }

        return $data;
    }

    /** Menerapkan absen susulan yang disetujui ke data absensi. */
    public static function applyCorrection(AttendanceCorrection $c): Attendance
    {
        $employee = $c->employee;
        $date = Carbon::parse($c->attendance_date)->startOfDay();
        $type = $c->type?->value ?? $c->type;

        $att = Attendance::query()->firstOrNew(['employee_id' => $employee->getKey(), 'date' => $date->toDateString()]);

        if (in_array($type, ['missed_check_in', 'both'], true) && $c->check_in_time) {
            $att->check_in_at = $date->copy()->setTimeFromTimeString($c->check_in_time);
            $att->check_in_method = AttendanceMethod::AdminCorrection;
        }

        if (in_array($type, ['missed_check_out', 'both'], true) && $c->check_out_time) {
            $att->check_out_at = $date->copy()->setTimeFromTimeString($c->check_out_time);
            $att->check_out_method = AttendanceMethod::AdminCorrection;
        }

        $calc = self::compute($employee, $date, $att->check_in_at, $att->check_out_at);
        $att->fill($calc)->save();

        return $att;
    }
}
