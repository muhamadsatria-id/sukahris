<?php

namespace App\Filament\Pages;

use App\Models\Department;
use App\Models\Overtime;
use App\Support\TableExporter;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use UnitEnum;

/** Rekap jam lembur per karyawan per bulan (jam yang disetujui menjadi dasar payroll). */
class RekapLembur extends Page
{
    protected string $view = 'filament.pages.rekap-lembur';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Laporan';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Rekap Lembur';

    protected static ?string $title = 'Rekap Lembur per Karyawan';

    protected static ?string $slug = 'rekap-lembur';

    public string $month = '';

    public ?string $department = null;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can('overtimes.view');
    }

    public function mount(): void
    {
        $this->month = now()->format('Y-m');
    }

    /** @return array<string, string> */
    public function monthOptions(): array
    {
        $out = [];
        for ($i = 0; $i < 24; $i++) {
            $d = now()->startOfMonth()->subMonths($i);
            $out[$d->format('Y-m')] = $d->translatedFormat('F Y');
        }

        return $out;
    }

    /** @return array<int|string, string> */
    public function departmentOptions(): array
    {
        return Department::query()->orderBy('name')->pluck('name', 'id')->all();
    }

    /** @return Collection<int, array<string, mixed>> */
    public function rows(): Collection
    {
        $start = Carbon::parse($this->month.'-01')->startOfMonth();
        $end = $start->copy()->endOfMonth();

        return Overtime::query()->with('employee.department')
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->whereNotNull('end_at')
            ->when($this->department, fn ($q, $d) => $q->whereHas('employee', fn ($e) => $e->where('department_id', $d)))
            ->get()
            ->groupBy('employee_id')
            ->map(function (Collection $items) {
                $e = $items->first()->employee;
                $by = fn (string $status) => $items->filter(fn ($o) => ($o->status?->value ?? $o->status) === $status);
                $approved = (int) $by('approved')->sum('total_minutes');

                return [
                    'employee_id' => $e?->getKey(), 'nip' => $e?->nip, 'name' => $e?->full_name, 'department' => $e?->department?->name,
                    'approved_count' => $by('approved')->count(), 'approved_minutes' => $approved,
                    'approved_hours' => round($approved / 60, 2),
                    'pending_count' => $by('pending')->count(), 'pending_minutes' => (int) $by('pending')->sum('total_minutes'),
                    'other_count' => $by('rejected')->count() + $by('cancelled')->count() + $by('expired')->count(),
                ];
            })
            ->sortBy('name')->values();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')
                ->label('Export')->icon(Heroicon::OutlinedArrowDownTray)->color('gray')
                ->visible(fn (): bool => (bool) auth()->user()?->can('overtimes.export'))
                ->modalHeading('Export Rekap Lembur')->modalSubmitActionLabel('Download')
                ->schema([Select::make('format')->label('Format File')->options(TableExporter::formats())->default('xlsx')->required()->native(false)])
                ->action(function (array $data) {
                    $rows = $this->rows()->map(fn (array $r) => [
                        $r['nip'], $r['name'], $r['department'], $r['approved_count'], $r['approved_minutes'], $r['approved_hours'],
                        $r['pending_count'], $r['pending_minutes'], $r['other_count'],
                    ]);

                    return TableExporter::download($data['format'], 'rekap-lembur-'.$this->month, 'Rekap Lembur '.($this->monthOptions()[$this->month] ?? $this->month),
                        ['NIP', 'Nama', 'Divisi', 'Lembur Disetujui (kali)', 'Total Disetujui (menit)', 'Total Disetujui (jam)', 'Menunggu (kali)', 'Menunggu (menit)', 'Ditolak/Batal/Kedaluwarsa (kali)'], $rows);
                }),
        ];
    }
}
