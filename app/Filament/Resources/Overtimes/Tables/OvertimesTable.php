<?php

namespace App\Filament\Resources\Overtimes\Tables;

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

class OvertimesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')->label('Tanggal')->date('D, d M Y')->sortable(),
                TextColumn::make('employee.full_name')->label('Karyawan')->searchable()->sortable(),
                TextColumn::make('employee.department.name')->label('Divisi')->toggleable(),
                TextColumn::make('start_at')->label('Waktu')
                    ->state(fn ($record): string => ($record->start_at?->format('H:i') ?? '-').' – '.($record->end_at?->format('H:i') ?? '...')),
                TextColumn::make('total_minutes')->label('Durasi')
                    ->formatStateUsing(fn ($state, $record): string => $record->isOngoing() ? 'Berlangsung' : \App\Support\OvertimeService::format((int) $state)),
                TextColumn::make('source')->label('Sumber')->badge()->toggleable()
                    ->formatStateUsing(fn ($state): string => ['attendance' => 'Absen Lembur', 'manual' => 'Input Admin', 'request' => 'Pengajuan'][$state] ?? (string) $state),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn ($state, $record): string => $record->isOngoing() ? 'Berlangsung' : ($state?->label() ?? '-'))
                    ->color(fn ($state, $record): string => $record->isOngoing() ? 'info' : \App\Support\LeaveTable::statusColor($state)),
                TextColumn::make('expires_at')->label('Batas Persetujuan')->dateTime('d M Y')->placeholder('-')
                    ->description(fn ($record): ?string => ($record->status === \App\Enums\ApprovalStatus::Pending && $record->expires_at) ? $record->expires_at->diffForHumans() : null),
                IconColumn::make('is_mock_location')->label('Fake GPS')->boolean()
                    ->trueIcon('heroicon-o-exclamation-triangle')->falseIcon('heroicon-o-minus')->trueColor('danger')->falseColor('gray')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Filter::make('menunggu_saya')->label('Menunggu persetujuan saya')->toggle()
                    ->query(fn (Builder $q): Builder => $q->whereIn('id', \App\Support\ApprovalFlow::pendingIdsFor(auth()->user(), \App\Models\Overtime::class))),
                Filter::make('segera_kedaluwarsa')->label('Segera kedaluwarsa (≤ 2 hari)')->toggle()
                    ->query(fn (Builder $q): Builder => $q->where('status', 'pending')->whereNotNull('end_at')->where('expires_at', '<=', now()->addDays(2))),
                Filter::make('periode')->label('Periode')
                    ->schema([DatePicker::make('dari')->label('Dari tanggal')->native(false), DatePicker::make('sampai')->label('Sampai tanggal')->native(false)])
                    ->query(fn (Builder $q, array $data): Builder => $q
                        ->when($data['dari'] ?? null, fn ($q, $d) => $q->whereDate('date', '>=', $d))
                        ->when($data['sampai'] ?? null, fn ($q, $d) => $q->whereDate('date', '<=', $d))),
                SelectFilter::make('status')->label('Status')->options(\App\Enums\ApprovalStatus::class),
                SelectFilter::make('employee_id')->label('Karyawan')->relationship('employee', 'full_name')->searchable()->preload(),
                SelectFilter::make('department')->label('Divisi')
                    ->options(fn (): array => \App\Models\Department::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->query(fn (Builder $q, array $data): Builder => filled($data['value'] ?? null)
                        ? $q->whereHas('employee', fn ($e) => $e->where('department_id', $data['value'])) : $q),
                SelectFilter::make('source')->label('Sumber')->options(['attendance' => 'Absen Lembur', 'manual' => 'Input Admin', 'request' => 'Pengajuan']),
                TernaryFilter::make('is_mock_location')->label('Fake GPS')->placeholder('Semua')->trueLabel('Terdeteksi')->falseLabel('Normal'),
            ])
            ->defaultSort('date', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with('employee.department'))
            ->headerActions([
                Action::make('proses')
                    ->label('Proses Kedaluwarsa')->icon(Heroicon::OutlinedClock)->color('gray')
                    ->visible(fn (): bool => (bool) auth()->user()?->can('approval_rules.override'))
                    ->requiresConfirmation()
                    ->modalHeading('Proses pengajuan kedaluwarsa?')
                    ->modalDescription('Pengajuan lembur yang melewati batas persetujuan akan ditandai Kedaluwarsa. Ini juga berjalan otomatis setiap hari.')
                    ->action(function (): void {
                        $n = \App\Support\OvertimeService::expireDue();
                        Notification::make()->title("{$n} pengajuan ditandai kedaluwarsa")->success()->send();
                    }),
                Action::make('export')
                    ->label('Export')->icon(Heroicon::OutlinedArrowDownTray)->color('gray')
                    ->visible(fn (): bool => (bool) auth()->user()?->can('overtimes.export'))
                    ->modalHeading('Export Lembur')
                    ->modalDescription('Data yang diexport mengikuti filter yang sedang aktif (maksimal 5.000 baris).')
                    ->modalSubmitActionLabel('Download')
                    ->schema([Select::make('format')->label('Format File')->options(\App\Support\TableExporter::formats())->default('xlsx')->required()->native(false)])
                    ->action(function (array $data, $livewire) {
                        $query = \App\Support\TableExporter::tableQuery($livewire, \App\Models\Overtime::query()->latest('date'));
                        $rows = $query->with('employee.department')->limit(5000)->get()->map(fn ($o) => [
                            $o->date?->format('d/m/Y'), $o->employee?->nip, $o->employee?->full_name, $o->employee?->department?->name,
                            $o->start_at?->format('H:i'), $o->end_at?->format('H:i'), $o->total_minutes, $o->status?->label(),
                            ['attendance' => 'Absen Lembur', 'manual' => 'Input Admin', 'request' => 'Pengajuan'][$o->source] ?? $o->source, $o->description,
                        ]);

                        return \App\Support\TableExporter::download($data['format'], 'lembur-'.now()->format('Ymd-His'), 'Laporan Lembur',
                            ['Tanggal', 'NIP', 'Nama', 'Divisi', 'Mulai', 'Selesai', 'Durasi (mnt)', 'Status', 'Sumber', 'Keterangan'], $rows);
                    }),
            ])
            ->recordActions([
                ActionGroup::make([
                    \App\Support\LeaveTable::approveAction(),
                    \App\Support\LeaveTable::rejectAction(),
                    \App\Support\LeaveTable::cancelAction('overtimes.approve'),
                    Action::make('bukaKembali')
                        ->label('Buka Kembali')->icon(Heroicon::OutlinedArrowPath)->color('warning')
                        ->visible(fn ($record): bool => $record->status === \App\Enums\ApprovalStatus::Expired && (bool) auth()->user()?->can('approval_rules.override'))
                        ->requiresConfirmation()
                        ->modalHeading('Buka kembali pengajuan?')
                        ->modalDescription('Status kembali Menunggu dan batas persetujuan diperpanjang sesuai pengaturan.')
                        ->action(function ($record): void {
                            \App\Support\OvertimeService::reopen($record);
                            Notification::make()->title('Pengajuan dibuka kembali')->success()->send();
                        }),
                    Action::make('detail')
                        ->label('Detail & Foto')->icon(Heroicon::OutlinedPhoto)
                        ->modalHeading('Detail Lembur')
                        ->modalContent(fn ($record) => view('filament.overtime-detail', ['record' => $record->load('employee')]))
                        ->modalSubmitAction(false)->modalCancelActionLabel('Tutup'),
                    Action::make('riwayat')
                        ->label('Riwayat Approval')->icon('heroicon-o-clock')
                        ->modalHeading('Riwayat Pengajuan')
                        ->modalContent(fn ($record) => view('filament.approval-history', [
                            'title' => $record->employee?->full_name.' · lembur '.$record->date?->translatedFormat('d F Y'),
                            'reason' => $record->description,
                            'logs' => $record->approvalLogs()->with('approver')->get(),
                            'rules' => \App\Support\ApprovalFlow::rules($record),
                            'done' => \App\Support\ApprovalFlow::approvedLevels($record),
                        ]))
                        ->modalSubmitAction(false)->modalCancelActionLabel('Tutup'),
                    EditAction::make()->visible(fn ($record): bool => in_array($record->status, [\App\Enums\ApprovalStatus::Pending], true)),
                    Action::make('peta')
                        ->label('Buka Lokasi di Google Maps')->icon(Heroicon::OutlinedMapPin)
                        ->visible(fn ($record): bool => filled($record->start_latitude))
                        ->url(fn ($record): string => 'https://www.google.com/maps?q='.$record->start_latitude.','.$record->start_longitude)
                        ->openUrlInNewTab(),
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
