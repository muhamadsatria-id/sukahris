<?php

namespace App\Filament\Resources\FeatureRules\Tables;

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

class FeatureRulesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('scope_type')->label('Berlaku untuk')->badge()
                    ->formatStateUsing(fn ($state): string => $state === 'employee' ? 'Karyawan' : 'Divisi'),
                TextColumn::make('target_name')->label('Target')
                    ->state(fn ($record): string => $record->scope?->full_name ?? $record->scope?->name ?? '-'),
                TextColumn::make('feature')->label('Fitur')->searchable()
                    ->formatStateUsing(fn ($state): string => \App\Support\FeatureResolver::features()[$state] ?? (string) $state),
                IconColumn::make('is_enabled')->label('Aktif')->boolean(),
            ])
            ->filters([
                SelectFilter::make('scope_type')->label('Berlaku untuk')->options(['department' => 'Divisi', 'employee' => 'Karyawan']),
                SelectFilter::make('feature')->label('Fitur')->options(\App\Support\FeatureResolver::features()),
                TernaryFilter::make('is_enabled')->label('Status')->placeholder('Semua')->trueLabel('Aktif')->falseLabel('Nonaktif'),
            ])
            ->defaultSort('scope_type')
            ->modifyQueryUsing(fn (Builder $query) => $query->with('scope'))
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    Action::make('lihatKaryawan')
                        ->label('Lihat Karyawan')->icon(Heroicon::OutlinedUsers)
                        ->url(fn ($record): string => $record->scope_type === 'employee'
                            ? \App\Filament\Resources\Employees\EmployeeResource::getUrl('edit', ['record' => $record->scope_id])
                            : \App\Filament\Resources\Employees\EmployeeResource::getUrl('index', ['filters' => ['department_id' => ['value' => $record->scope_id]]])),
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
