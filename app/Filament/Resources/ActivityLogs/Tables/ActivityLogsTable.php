<?php

namespace App\Filament\Resources\ActivityLogs\Tables;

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

class ActivityLogsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')->label('Waktu')->dateTime('d M Y H:i:s')->sortable(),
                TextColumn::make('employee.full_name')->label('Pengguna')->placeholder('Sistem')->searchable(),
                TextColumn::make('action')->label('Aksi')->badge()
                    ->color(fn ($state): string => match ($state) {
                        'created' => 'success', 'updated' => 'info', 'deleted', 'rejected', 'login_failed' => 'danger',
                        'approved' => 'success', 'login', 'logout' => 'gray', default => 'warning',
                    }),
                TextColumn::make('module')->label('Modul')->searchable()->toggleable(),
                TextColumn::make('description')->label('Keterangan')->searchable()->wrap()->limit(90),
                TextColumn::make('ip_address')->label('IP')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('employee_id')->label('Pengguna')->relationship('employee', 'full_name')->searchable()->preload(),
                SelectFilter::make('action')->label('Aksi')->options(fn (): array => \App\Models\ActivityLog::query()->distinct()->orderBy('action')->pluck('action', 'action')->all()),
                SelectFilter::make('module')->label('Modul')->options(fn (): array => \App\Models\ActivityLog::query()->whereNotNull('module')->distinct()->orderBy('module')->pluck('module', 'module')->all()),
                Filter::make('periode')->label('Periode')
                    ->schema([DatePicker::make('dari')->label('Dari')->native(false), DatePicker::make('sampai')->label('Sampai')->native(false)])
                    ->query(fn (Builder $q, array $data): Builder => $q
                        ->when($data['dari'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
                        ->when($data['sampai'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))),
            ])
            ->defaultSort('created_at', 'desc')
            ->headerActions([
                Action::make('export')
                    ->label('Export')->icon(Heroicon::OutlinedArrowDownTray)->color('gray')
                    ->modalHeading('Export Log Aktivitas')
                    ->modalDescription('Data yang diexport mengikuti filter yang sedang aktif (maksimal 5.000 baris terbaru).')
                    ->modalSubmitActionLabel('Download')
                    ->schema([Select::make('format')->label('Format File')->options(\App\Support\TableExporter::formats())->default('xlsx')->required()->native(false)])
                    ->action(function (array $data, $livewire) {
                        $query = \App\Support\TableExporter::tableQuery($livewire, \App\Models\ActivityLog::query()->latest());
                        $rows = $query->with('employee')->limit(5000)->get()->map(fn ($l) => [
                            $l->created_at?->format('d/m/Y H:i:s'), $l->employee?->full_name ?? 'Sistem', $l->action, $l->module, $l->description, $l->ip_address,
                        ]);

                        return \App\Support\TableExporter::download($data['format'], 'log-aktivitas-'.now()->format('Ymd-His'), 'Log Aktivitas Sistem',
                            ['Waktu', 'Pengguna', 'Aksi', 'Modul', 'Keterangan', 'IP'], $rows);
                    }),
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('detail')
                        ->label('Lihat Detail')->icon(Heroicon::OutlinedEye)
                        ->modalHeading('Detail Aktivitas')
                        ->modalContent(fn ($record) => view('filament.activity-detail', ['record' => $record->load('employee')]))
                        ->modalSubmitAction(false)->modalCancelActionLabel('Tutup'),
                    Action::make('lihatPengguna')
                        ->label('Lihat Pengguna')->icon(Heroicon::OutlinedUser)
                        ->visible(fn ($record): bool => filled($record->employee_id))
                        ->url(fn ($record): string => \App\Filament\Resources\Employees\EmployeeResource::getUrl('edit', ['record' => $record->employee_id])),
                ])->tooltip('Aksi'),
            ]);
    }
}
