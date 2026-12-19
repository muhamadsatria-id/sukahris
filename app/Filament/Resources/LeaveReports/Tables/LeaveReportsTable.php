<?php

namespace App\Filament\Resources\LeaveReports\Tables;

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

class LeaveReportsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ...\App\Support\LeaveTable::columns(),
                TextColumn::make('reason')->label('Alasan')->limit(40)->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                ...\App\Support\LeaveTable::filters(),
            ])
            ->defaultSort('created_at', 'desc')
            ->headerActions([
                Action::make('export')
                    ->label('Export')->icon(Heroicon::OutlinedArrowDownTray)->color('gray')
                    ->modalHeading('Export Laporan Cuti')
                    ->modalDescription('Data yang diexport mengikuti filter yang sedang aktif di tabel.')
                    ->modalSubmitActionLabel('Download')
                    ->schema([Select::make('format')->label('Format File')->options(\App\Support\TableExporter::formats())->default('xlsx')->required()->native(false)])
                    ->action(function (array $data, $livewire) {
                        $query = \App\Support\TableExporter::tableQuery($livewire, \App\Models\Leave::query());
                        $rows = $query->with(['employee.department', 'leaveType', 'approvalLogs'])->get()->map(fn ($l) => [
                            $l->created_at?->format('d/m/Y H:i'), $l->employee?->nip, $l->employee?->full_name, $l->employee?->department?->name,
                            $l->leaveType?->name, $l->start_date?->format('d/m/Y'), $l->end_date?->format('d/m/Y'), $l->total_days,
                            $l->reason, $l->status?->label(), $l->processed_at?->format('d/m/Y H:i'), $l->approvalLogs->last()?->notes,
                        ]);

                        return \App\Support\TableExporter::download($data['format'], 'laporan-cuti-'.now()->format('Ymd-His'), 'Laporan Izin & Cuti',
                            ['Diajukan', 'NIP', 'Nama', 'Divisi', 'Jenis', 'Mulai', 'Selesai', 'Hari', 'Alasan', 'Status', 'Diproses', 'Catatan Approver'], $rows);
                    }),
            ])
            ->recordActions([
                ActionGroup::make([
                    \App\Support\LeaveTable::timelineAction(),
                    Action::make('lihatKaryawan')
                        ->label('Lihat Karyawan')->icon(Heroicon::OutlinedUsers)
                        ->url(fn ($record): string => \App\Filament\Resources\Employees\EmployeeResource::getUrl('edit', ['record' => $record->employee_id])),
                    Action::make('bukaPengajuan')
                        ->label('Buka Pengajuan')->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                        ->url(fn ($record): string => \App\Filament\Resources\Leaves\LeaveResource::getUrl('edit', ['record' => $record])),
                ])->tooltip('Aksi'),
            ]);
    }
}
