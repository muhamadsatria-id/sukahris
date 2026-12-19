<?php

namespace App\Filament\Resources\ApprovalRules\Tables;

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

class ApprovalRulesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('target_type')->label('Berlaku untuk')->badge()
                    ->formatStateUsing(fn ($state): string => $state === 'employee' ? 'Karyawan' : 'Divisi'),
                TextColumn::make('target_name')->label('Nama')
                    ->state(fn ($record): string => $record->target?->full_name ?? $record->target?->name ?? '-'),
                TextColumn::make('module_type')->label('Jenis Pengajuan')->badge(),
                TextColumn::make('approval_level')->label('Level')->badge()->color('info')->sortable(),
                TextColumn::make('approver.full_name')->label('Approver')->searchable(),
                IconColumn::make('is_mandatory')->label('Wajib')->boolean(),
            ])
            ->filters([
                SelectFilter::make('target_type')->label('Berlaku untuk')->options(['department' => 'Divisi', 'employee' => 'Karyawan']),
                SelectFilter::make('module_type')->label('Jenis Pengajuan')->options(\App\Enums\ApprovalModule::class),
                SelectFilter::make('approver_id')->label('Approver')->relationship('approver', 'full_name')->searchable()->preload(),
            ])
            ->defaultSort('target_type')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['approver', 'target']))
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    Action::make('lihatApprover')
                        ->label('Lihat Data Approver')->icon(Heroicon::OutlinedUser)
                        ->url(fn ($record): string => \App\Filament\Resources\Employees\EmployeeResource::getUrl('edit', ['record' => $record->approver_id])),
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
