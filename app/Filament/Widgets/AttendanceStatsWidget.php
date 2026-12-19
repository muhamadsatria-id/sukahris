<?php

namespace App\Filament\Widgets;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Leave;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AttendanceStatsWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    protected function getStats(): array
    {
        $today = today()->toDateString();
        $active = Employee::query()->where('is_active', true)->count();
        $present = Attendance::query()->whereDate('date', $today)->where('status', 'present')->count();
        $late = Attendance::query()->whereDate('date', $today)->where('status', 'late')->count();
        $leave = Leave::query()->where('status', 'approved')->whereDate('start_date', '<=', $today)->whereDate('end_date', '>=', $today)->count();
        $notYet = max(0, $active - $present - $late - $leave);

        return [
            Stat::make('Karyawan Aktif', $active)->description('Total karyawan aktif')->icon('heroicon-o-users')->color('primary'),
            Stat::make('Hadir Tepat Waktu', $present)->description('Hari ini')->icon('heroicon-o-check-circle')->color('success'),
            Stat::make('Terlambat', $late)->description('Hari ini')->icon('heroicon-o-clock')->color('warning'),
            Stat::make('Izin / Sakit / Cuti', $leave)->description('Disetujui, berlaku hari ini')->icon('heroicon-o-calendar-days')->color('info'),
            Stat::make('Belum Absen / Alpa', $notYet)->description('Dari karyawan aktif')->icon('heroicon-o-x-circle')->color('danger'),
        ];
    }
}
