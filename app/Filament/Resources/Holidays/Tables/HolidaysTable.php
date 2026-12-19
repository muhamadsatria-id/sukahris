<?php

namespace App\Filament\Resources\Holidays\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Table;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;

class HolidaysTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')
                    ->label('Tanggal')
                    ->date('d F Y')
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Nama Hari Libur')
                    ->searchable(),
                IconColumn::make('is_national_holiday')
                    ->label('Libur Nasional')
                    ->boolean(),
            ])
            ->filters([
                TernaryFilter::make('is_national_holiday')
                    ->label('Jenis')
                    ->placeholder('Semua')
                    ->trueLabel('Libur Nasional')
                    ->falseLabel('Cuti Bersama'),
            ])
            ->defaultSort('date', 'desc')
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
