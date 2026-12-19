<?php

namespace App\Filament\Resources\LeaveTypes\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Table;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;

class LeaveTypesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),
                IconColumn::make('deduct_annual_quota')
                    ->label('Potong Kuota')
                    ->boolean(),
                IconColumn::make('is_paid')
                    ->label('Dibayar')
                    ->boolean(),
                IconColumn::make('require_attachment')
                    ->label('Wajib Lampiran')
                    ->boolean(),
                TextColumn::make('max_days_per_request')
                    ->label('Maks. Hari')
                    ->placeholder('-')
                    ->suffix(' hari'),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->defaultSort('name')
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
