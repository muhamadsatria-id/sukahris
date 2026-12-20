<?php

namespace App\Filament\Resources\AttendanceCorrections\Tables;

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

class AttendanceCorrectionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('employee.full_name')->label('Karyawan')->searchable()->sortable(),
                TextColumn::make('attendance_date')->label('Tanggal')->date('d M Y')->sortable(),
                TextColumn::make('type')->label('Jenis')->badge(),
                TextColumn::make('check_in_time')->label('Masuk')->formatStateUsing(fn ($state): string => $state ? substr((string) $state, 0, 5) : '-'),
                TextColumn::make('check_out_time')->label('Pulang')->formatStateUsing(fn ($state): string => $state ? substr((string) $state, 0, 5) : '-'),
                TextColumn::make('status')->label('Status')->badge()->color(fn ($state) => \App\Support\LeaveTable::statusColor($state)),
                TextColumn::make('created_at')->label('Diajukan')->dateTime('d M Y H:i')->sortable()->toggleable(),
                ImageColumn::make('evidence_photo')->label('Bukti')->disk('public')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Filter::make('menunggu_saya')->label('Menunggu persetujuan saya')->toggle()
                    ->query(fn (Builder $q): Builder => $q->whereIn('id', \App\Support\ApprovalFlow::pendingIdsFor(auth()->user(), \App\Models\AttendanceCorrection::class))),
                SelectFilter::make('status')->label('Status')->options(\App\Enums\ApprovalStatus::class),
                SelectFilter::make('employee_id')->label('Karyawan')->relationship('employee', 'full_name')->searchable()->preload(),
                SelectFilter::make('type')->label('Jenis')->options(\App\Enums\CorrectionType::class),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                ActionGroup::make([
                    \App\Support\LeaveTable::approveAction(),
                    \App\Support\LeaveTable::rejectAction(),
                    Action::make('riwayat')
                        ->label('Riwayat Approval')->icon('heroicon-o-clock')
                        ->modalHeading('Riwayat Pengajuan')
                        ->modalContent(fn ($record) => view('filament.approval-history', [
                            'title' => $record->employee?->full_name.' · absen susulan '.$record->attendance_date?->translatedFormat('d F Y'),
                            'reason' => $record->reason,
                            'logs' => $record->approvalLogs()->with('approver')->get(),
                            'rules' => \App\Support\ApprovalFlow::rules($record),
                            'done' => \App\Support\ApprovalFlow::approvedLevels($record),
                        ]))
                        ->modalSubmitAction(false)->modalCancelActionLabel('Tutup'),
                    EditAction::make()->visible(fn ($record): bool => $record->status === \App\Enums\ApprovalStatus::Pending),
                    Action::make('lihatKaryawan')
                        ->label('Lihat Karyawan')->icon(Heroicon::OutlinedUsers)
                        ->url(fn ($record): string => \App\Filament\Resources\Employees\EmployeeResource::getUrl('edit', ['record' => $record->employee_id])),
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
