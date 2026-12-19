<?php

namespace App\Filament\Resources\Roles\Tables;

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

class RolesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Role')->searchable()->sortable(),
                TextColumn::make('description')->label('Keterangan')->limit(60)->toggleable(),
                IconColumn::make('is_full_access')->label('Full Akses')->boolean(),
                TextColumn::make('permissions')->label('Jumlah Fitur')->state(fn ($record): string => $record->is_full_access ? 'Semua' : count($record->permissions ?? []).' fitur'),
                TextColumn::make('employees_count')->label('Pengguna')->counts('employees')->sortable(),
                IconColumn::make('is_system')->label('Bawaan')->boolean()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('name')
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    Action::make('lihatPengguna')
                        ->label('Lihat Pengguna')->icon(Heroicon::OutlinedUsers)
                        ->url(fn ($record): string => \App\Filament\Resources\Employees\EmployeeResource::getUrl('index', ['filters' => ['role_id' => ['value' => $record->getKey()]]])),
                    \App\Support\DeletionGuard::deleteAction()
                        ->visible(fn ($record): bool => ! $record->is_system && $record->employees()->doesntExist()),
                ])->tooltip('Aksi'),
            ]);
    }
}
