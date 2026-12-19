<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Employees\EmployeeResource;
use App\Models\Employee;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class BirthdaysWidget extends TableWidget
{
    protected static ?int $sort = 9;

    protected int|string|array $columnSpan = 1;

    public function table(Table $table): Table
    {
        return $table
            ->heading('Ulang Tahun Bulan Ini')
            ->query(fn (): Builder => Employee::query()->where('is_active', true)
                ->whereNotNull('birth_date')->whereMonth('birth_date', now()->month)
                ->orderByRaw('DAY(birth_date)')->limit(8))
            ->columns([
                TextColumn::make('full_name')->label('Karyawan'),
                TextColumn::make('birth_date')->label('Tanggal')->date('d F'),
            ])
            ->recordUrl(fn (Employee $record): string => EmployeeResource::getUrl('edit', ['record' => $record]))
            ->emptyStateHeading('Tidak ada yang berulang tahun bulan ini')
            ->paginated(false);
    }
}
