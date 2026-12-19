<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Employees\EmployeeResource;
use App\Models\Employee;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class ContractEndingWidget extends TableWidget
{
    protected static ?int $sort = 8;

    protected int|string|array $columnSpan = 1;

    public function table(Table $table): Table
    {
        return $table
            ->heading('Kontrak Berakhir (60 Hari ke Depan)')
            ->query(fn (): Builder => Employee::query()->where('is_active', true)
                ->whereBetween('contract_end_date', [today()->toDateString(), today()->addDays(60)->toDateString()])
                ->orderBy('contract_end_date')->limit(8))
            ->columns([
                TextColumn::make('full_name')->label('Karyawan'),
                TextColumn::make('contract_end_date')->label('Berakhir')->date('d M Y'),
            ])
            ->recordUrl(fn (Employee $record): string => EmployeeResource::getUrl('edit', ['record' => $record]))
            ->emptyStateHeading('Tidak ada kontrak yang segera berakhir')
            ->paginated(false);
    }
}
