<?php

namespace App\Filament\Widgets;

use App\Models\Attendance;
use Filament\Widgets\ChartWidget;

class AttendanceTrendChart extends ChartWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 1;

    public function getHeading(): ?string
    {
        return 'Tren Kehadiran 30 Hari Terakhir';
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        $from = today()->subDays(29);
        $rows = Attendance::query()
            ->whereDate('date', '>=', $from->toDateString())
            ->selectRaw('date, status, COUNT(*) as total')
            ->groupBy('date', 'status')
            ->get()
            ->groupBy(fn ($r) => \Illuminate\Support\Carbon::parse($r->date)->toDateString());

        $labels = $present = $late = $absent = [];
        for ($d = $from->copy(); $d->lte(today()); $d->addDay()) {
            $day = $rows->get($d->toDateString(), collect());
            $labels[] = $d->format('d M');
            $present[] = (int) ($day->firstWhere('status', 'present')->total ?? 0);
            $late[] = (int) ($day->firstWhere('status', 'late')->total ?? 0);
            $absent[] = (int) ($day->firstWhere('status', 'absent')->total ?? 0);
        }

        return [
            'datasets' => [
                ['label' => 'Tepat Waktu', 'data' => $present, 'borderColor' => '#16a34a', 'backgroundColor' => '#16a34a33', 'tension' => 0.3],
                ['label' => 'Terlambat', 'data' => $late, 'borderColor' => '#d97706', 'backgroundColor' => '#d9770633', 'tension' => 0.3],
                ['label' => 'Alpa', 'data' => $absent, 'borderColor' => '#dc2626', 'backgroundColor' => '#dc262633', 'tension' => 0.3],
            ],
            'labels' => $labels,
        ];
    }
}
