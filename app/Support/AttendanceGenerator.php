<?php

namespace App\Support;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\Leave;
use Illuminate\Support\Carbon;

/** Membuat baris "Alpa" / "Izin-Cuti" untuk hari kerja yang tidak punya data absensi. */
class AttendanceGenerator
{
    /** @return array{absent:int, leave:int} */
    public static function markAbsent(Carbon $date): array
    {
        $date = $date->copy()->startOfDay();
        $result = ['absent' => 0, 'leave' => 0];

        if ($date->isFuture() || Holiday::query()->whereDate('date', $date->toDateString())->exists()) {
            return $result;
        }

        Employee::query()->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('join_date')->orWhereDate('join_date', '<=', $date->toDateString()))
            ->where(fn ($q) => $q->whereNull('resign_date')->orWhereDate('resign_date', '>', $date->toDateString()))
            ->chunkById(200, function ($employees) use ($date, &$result) {
                foreach ($employees as $e) {
                    if (! in_array($date->dayOfWeekIso, WorkCalendar::workingWeekdays($e), true)) {
                        continue;
                    }

                    if (Attendance::query()->where('employee_id', $e->getKey())->whereDate('date', $date->toDateString())->exists()) {
                        continue;
                    }

                    $onLeave = Leave::query()->where('employee_id', $e->getKey())->where('status', 'approved')
                        ->whereDate('start_date', '<=', $date->toDateString())->whereDate('end_date', '>=', $date->toDateString())->exists();

                    Attendance::query()->create([
                        'employee_id' => $e->getKey(),
                        'date' => $date->toDateString(),
                        'status' => $onLeave ? 'leave' : 'absent',
                        'notes' => $onLeave ? 'Izin / cuti disetujui' : 'Tidak ada data absensi',
                    ]);

                    $result[$onLeave ? 'leave' : 'absent']++;
                }
            });

        ActivityLogger::log('generate', 'Rekap alpa '.$date->format('d/m/Y').": {$result['absent']} alpa, {$result['leave']} izin/cuti", null, $result, 'Absensi');

        return $result;
    }
}
