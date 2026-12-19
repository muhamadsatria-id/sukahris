<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Leaves\LeaveResource;
use App\Models\Leave;
use App\Support\LeaveTable;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class LatestLeavesWidget extends TableWidget
{
    protected static ?int $sort = 7;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Pengajuan Izin & Cuti Terbaru')
            ->query(fn (): Builder => Leave::query()->with(['employee', 'leaveType'])->latest()->limit(8))
            ->columns([
                TextColumn::make('employee.full_name')->label('Karyawan'),
                TextColumn::make('leaveType.name')->label('Jenis'),
                TextColumn::make('start_date')->label('Mulai')->date('d M Y'),
                TextColumn::make('end_date')->label('Selesai')->date('d M Y'),
                TextColumn::make('status')->label('Status')->badge()->color(fn ($state) => LeaveTable::statusColor($state)),
            ])
            ->recordUrl(fn (Leave $record): string => LeaveResource::getUrl('edit', ['record' => $record]))
            ->paginated(false);
    }
}
