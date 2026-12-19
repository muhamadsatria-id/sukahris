<?php

namespace App\Filament\Widgets;

use App\Models\Attendance;
use Filament\Widgets\Widget;
use Illuminate\Contracts\View\View;

class AttendanceMapWidget extends Widget
{
    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = 'full';

    public function render(): View
    {
        $points = Attendance::query()->with('employee')
            ->whereDate('date', today()->toDateString())
            ->whereNotNull('check_in_latitude')->whereNotNull('check_in_longitude')
            ->get()
            ->map(fn (Attendance $a) => [
                'name' => $a->employee?->full_name ?? '-',
                'lat' => (float) $a->check_in_latitude,
                'lng' => (float) $a->check_in_longitude,
                'time' => $a->check_in_at?->format('H:i'),
                'field' => $a->employee?->attendance_mode?->value !== 'wfo',
                'late' => ($a->status?->value ?? $a->status) === 'late',
            ])->values()->all();

        return view('filament.widgets.attendance-map', ['points' => $points]);
    }
}
