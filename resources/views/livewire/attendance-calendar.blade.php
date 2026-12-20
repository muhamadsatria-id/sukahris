<div class="hrc">
    <style>
        .hrc{--bg:#fff;--bd:#e5e7eb;--mut:#6b7280;--off:#f9fafb;--tx:#111827;--sel:#eff6ff}
        .dark .hrc{--bg:#18181b;--bd:#3f3f46;--mut:#a1a1aa;--off:#1f1f23;--tx:#f4f4f5;--sel:#1e293b}
        .hrc{color:var(--tx);font-size:.85rem}
        .hrc-bar{display:flex;flex-wrap:wrap;gap:.5rem;align-items:center;justify-content:space-between;margin-bottom:.75rem}
        .hrc-title{font-size:1.1rem;font-weight:600;min-width:150px;text-align:center}
        .hrc-btn,.hrc select{border:1px solid var(--bd);background:var(--bg);color:var(--tx);border-radius:.5rem;padding:.35rem .7rem;cursor:pointer}
        .hrc-grid{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));border:1px solid var(--bd);border-radius:.5rem;overflow:hidden}
        .hrc-dow{background:var(--off);color:var(--mut);font-weight:600;text-align:center;padding:.4rem 0;border-bottom:1px solid var(--bd)}
        .hrc-cell{min-height:84px;padding:.3rem;border-right:1px solid var(--bd);border-bottom:1px solid var(--bd);background:var(--bg);cursor:pointer;overflow:hidden}
        .hrc-cell:nth-child(7n){border-right:0}
        .hrc-cell.out{opacity:.45}
        .hrc-cell.sel{outline:2px solid #3b82f6;outline-offset:-2px;background:var(--sel)}
        .hrc-num{font-weight:600;font-size:.8rem;display:inline-flex;width:1.5rem;height:1.5rem;align-items:center;justify-content:center;border-radius:999px}
        .hrc-cell.today .hrc-num{background:#2563eb;color:#fff}
        .hrc-tag{display:block;color:#fff;border-radius:.25rem;padding:1px 5px;margin-top:2px;font-size:.68rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .hrc-time{font-size:.68rem;color:var(--mut);margin-top:2px}
        .hrc-sum{display:flex;flex-wrap:wrap;gap:.6rem;margin:.75rem 0}
        .hrc-chip{border:1px solid var(--bd);border-radius:.5rem;padding:.35rem .7rem;background:var(--bg)}
        .hrc-detail{margin-top:.75rem;border:1px solid var(--bd);border-radius:.5rem;padding:.75rem;background:var(--bg)}
        @media (max-width:640px){.hrc-cell{min-height:60px}.hrc-tag{font-size:.6rem}}
    </style>
    @php $colors = ['present' => '#16a34a', 'late' => '#d97706', 'leave' => '#2563eb', 'absent' => '#dc2626', 'holiday' => '#6b7280', 'off' => '#9ca3af']; @endphp

    <div class="hrc-bar">
        <select wire:model.live="employeeId" style="min-width:240px">
            <option value="">Pilih karyawan...</option>
            @foreach ($employees as $e)
                <option value="{{ $e->id }}">{{ $e->full_name }}{{ $e->nip ? ' ('.$e->nip.')' : '' }}</option>
            @endforeach
        </select>
        <div style="display:flex;gap:.4rem;align-items:center">
            <button type="button" class="hrc-btn" wire:click="prev">&lsaquo;</button>
            <div class="hrc-title">{{ $title }}</div>
            <button type="button" class="hrc-btn" wire:click="next">&rsaquo;</button>
        </div>
        <button type="button" class="hrc-btn" wire:click="today">Hari Ini</button>
    </div>

    @if (! $employee)
        <p style="color:var(--mut)">Pilih karyawan untuk melihat kalender kehadirannya.</p>
    @else
        <div class="hrc-sum">
            <span class="hrc-chip"><b style="color:#16a34a">{{ $summary['present'] }}</b> Hadir</span>
            <span class="hrc-chip"><b style="color:#d97706">{{ $summary['late'] }}</b> Telat</span>
            <span class="hrc-chip"><b style="color:#2563eb">{{ $summary['leave'] }}</b> Izin/Cuti</span>
            <span class="hrc-chip"><b style="color:#dc2626">{{ $summary['absent'] }}</b> Alpa</span>
            <span class="hrc-chip">Total jam kerja: <b>{{ intdiv($summary['minutes'], 60) }}j {{ $summary['minutes'] % 60 }}m</b></span>
            @if ($summary['mock'])<span class="hrc-chip" style="color:#dc2626">&#9888; {{ $summary['mock'] }} hari terdeteksi Fake GPS</span>@endif
        </div>

        <div class="hrc-grid">
            @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $dow)<div class="hrc-dow">{{ $dow }}</div>@endforeach
            @foreach ($weeks as $week)
                @foreach ($week as $day)
                    <div wire:key="a-{{ $day['date'] }}" wire:click="pick('{{ $day['date'] }}')"
                         class="hrc-cell {{ $day['inMonth'] ? '' : 'out' }} {{ $day['today'] ? 'today' : '' }} {{ $selected === $day['date'] ? 'sel' : '' }}">
                        <span class="hrc-num">{{ $day['day'] }}</span>
                        @if ($day['kind'])
                            <span class="hrc-tag" style="background:{{ $colors[$day['kind']] }}">{{ $day['label'] }}{{ $day['mock'] ? ' ⚠' : '' }}</span>
                        @endif
                        @if ($day['in'])<div class="hrc-time">{{ $day['in'] }} – {{ $day['out'] ?? '?' }}</div>@endif
                    </div>
                @endforeach
            @endforeach
        </div>

        @if ($selectedDay)
            <div class="hrc-detail">
                <b>{{ \Illuminate\Support\Carbon::parse($selectedDay['date'])->translatedFormat('l, d F Y') }}</b>
                &middot; {{ $selectedDay['label'] ?: 'Belum ada data' }}
                @if ($selectedDay['in'])
                    <br>Masuk {{ $selectedDay['in'] }} &middot; Pulang {{ $selectedDay['out'] ?? '-' }}
                    @if ($selectedDay['late']) &middot; Telat {{ $selectedDay['late'] }} mnt @endif
                    &middot; Jam kerja {{ intdiv($selectedDay['work'], 60) }}j {{ $selectedDay['work'] % 60 }}m
                    @if ($selectedDay['method']) &middot; {{ $selectedDay['method'] }} @endif
                @endif
                @if ($selectedDay['mock'])<br><b style="color:#dc2626">&#9888; Terdeteksi Fake GPS</b>@endif
                @if ($selectedDay['note'])<br><span style="color:var(--mut)">{{ $selectedDay['note'] }}</span>@endif
            </div>
        @endif
    @endif

    <div class="hrc-sum" style="color:var(--mut)">
        @foreach (['present' => 'Hadir', 'late' => 'Telat', 'leave' => 'Izin/Cuti', 'absent' => 'Alpa', 'holiday' => 'Libur nasional', 'off' => 'Libur mingguan'] as $k => $l)
            <span><span style="display:inline-block;width:.7rem;height:.7rem;border-radius:999px;background:{{ $colors[$k] }}"></span> {{ $l }}</span>
        @endforeach
    </div>
</div>
