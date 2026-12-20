<?php

namespace App\Filament\Resources\Attendances\Tables;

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

class AttendancesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')->label('Tanggal')->date('D, d M Y')->sortable(),
                TextColumn::make('employee.full_name')->label('Karyawan')->searchable()->sortable(),
                TextColumn::make('employee.department.name')->label('Divisi')->toggleable(),
                TextColumn::make('check_in_at')->label('Masuk')->dateTime('H:i')->placeholder('-'),
                TextColumn::make('check_out_at')->label('Pulang')->dateTime('H:i')->placeholder('-'),
                TextColumn::make('status')->label('Status')->badge()
                    ->color(fn ($state): string => match ($state) {
                        \App\Enums\AttendanceStatus::Present => 'success',
                        \App\Enums\AttendanceStatus::Late => 'warning',
                        \App\Enums\AttendanceStatus::Leave => 'info',
                        \App\Enums\AttendanceStatus::Absent => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('late_minutes')->label('Telat')->formatStateUsing(fn ($state): string => (int) $state > 0 ? $state.' mnt' : '-'),
                TextColumn::make('work_minutes')->label('Jam Kerja')->formatStateUsing(fn ($state): string => (int) $state > 0 ? intdiv((int) $state, 60).'j '.((int) $state % 60).'m' : '-'),
                TextColumn::make('check_in_method')->label('Metode')->badge()->toggleable(),
                IconColumn::make('is_mock_location')->label('Fake GPS')->boolean()
                    ->trueIcon('heroicon-o-exclamation-triangle')->falseIcon('heroicon-o-minus')->trueColor('danger')->falseColor('gray'),
                ImageColumn::make('check_in_photo')->label('Foto')->disk('public')->circular()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Filter::make('periode')->label('Periode')
                    ->schema([
                        DatePicker::make('dari')->label('Dari tanggal')->native(false)->default(now()->startOfMonth()),
                        DatePicker::make('sampai')->label('Sampai tanggal')->native(false)->default(now()),
                    ])
                    ->query(fn (Builder $q, array $data): Builder => $q
                        ->when($data['dari'] ?? null, fn ($q, $d) => $q->whereDate('date', '>=', $d))
                        ->when($data['sampai'] ?? null, fn ($q, $d) => $q->whereDate('date', '<=', $d))),
                SelectFilter::make('employee_id')->label('Karyawan')->relationship('employee', 'full_name')->searchable()->preload(),
                SelectFilter::make('status')->label('Status')->options(\App\Enums\AttendanceStatus::class),
                SelectFilter::make('department')->label('Divisi')
                    ->options(fn (): array => \App\Models\Department::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->query(fn (Builder $q, array $data): Builder => filled($data['value'] ?? null)
                        ? $q->whereHas('employee', fn ($e) => $e->where('department_id', $data['value'])) : $q),
                SelectFilter::make('check_in_method')->label('Metode')->options(\App\Enums\AttendanceMethod::class),
                TernaryFilter::make('is_mock_location')->label('Fake GPS')->placeholder('Semua')->trueLabel('Terdeteksi Fake GPS')->falseLabel('Normal'),
            ])
            ->defaultSort('date', 'desc')
            ->headerActions([
                Action::make('prosesAlpa')
                    ->label('Rekap Alpa')->icon(Heroicon::OutlinedUserMinus)->color('gray')
                    ->visible(fn (): bool => (bool) auth()->user()?->can('attendances.create'))
                    ->modalHeading('Rekap Alpa Otomatis')
                    ->modalDescription('Membuat data Alpa (atau Izin/Cuti jika disetujui) untuk karyawan yang tidak punya absensi pada hari kerja. Karyawan yang sudah punya data dilewati.')
                    ->schema([DatePicker::make('tanggal')->label('Tanggal')->native(false)->default(now()->subDay())->maxDate(today())->required()])
                    ->action(function (array $data): void {
                        $r = \App\Support\AttendanceGenerator::markAbsent(\Illuminate\Support\Carbon::parse($data['tanggal']));
                        Notification::make()->title("Selesai: {$r['absent']} alpa, {$r['leave']} izin/cuti ditambahkan")->success()->send();
                    }),
                Action::make('export')
                    ->label('Export')->icon(Heroicon::OutlinedArrowDownTray)->color('gray')
                    ->visible(fn (): bool => (bool) auth()->user()?->can('attendances.export'))
                    ->modalHeading('Export Absensi')
                    ->modalDescription('Data yang diexport mengikuti filter yang sedang aktif (maksimal 5.000 baris).')
                    ->modalSubmitActionLabel('Download')
                    ->schema([Select::make('format')->label('Format File')->options(\App\Support\TableExporter::formats())->default('xlsx')->required()->native(false)])
                    ->action(function (array $data, $livewire) {
                        $query = \App\Support\TableExporter::tableQuery($livewire, \App\Models\Attendance::query()->latest('date'));
                        $rows = $query->with(['employee.department'])->limit(5000)->get()->map(fn ($a) => [
                            $a->date?->format('d/m/Y'), $a->employee?->nip, $a->employee?->full_name, $a->employee?->department?->name,
                            $a->check_in_at?->format('H:i'), $a->check_out_at?->format('H:i'), $a->status?->label(), $a->late_minutes,
                            $a->work_minutes, $a->check_in_method?->label(), $a->is_mock_location ? 'Ya' : 'Tidak', $a->notes,
                        ]);

                        return \App\Support\TableExporter::download($data['format'], 'absensi-'.now()->format('Ymd-His'), 'Laporan Absensi',
                            ['Tanggal', 'NIP', 'Nama', 'Divisi', 'Masuk', 'Pulang', 'Status', 'Telat (mnt)', 'Jam Kerja (mnt)', 'Metode', 'Fake GPS', 'Catatan'], $rows);
                    }),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    Action::make('detail')
                        ->label('Foto & Lokasi')->icon(Heroicon::OutlinedPhoto)
                        ->modalHeading('Detail Absensi')
                        ->modalContent(fn ($record) => view('filament.attendance-detail', ['record' => $record->load(['employee', 'workLocation'])]))
                        ->modalSubmitAction(false)->modalCancelActionLabel('Tutup'),
                    Action::make('peta')
                        ->label('Buka di Google Maps')->icon(Heroicon::OutlinedMapPin)
                        ->visible(fn ($record): bool => filled($record->check_in_latitude))
                        ->url(fn ($record): string => 'https://www.google.com/maps?q='.$record->check_in_latitude.','.$record->check_in_longitude)
                        ->openUrlInNewTab(),
                    Action::make('kalender')
                        ->label('Kalender Karyawan')->icon(Heroicon::OutlinedCalendarDays)
                        ->url(fn ($record): string => \App\Filament\Pages\KalenderAbsensi::getUrl().'?karyawan='.$record->employee_id.'&bulan='.$record->date->format('Y-m')),
                    Action::make('susulan')
                        ->label('Ajukan Absen Susulan')->icon(Heroicon::OutlinedClock)
                        ->url(fn ($record): string => \App\Filament\Resources\AttendanceCorrections\AttendanceCorrectionResource::getUrl('create')),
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
