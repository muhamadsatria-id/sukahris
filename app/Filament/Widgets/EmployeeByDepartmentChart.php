<?php

namespace App\Filament\Widgets;

use App\Models\Department;
use Filament\Widgets\ChartWidget;

class EmployeeByDepartmentChart extends ChartWidget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 1;

    public function getHeading(): ?string
    {
        return 'Karyawan per Divisi';
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getData(): array
    {
        $rows = Department::query()->withCount(['employees' => fn ($q) => $q->where('is_active', true)])
            ->having('employees_count', '>', 0)->orderByDesc('employees_count')->get();

        $palette = ['#2563eb', '#16a34a', '#d97706', '#dc2626', '#7c3aed', '#0891b2', '#db2777', '#65a30d', '#ea580c', '#475569'];

        return [
            'datasets' => [[
                'data' => $rows->pluck('employees_count')->all(),
                'backgroundColor' => $rows->keys()->map(fn ($i) => $palette[$i % count($palette)])->all(),
            ]],
            'labels' => $rows->pluck('name')->all(),
        ];
    }
}
