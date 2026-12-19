<?php

namespace App\Filament\Resources\WorkShifts\Tables;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class WorkShiftsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Nama Shift')->searchable()->sortable(),
                TextColumn::make('description')->label('Keterangan')->limit(50)->toggleable(),
                TextColumn::make('details_count')->label('Hari Diatur')->counts('details'),
                TextColumn::make('employees_count')->label('Karyawan')->counts('employees')->sortable(),
            ])
            ->defaultSort('name')
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    Action::make('lihatKaryawan')
                        ->label('Lihat Karyawan')
                        ->icon(Heroicon::OutlinedUsers)
                        ->url(fn ($record): string => \App\Filament\Resources\Employees\EmployeeResource::getUrl('index', ['filters' => ['work_shift_id' => ['value' => $record->getKey()]]])),
                    \App\Support\DeletionGuard::deleteAction(),
                ])->tooltip('Aksi'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    \App\Support\DeletionGuard::bulkAction(),
                ]),
            ]);
    }
}
