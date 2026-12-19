<?php

namespace App\Filament\Resources\Employees\Actions;

use App\Models\Department;
use App\Models\Employee;
use App\Support\EmployeeImporter;
use App\Support\TableExporter;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;

class EmployeeBulkActions
{
    public static function import(): Action
    {
        return Action::make('import')
            ->label('Import')
            ->icon(Heroicon::OutlinedArrowUpTray)
            ->color('gray')
            ->visible(fn (): bool => (bool) auth()->user()?->can('employees.import'))
            ->modalHeading('Import Data Karyawan')
            ->modalSubmitActionLabel('Mulai Import')
            ->modalWidth('2xl')
            ->schema([
                Section::make('Petunjuk Import')
                    ->description(new HtmlString(view('filament.import-karyawan-info')->render()))
                    ->columnSpanFull(),
                FileUpload::make('file')
                    ->label('File Excel / CSV')
                    ->required()
                    ->disk('local')
                    ->directory('imports')
                    ->maxSize(5120)
                    ->acceptedFileTypes([
                        'text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel',
                        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    ]),
            ])
            ->action(function (array $data): void {
                $disk = Storage::disk('local');

                try {
                    $r = EmployeeImporter::import($disk->path($data['file']));
                } catch (\Throwable $e) {
                    Notification::make()->title('Import gagal dibaca')->body($e->getMessage())->danger()->send();

                    return;
                } finally {
                    $disk->delete($data['file']);
                }

                $body = implode('<br>', [
                    '✔ Berhasil ditambahkan: <b>'.$r['created'].'</b> data',
                    '⚠ Dilewati karena sudah ada: <b>'.$r['skipped'].'</b> data',
                    '✖ Gagal (data tidak valid): <b>'.$r['failed'].'</b> data',
                ]);

                if ($r['messages']) {
                    $body .= '<br><br>'.collect($r['messages'])->take(15)->map(fn ($m) => '• '.e($m))->implode('<br>');
                    if (count($r['messages']) > 15) {
                        $body .= '<br>… dan '.(count($r['messages']) - 15).' catatan lainnya.';
                    }
                }

                Notification::make()
                    ->title('Import selesai')
                    ->body(new HtmlString($body))
                    ->color($r['failed'] > 0 ? 'warning' : 'success')
                    ->icon($r['failed'] > 0 ? 'heroicon-o-exclamation-triangle' : 'heroicon-o-check-circle')
                    ->persistent()
                    ->send();
            });
    }

    public static function export(): Action
    {
        return Action::make('export')
            ->label('Export')
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->color('gray')
            ->visible(fn (): bool => (bool) auth()->user()?->can('employees.export'))
            ->modalHeading('Export Data Karyawan')
            ->modalSubmitActionLabel('Download')
            ->schema([
                Select::make('format')->label('Format File')->options(TableExporter::formats())->default('xlsx')->required()->native(false),
                Select::make('department_id')->label('Divisi')->placeholder('Semua divisi')->native(false)
                    ->options(fn (): array => Department::query()->orderBy('name')->pluck('name', 'id')->all()),
                Select::make('is_active')->label('Status Akun')->placeholder('Semua')->native(false)
                    ->options(['1' => 'Aktif', '0' => 'Nonaktif']),
            ])
            ->action(function (array $data) {
                $rows = Employee::query()
                    ->with(['department', 'position', 'employmentStatus', 'workLocation', 'role'])
                    ->when($data['department_id'] ?? null, fn ($q, $v) => $q->where('department_id', $v))
                    ->when(($data['is_active'] ?? '') !== '', fn ($q) => $q->where('is_active', (bool) $data['is_active']))
                    ->orderBy('full_name')
                    ->get()
                    ->map(fn (Employee $e) => [
                        $e->nip, $e->full_name, $e->email, $e->role?->name, $e->department?->name, $e->position?->name,
                        $e->employmentStatus?->name, $e->attendance_mode?->label(), $e->workLocation?->name,
                        $e->join_date?->format('d/m/Y'), $e->phone, $e->whatsapp, $e->bank_name, $e->bank_account_number,
                        $e->is_active ? 'Aktif' : 'Nonaktif',
                    ]);

                return TableExporter::download(
                    $data['format'],
                    'data-karyawan-'.now()->format('Ymd-His'),
                    'Data Karyawan',
                    ['NIP', 'Nama Lengkap', 'Email', 'Role', 'Divisi', 'Jabatan', 'Status Karyawan', 'Mode Absen', 'Lokasi Kerja',
                        'Tanggal Masuk', 'No. HP', 'WhatsApp', 'Bank', 'No. Rekening', 'Status Akun'],
                    $rows,
                );
            });
    }
}
