<?php

namespace App\Filament\Resources\WorkLocations\Tables;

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

class WorkLocationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Nama Lokasi')->searchable()->sortable(),
                TextColumn::make('address')->label('Alamat')->limit(40)->toggleable(),
                TextColumn::make('radius_meter')->label('Radius')->suffix(' m')->sortable(),
                TextColumn::make('employees_count')->label('Karyawan')->counts('employees')->sortable(),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->filters([
                TernaryFilter::make('is_active')->label('Status')->placeholder('Semua')->trueLabel('Aktif')->falseLabel('Nonaktif'),
            ])
            ->defaultSort('name')
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    Action::make('petaGoogle')
                        ->label('Buka di Google Maps')
                        ->icon(Heroicon::OutlinedMap)
                        ->url(fn ($record): string => 'https://www.google.com/maps?q='.$record->latitude.','.$record->longitude)
                        ->openUrlInNewTab(),
                    Action::make('lihatKaryawan')
                        ->label('Lihat Karyawan')
                        ->icon(Heroicon::OutlinedUsers)
                        ->url(fn ($record): string => \App\Filament\Resources\Employees\EmployeeResource::getUrl('index', ['filters' => ['work_location_id' => ['value' => $record->getKey()]]])),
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
