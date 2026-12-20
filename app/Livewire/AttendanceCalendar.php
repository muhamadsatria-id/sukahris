<?php

namespace App\Livewire;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\Leave;
use App\Support\WorkCalendar;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Livewire\Component;

/** Kalender kehadiran per karyawan: hadir, telat, izin/cuti, alpa, libur. */
class AttendanceCalendar extends Component
{
    public ?int $employeeId = null;

    public int $year;

    public int $month;

    public ?string $selected = null;

    public function mount(): void
    {
        $this->year = now()->year;
        $this->month = now()->month;

        $q = (string) request()->query('bulan', '');
        if (preg_match('/^(\d{4})-(\d{2})$/', $q, $m) && (int) $m[2] >= 1 && (int) $m[2] <= 12) {
            $this->year = (int) $m[1];
            $this->month = (int) $m[2];
        }

        $this->employeeId = request()->query('karyawan') ? (int) request()->query('karyawan') : null;
    }

    public function prev(): void
    {
        $d = Carbon::create($this->year, $this->month, 1)->subMonth();
        [$this->year, $this->month, $this->selected] = [$d->year, $d->month, null];
    }

    public function next(): void
    {
        $d = Carbon::create($this->year, $this->month, 1)->addMonth();
        [$this->year, $this->month, $this->selected] = [$d->year, $d->month, null];
    }

    public function today(): void
    {
        [$this->year, $this->month, $this->selected] = [now()->year, now()->month, now()->toDateString()];
    }

    public function pick(string $date): void
    {
        $this->selected = $this->selected === $date ? null : $date;
    }

    public function updatedEmployeeId(): void
    {
        $this->selected = null;
    }

    public function render(): View
    {
        $employees = Employee::query()->where('is_active', true)->orderBy('full_name')->get(['id', 'full_name', 'nip']);
        $first = Carbon::create($this->year, $this->month, 1)->startOfDay();
        $gridStart = $first->copy()->startOfWeek(Carbon::MONDAY);
        $gridEnd = $first->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);
        $employee = $this->employeeId ? Employee::query()->find($this->employeeId) : null;

        $days = [];
        $summary = ['present' => 0, 'late' => 0, 'leave' => 0, 'absent' => 0, 'minutes' => 0, 'mock' => 0];

        if ($employee) {
            $atts = Attendance::query()->where('employee_id', $employee->getKey())
                ->whereBetween('date', [$gridStart->toDateString(), $gridEnd->toDateString()])->get()
                ->keyBy(fn (Attendance $a) => $a->date->toDateString());
            $holidays = Holiday::query()->whereBetween('date', [$gridStart->toDateString(), $gridEnd->toDateString()])->get()
                ->keyBy(fn (Holiday $h) => $h->date->toDateString());
            $leaves = Leave::query()->with('leaveType')->where('employee_id', $employee->getKey())->where('status', 'approved')
                ->whereDate('start_date', '<=', $gridEnd->toDateString())->whereDate('end_date', '>=', $gridStart->toDateString())->get();
            $weekdays = WorkCalendar::workingWeekdays($employee);

            for ($d = $gridStart->copy(); $d->lte($gridEnd); $d->addDay()) {
                $key = $d->toDateString();
                $att = $atts->get($key);
                $hol = $holidays->get($key);
                $leave = $leaves->first(fn (Leave $l) => $l->start_date->lte($d) && $l->end_date->gte($d));
                $inMonth = $d->month === $this->month;
                $status = $att ? ($att->status?->value ?? (string) $att->status) : null;

                $kind = $status ?? ($leave ? 'leave' : ($hol ? 'holiday' : (! in_array($d->dayOfWeekIso, $weekdays, true) ? 'off' : null)));
                $label = match ($kind) {
                    'present' => 'Hadir', 'late' => 'Telat', 'leave' => 'Izin/Cuti', 'absent' => 'Alpa', 'holiday' => 'Libur', 'off' => 'Libur mingguan', default => '',
                };

                if ($inMonth && $att) {
                    $summary['minutes'] += (int) $att->work_minutes;
                    $summary['mock'] += $att->is_mock_location ? 1 : 0;
                }
                if ($inMonth && in_array($kind, ['present', 'late', 'leave', 'absent'], true)) {
                    $summary[$kind]++;
                }

                $days[] = [
                    'date' => $key, 'day' => $d->day, 'inMonth' => $inMonth, 'today' => $d->isToday(),
                    'kind' => $kind, 'label' => $label,
                    'in' => $att?->check_in_at?->format('H:i'), 'out' => $att?->check_out_at?->format('H:i'),
                    'late' => (int) ($att->late_minutes ?? 0), 'work' => (int) ($att->work_minutes ?? 0),
                    'method' => $att?->check_in_method?->label(), 'mock' => (bool) ($att->is_mock_location ?? false),
                    'note' => $hol?->name ?? ($leave ? ($leave->leaveType?->name ?? 'Izin/Cuti') : $att?->notes),
                ];
            }
        }

        $selectedDay = $this->selected ? collect($days)->firstWhere('date', $this->selected) : null;

        return view('livewire.attendance-calendar', [
            'employees' => $employees,
            'employee' => $employee,
            'weeks' => array_chunk($days, 7),
            'title' => $first->translatedFormat('F Y'),
            'summary' => $summary,
            'selectedDay' => $selectedDay,
        ]);
    }
}
