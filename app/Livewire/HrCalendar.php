<?php

namespace App\Livewire;

use App\Models\Employee;
use App\Models\Holiday;
use App\Models\Leave;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Livewire\Component;

/** Kalender bulanan: hari libur, izin/cuti karyawan, kontrak berakhir, ulang tahun. */
class HrCalendar extends Component
{
    public string $mode = 'all'; // all | holidays

    public int $year;

    public int $month;

    public ?string $selected = null;

    public bool $showHolidays = true;

    public bool $showLeaves = true;

    public bool $showContracts = true;

    public bool $showBirthdays = true;

    public function mount(string $mode = 'all'): void
    {
        $this->mode = $mode;
        $this->year = now()->year;
        $this->month = now()->month;

        $q = (string) request()->query('bulan', '');
        if (preg_match('/^(\d{4})-(\d{2})$/', $q, $m) && (int) $m[2] >= 1 && (int) $m[2] <= 12) {
            $this->year = (int) $m[1];
            $this->month = (int) $m[2];
        }
    }

    public function prev(): void
    {
        $d = Carbon::create($this->year, $this->month, 1)->subMonth();
        $this->year = $d->year;
        $this->month = $d->month;
        $this->selected = null;
    }

    public function next(): void
    {
        $d = Carbon::create($this->year, $this->month, 1)->addMonth();
        $this->year = $d->year;
        $this->month = $d->month;
        $this->selected = null;
    }

    public function today(): void
    {
        $this->year = now()->year;
        $this->month = now()->month;
        $this->selected = now()->toDateString();
    }

    public function pick(string $date): void
    {
        $this->selected = $this->selected === $date ? null : $date;
    }

    public function render(): View
    {
        $first = Carbon::create($this->year, $this->month, 1)->startOfDay();
        $gridStart = $first->copy()->startOfWeek(Carbon::MONDAY);
        $gridEnd = $first->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);
        $all = $this->mode === 'all';

        $events = [];
        $add = function (string $date, array $e) use (&$events): void {
            $events[$date][] = $e;
        };

        if ($this->showHolidays) {
            Holiday::query()->whereBetween('date', [$gridStart->toDateString(), $gridEnd->toDateString()])->get()
                ->each(fn (Holiday $h) => $add($h->date->toDateString(), [
                    'type' => 'holiday', 'label' => $h->name,
                    'sub' => $h->is_national_holiday ? 'Libur Nasional' : 'Cuti Bersama',
                    'color' => $h->is_national_holiday ? '#dc2626' : '#ea580c',
                ]));
        }

        if ($all && $this->showLeaves) {
            Leave::query()->with(['employee', 'leaveType'])
                ->whereIn('status', ['approved', 'pending'])
                ->whereDate('start_date', '<=', $gridEnd->toDateString())
                ->whereDate('end_date', '>=', $gridStart->toDateString())
                ->get()
                ->each(function (Leave $l) use ($add, $gridStart, $gridEnd) {
                    $d = $l->start_date->copy()->max($gridStart)->startOfDay();
                    $end = $l->end_date->copy()->min($gridEnd)->startOfDay();
                    $pending = ($l->status?->value ?? $l->status) === 'pending';

                    while ($d->lte($end)) {
                        $add($d->toDateString(), [
                            'type' => 'leave',
                            'label' => ($l->employee?->full_name ?? '-').' ('.($l->leaveType?->name ?? 'Izin').')',
                            'sub' => $pending ? 'Menunggu persetujuan' : 'Disetujui',
                            'color' => $pending ? '#d97706' : '#16a34a',
                        ]);
                        $d->addDay();
                    }
                });
        }

        if ($all && $this->showContracts) {
            Employee::query()->where('is_active', true)
                ->whereBetween('contract_end_date', [$gridStart->toDateString(), $gridEnd->toDateString()])->get()
                ->each(fn (Employee $e) => $add($e->contract_end_date->toDateString(), [
                    'type' => 'contract', 'label' => 'Kontrak berakhir: '.$e->full_name, 'sub' => 'Kontrak', 'color' => '#7c3aed',
                ]));
        }

        if ($all && $this->showBirthdays) {
            $byDay = Employee::query()->where('is_active', true)->whereNotNull('birth_date')->get()
                ->groupBy(fn (Employee $e) => $e->birth_date->format('m-d'));

            for ($d = $gridStart->copy(); $d->lte($gridEnd); $d->addDay()) {
                foreach ($byDay->get($d->format('m-d'), []) as $e) {
                    $add($d->toDateString(), ['type' => 'birthday', 'label' => 'Ulang tahun: '.$e->full_name, 'sub' => 'Ulang tahun', 'color' => '#db2777']);
                }
            }
        }

        $days = [];
        for ($d = $gridStart->copy(); $d->lte($gridEnd); $d->addDay()) {
            $key = $d->toDateString();
            $days[] = [
                'date' => $key,
                'day' => $d->day,
                'inMonth' => $d->month === $this->month,
                'today' => $d->isToday(),
                'weekend' => $d->isWeekend(),
                'events' => $events[$key] ?? [],
            ];
        }

        return view('livewire.hr-calendar', [
            'weeks' => array_chunk($days, 7),
            'title' => $first->translatedFormat('F Y'),
            'selectedEvents' => $this->selected ? ($events[$this->selected] ?? []) : [],
            'selectedLabel' => $this->selected ? Carbon::parse($this->selected)->translatedFormat('l, d F Y') : null,
        ]);
    }
}
