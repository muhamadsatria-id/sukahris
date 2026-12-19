<?php

namespace App\Filament\Resources\Departments\Tables;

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

class DepartmentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Nama Divisi')->searchable()->sortable(),
                TextColumn::make('employees_count')->label('Jumlah Karyawan')->counts('employees')->sortable(),
                TextColumn::make('created_at')->label('Dibuat')->dateTime('d M Y H:i')->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('name')
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    Action::make('lihatKaryawan')
                        ->label('Lihat Karyawan')
                        ->icon(Heroicon::OutlinedUsers)
                        ->url(fn ($record): string => \App\Filament\Resources\Employees\EmployeeResource::getUrl('index', ['filters' => ['department_id' => ['value' => $record->getKey()]]])),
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
