<?php

namespace App\Filament\Resources\Leaves\Tables;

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

class LeavesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('employee.full_name')->label('Karyawan')->searchable()->sortable(),
                TextColumn::make('leaveType.name')->label('Jenis')->searchable(),
                TextColumn::make('start_date')->label('Mulai')->date('d M Y')->sortable(),
                TextColumn::make('end_date')->label('Selesai')->date('d M Y')->sortable(),
                TextColumn::make('total_days')->label('Hari')->suffix(' hari'),
                TextColumn::make('status')->label('Status')->badge()->color(fn ($state) => \App\Support\LeaveTable::statusColor($state)),
                TextColumn::make('created_at')->label('Diajukan')->dateTime('d M Y H:i')->sortable()->toggleable(),
            ])
            ->filters([
                ...\App\Support\LeaveTable::filters(),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                ActionGroup::make([
                    Action::make('setujui')
                        ->label('Setujui')->icon(Heroicon::OutlinedCheckCircle)->color('success')
                        ->visible(fn ($record): bool => $record->status === \App\Enums\ApprovalStatus::Pending)
                        ->modalHeading('Setujui Pengajuan')
                        ->schema([Textarea::make('notes')->label('Catatan (opsional)')->rows(2)])
                        ->action(function ($record, array $data): void {
                            \App\Support\ApprovalService::decide($record, \App\Enums\ApprovalStatus::Approved, $data['notes'] ?? null);
                            Notification::make()->title('Pengajuan disetujui')->success()->send();
                        }),
                    Action::make('tolak')
                        ->label('Tolak')->icon(Heroicon::OutlinedXCircle)->color('danger')
                        ->visible(fn ($record): bool => $record->status === \App\Enums\ApprovalStatus::Pending)
                        ->modalHeading('Tolak Pengajuan')
                        ->schema([Textarea::make('notes')->label('Alasan Penolakan')->required()->rows(2)])
                        ->action(function ($record, array $data): void {
                            \App\Support\ApprovalService::decide($record, \App\Enums\ApprovalStatus::Rejected, $data['notes']);
                            Notification::make()->title('Pengajuan ditolak')->danger()->send();
                        }),
                    \App\Support\LeaveTable::timelineAction(),
                    EditAction::make(),
                    Action::make('lihatKaryawan')
                        ->label('Lihat Karyawan')->icon(Heroicon::OutlinedUsers)
                        ->url(fn ($record): string => \App\Filament\Resources\Employees\EmployeeResource::getUrl('edit', ['record' => $record->employee_id])),
                    DeleteAction::make(),
                ])->tooltip('Aksi'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
