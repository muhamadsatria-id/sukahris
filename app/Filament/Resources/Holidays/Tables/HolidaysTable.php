<?php

namespace App\Filament\Resources\Holidays\Tables;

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

class HolidaysTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')->label('Tanggal')->date('l, d F Y')->sortable(),
                TextColumn::make('name')->label('Nama Hari Libur')->searchable(),
                TextColumn::make('is_national_holiday')->label('Jenis')->badge()
                    ->formatStateUsing(fn ($state): string => $state ? 'Libur Nasional' : 'Cuti Bersama')
                    ->color(fn ($state): string => $state ? 'danger' : 'warning'),
            ])
            ->filters([
                TernaryFilter::make('is_national_holiday')->label('Jenis')->placeholder('Semua')->trueLabel('Libur Nasional')->falseLabel('Cuti Bersama'),
                SelectFilter::make('tahun')->label('Tahun')
                    ->options(fn (): array => collect(range(now()->year - 2, now()->year + 2))->mapWithKeys(fn ($y) => [$y => (string) $y])->all())
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null) ? $query->whereYear('date', $data['value']) : $query),
            ])
            ->defaultSort('date', 'desc')
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    Action::make('lihatKalender')
                        ->label('Lihat di Kalender')
                        ->icon(Heroicon::OutlinedCalendarDays)
                        ->url(fn ($record): string => \App\Filament\Pages\Kalender::getUrl().'?bulan='.$record->date->format('Y-m')),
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
