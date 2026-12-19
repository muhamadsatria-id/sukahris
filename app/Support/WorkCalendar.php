<?php

namespace App\Support;

use App\Models\Employee;
use App\Models\Holiday;
use Illuminate\Support\Carbon;

/** Menghitung hari kerja efektif (tanpa hari libur mingguan sesuai shift & tanggal merah). */
class WorkCalendar
{
    /** @return list<int> hari kerja ISO (1 = Senin ... 7 = Minggu); default Senin-Jumat */
    public static function workingWeekdays(?Employee $employee): array
    {
        $details = $employee?->loadMissing('workShift.details')->workShift?->details;

        if (! $details || $details->isEmpty()) {
            return [1, 2, 3, 4, 5];
        }

        return $details->where('is_working_day', true)->pluck('day_of_week')->map(fn ($d) => (int) $d)->values()->all();
    }

    /** @return list<string> tanggal (Y-m-d) libur nasional & cuti bersama dalam rentang */
    public static function holidayDates(Carbon $start, Carbon $end): array
    {
        return Holiday::query()
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->pluck('date')
            ->map(fn ($d) => Carbon::parse($d)->toDateString())
            ->all();
    }

    public static function effectiveDays(?Employee $employee, Carbon $start, Carbon $end, bool $calendarDays = false): float
    {
        $start = $start->copy()->startOfDay();
        $end = $end->copy()->startOfDay();

        if ($end->lt($start)) {
            return 0.0;
        }

        if ($calendarDays) {
            return (float) ((int) $start->diffInDays($end) + 1);
        }

        $weekdays = self::workingWeekdays($employee);
        $holidays = self::holidayDates($start, $end);
        $count = 0;

        for ($d = $start->copy(); $d->lte($end); $d->addDay()) {
            if (in_array($d->dayOfWeekIso, $weekdays, true) && ! in_array($d->toDateString(), $holidays, true)) {
                $count++;
            }
        }

        return (float) $count;
    }

    /** Dipakai form (nilai mentah): null jika data belum lengkap. */
    public static function effectiveDaysFor(mixed $employeeId, mixed $typeId, mixed $start, mixed $end): ?float
    {
        if (blank($start) || blank($end)) {
            return null;
        }

        $employee = $employeeId ? Employee::query()->find($employeeId) : null;
        $type = $typeId ? \App\Models\LeaveType::query()->find($typeId) : null;

        return self::effectiveDays($employee, Carbon::parse($start), Carbon::parse($end), (bool) $type?->count_calendar_days);
    }
}
