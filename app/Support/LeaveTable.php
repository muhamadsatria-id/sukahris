<?php

namespace App\Support;

use App\Enums\ApprovalStatus;
use App\Models\Department;
use App\Models\Leave;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;

/** Komponen tabel yang dipakai bersama oleh "Izin & Cuti" dan "Laporan Cuti". */
class LeaveTable
{
    public static function statusColor(mixed $state): string
    {
        return match ($state) {
            ApprovalStatus::Approved => 'success',
            ApprovalStatus::Rejected => 'danger',
            ApprovalStatus::Cancelled, ApprovalStatus::Expired => 'gray',
            default => 'warning',
        };
    }

    public static function columns(): array
    {
        return [
            TextColumn::make('employee.full_name')->label('Karyawan')->searchable()->sortable(),
            TextColumn::make('employee.department.name')->label('Divisi')->toggleable(),
            TextColumn::make('leaveType.name')->label('Jenis')->searchable(),
            TextColumn::make('start_date')->label('Mulai')->date('d M Y')->sortable(),
            TextColumn::make('end_date')->label('Selesai')->date('d M Y')->sortable(),
            TextColumn::make('total_days')->label('Hari')->suffix(' hari'),
            TextColumn::make('status')->label('Status')->badge()->color(fn ($state) => self::statusColor($state)),
            TextColumn::make('created_at')->label('Diajukan')->dateTime('d M Y H:i')->sortable()->toggleable(),
            TextColumn::make('processed_at')->label('Diproses')->dateTime('d M Y H:i')->placeholder('-')->toggleable(isToggledHiddenByDefault: true),
        ];
    }

    public static function filters(): array
    {
        return [
            Filter::make('menunggu_saya')->label('Menunggu persetujuan saya')->toggle()
                ->query(fn (Builder $q): Builder => $q->whereIn('id', ApprovalFlow::pendingIdsFor(auth()->user(), Leave::class))),
            SelectFilter::make('employee_id')->label('Karyawan')->relationship('employee', 'full_name')->searchable()->preload(),
            SelectFilter::make('status')->label('Status')->options(ApprovalStatus::class),
            SelectFilter::make('leave_type_id')->label('Jenis Izin / Cuti')->relationship('leaveType', 'name')->searchable()->preload(),
            SelectFilter::make('department')->label('Divisi')
                ->options(fn (): array => Department::query()->orderBy('name')->pluck('name', 'id')->all())
                ->query(fn (Builder $q, array $data): Builder => filled($data['value'] ?? null)
                    ? $q->whereHas('employee', fn ($e) => $e->where('department_id', $data['value'])) : $q),
            Filter::make('periode')->label('Periode')
                ->schema([
                    DatePicker::make('dari')->label('Dari tanggal')->native(false),
                    DatePicker::make('sampai')->label('Sampai tanggal')->native(false),
                ])
                ->query(fn (Builder $q, array $data): Builder => $q
                    ->when($data['dari'] ?? null, fn ($q, $d) => $q->whereDate('end_date', '>=', $d))
                    ->when($data['sampai'] ?? null, fn ($q, $d) => $q->whereDate('start_date', '<=', $d))),
        ];
    }

    public static function approveAction(): Action
    {
        return Action::make('setujui')
            ->label('Setujui')->icon(Heroicon::OutlinedCheckCircle)->color('success')
            ->visible(fn ($record): bool => ApprovalFlow::canAct(auth()->user(), $record))
            ->modalHeading('Setujui Pengajuan')
            ->schema([Textarea::make('notes')->label('Catatan (opsional)')->rows(2)])
            ->action(function ($record, array $data): void {
                try {
                    $final = ApprovalService::decide($record, ApprovalStatus::Approved, $data['notes'] ?? null);
                    Notification::make()->title($final ? 'Pengajuan disetujui' : 'Persetujuan Anda dicatat, menunggu level berikutnya')->success()->send();
                } catch (\Throwable $e) {
                    Notification::make()->title('Gagal memproses')->body($e->getMessage())->danger()->send();
                }
            });
    }

    public static function rejectAction(): Action
    {
        return Action::make('tolak')
            ->label('Tolak')->icon(Heroicon::OutlinedXCircle)->color('danger')
            ->visible(fn ($record): bool => ApprovalFlow::canAct(auth()->user(), $record))
            ->modalHeading('Tolak Pengajuan')
            ->schema([Textarea::make('notes')->label('Alasan Penolakan')->required()->rows(2)])
            ->action(function ($record, array $data): void {
                try {
                    ApprovalService::decide($record, ApprovalStatus::Rejected, $data['notes']);
                    Notification::make()->title('Pengajuan ditolak')->danger()->send();
                } catch (\Throwable $e) {
                    Notification::make()->title('Gagal memproses')->body($e->getMessage())->danger()->send();
                }
            });
    }

    public static function cancelAction(string $permission = 'leaves.approve'): Action
    {
        return Action::make('batalkan')
            ->label('Batalkan Persetujuan')->icon(Heroicon::OutlinedArrowUturnLeft)->color('warning')
            ->visible(fn ($record): bool => $record->status === ApprovalStatus::Approved && (bool) auth()->user()?->can($permission))
            ->modalHeading('Batalkan persetujuan?')
            ->modalDescription('Status berubah menjadi Dibatalkan dan kuota cuti yang sudah terpotong dikembalikan.')
            ->modalSubmitActionLabel('Ya, Batalkan')
            ->schema([Textarea::make('notes')->label('Alasan pembatalan')->required()->rows(2)])
            ->action(function ($record, array $data): void {
                try {
                    ApprovalService::cancel($record, $data['notes']);
                    Notification::make()->title('Persetujuan dibatalkan, kuota dikembalikan')->success()->send();
                } catch (\Throwable $e) {
                    Notification::make()->title('Gagal membatalkan')->body($e->getMessage())->danger()->send();
                }
            });
    }

    public static function timelineAction(): Action
    {
        return Action::make('riwayat')
            ->label('Riwayat Approval')
            ->icon('heroicon-o-clock')
            ->modalHeading('Riwayat Pengajuan')
            ->modalContent(fn ($record) => view('filament.leave-timeline', [
                'record' => $record->load(['employee', 'leaveType', 'approvalLogs.approver']),
                'rules' => ApprovalFlow::rules($record),
                'done' => ApprovalFlow::approvedLevels($record),
            ]))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Tutup');
    }
}
