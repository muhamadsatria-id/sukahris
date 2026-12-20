<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Leaves\LeaveResource;
use App\Models\AttendanceCorrection;
use App\Models\Leave;
use App\Models\Overtime;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class PendingRequestsWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected ?string $heading = 'Butuh Tindakan (Menunggu Persetujuan)';

    protected function getStats(): array
    {
        return [
            Stat::make('Izin & Cuti', Leave::query()->where('status', 'pending')->count())
                ->description('Klik untuk memproses')->icon('heroicon-o-clipboard-document-list')->color('warning')
                ->url(LeaveResource::getUrl('index', ['filters' => ['status' => ['value' => 'pending']]])),
            Stat::make('Lembur', Overtime::query()->where('status', 'pending')->whereNotNull('end_at')->count())
                ->description('Menunggu persetujuan')->icon('heroicon-o-moon')->color('warning')
                ->url(\App\Filament\Resources\Overtimes\OvertimeResource::getUrl('index', ['filters' => ['status' => ['value' => 'pending']]])),
            Stat::make('Absen Susulan', AttendanceCorrection::query()->where('status', 'pending')->count())
                ->description('Menunggu persetujuan')->icon('heroicon-o-finger-print')->color('warning'),
        ];
    }
}
