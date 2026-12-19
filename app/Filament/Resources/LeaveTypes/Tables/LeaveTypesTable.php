<?php

namespace App\Filament\Resources\LeaveTypes\Tables;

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

class LeaveTypesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->label('Kode')->badge()->color('gray')->searchable()->sortable(),
                TextColumn::make('name')->label('Nama')->searchable()->sortable(),
                TextColumn::make('duration_text')->label('Jatah / Durasi')->toggleable(),
                IconColumn::make('deduct_annual_quota')->label('Potong Kuota')->boolean(),
                IconColumn::make('is_paid')->label('Dibayar')->boolean(),
                IconColumn::make('require_attachment')->label('Wajib Lampiran')->boolean(),
                TextColumn::make('gender_restriction')->label('Khusus')->badge()->placeholder('Semua')
                    ->formatStateUsing(fn ($state): string => $state === 'female' ? 'Perempuan' : 'Laki-laki'),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->filters([
                TernaryFilter::make('is_active')->label('Status')->placeholder('Semua')->trueLabel('Aktif')->falseLabel('Nonaktif'),
            ])
            ->defaultSort('code')
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    Action::make('lihatPengajuan')
                        ->label('Lihat Pengajuan')
                        ->icon(Heroicon::OutlinedClipboardDocumentList)
                        ->url(fn ($record): string => \App\Filament\Resources\Leaves\LeaveResource::getUrl('index', ['filters' => ['leave_type_id' => ['value' => $record->getKey()]]])),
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
