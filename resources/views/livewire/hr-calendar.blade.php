<div class="hrc">
    <style>
        .hrc{--bg:#fff;--bd:#e5e7eb;--mut:#6b7280;--off:#f9fafb;--tx:#111827;--sel:#eff6ff}
        .dark .hrc{--bg:#18181b;--bd:#3f3f46;--mut:#a1a1aa;--off:#1f1f23;--tx:#f4f4f5;--sel:#1e293b}
        .hrc{color:var(--tx);font-size:.85rem}
        .hrc-bar{display:flex;flex-wrap:wrap;gap:.5rem;align-items:center;justify-content:space-between;margin-bottom:.75rem}
        .hrc-title{font-size:1.1rem;font-weight:600;min-width:150px;text-align:center}
        .hrc-btn{border:1px solid var(--bd);background:var(--bg);color:var(--tx);border-radius:.5rem;padding:.3rem .7rem;cursor:pointer}
        .hrc-btn:hover{background:var(--off)}
        .hrc-grid{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));border:1px solid var(--bd);border-radius:.5rem;overflow:hidden}
        .hrc-dow{background:var(--off);color:var(--mut);font-weight:600;text-align:center;padding:.4rem 0;border-bottom:1px solid var(--bd)}
        .hrc-cell{min-height:92px;padding:.25rem;border-right:1px solid var(--bd);border-bottom:1px solid var(--bd);background:var(--bg);cursor:pointer;overflow:hidden}
        .hrc-cell:nth-child(7n){border-right:0}
        .hrc-cell.out{background:var(--off);opacity:.55}
        .hrc-cell.wk .hrc-num{color:#dc2626}
        .hrc-cell.sel{background:var(--sel);outline:2px solid #3b82f6;outline-offset:-2px}
        .hrc-num{font-weight:600;font-size:.8rem;display:inline-flex;width:1.5rem;height:1.5rem;align-items:center;justify-content:center;border-radius:999px}
        .hrc-cell.today .hrc-num{background:#2563eb;color:#fff}
        .hrc-ev{display:block;color:#fff;border-radius:.25rem;padding:1px 5px;margin-top:2px;font-size:.68rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .hrc-more{color:var(--mut);font-size:.68rem;margin-top:2px}
        .hrc-legend{display:flex;flex-wrap:wrap;gap:.9rem;margin:.75rem 0;color:var(--mut)}
        .hrc-legend label{display:inline-flex;align-items:center;gap:.35rem;cursor:pointer}
        .hrc-dot{width:.7rem;height:.7rem;border-radius:999px;display:inline-block}
        .hrc-detail{margin-top:.75rem;border:1px solid var(--bd);border-radius:.5rem;padding:.75rem;background:var(--bg)}
        .hrc-detail li{display:flex;gap:.5rem;align-items:flex-start;margin:.3rem 0}
        @media (max-width:640px){.hrc-cell{min-height:64px}.hrc-ev{font-size:.6rem}}
    </style>

    <div class="hrc-bar">
        <div style="display:flex;gap:.4rem;align-items:center">
            <button type="button" class="hrc-btn" wire:click="prev">&lsaquo;</button>
            <div class="hrc-title">{{ $title }}</div>
            <button type="button" class="hrc-btn" wire:click="next">&rsaquo;</button>
        </div>
        <button type="button" class="hrc-btn" wire:click="today">Hari Ini</button>
    </div>

    <div class="hrc-grid">
        @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $dow)
            <div class="hrc-dow">{{ $dow }}</div>
        @endforeach

        @foreach ($weeks as $week)
            @foreach ($week as $day)
                <div wire:key="d-{{ $day['date'] }}" wire:click="pick('{{ $day['date'] }}')"
                     class="hrc-cell {{ $day['inMonth'] ? '' : 'out' }} {{ $day['weekend'] ? 'wk' : '' }} {{ $day['today'] ? 'today' : '' }} {{ $selected === $day['date'] ? 'sel' : '' }}">
                    <span class="hrc-num">{{ $day['day'] }}</span>
                    @foreach (array_slice($day['events'], 0, 3) as $ev)
                        <span class="hrc-ev" style="background:{{ $ev['color'] }}" title="{{ $ev['label'] }}">{{ $ev['label'] }}</span>
                    @endforeach
                    @if (count($day['events']) > 3)
                        <div class="hrc-more">+{{ count($day['events']) - 3 }} lainnya</div>
                    @endif
                </div>
            @endforeach
        @endforeach
    </div>

    <div class="hrc-legend">
        <label><input type="checkbox" wire:model.live="showHolidays"><span class="hrc-dot" style="background:#dc2626"></span> Libur Nasional / Cuti Bersama</label>
        @if ($mode === 'all')
            <label><input type="checkbox" wire:model.live="showLeaves"><span class="hrc-dot" style="background:#16a34a"></span> Izin &amp; Cuti Karyawan</label>
            <label><input type="checkbox" wire:model.live="showContracts"><span class="hrc-dot" style="background:#7c3aed"></span> Kontrak Berakhir</label>
            <label><input type="checkbox" wire:model.live="showBirthdays"><span class="hrc-dot" style="background:#db2777"></span> Ulang Tahun</label>
        @endif
    </div>

    @if ($selected)
        <div class="hrc-detail">
            <b>{{ $selectedLabel }}</b>
            @if (count($selectedEvents))
                <ul style="list-style:none;margin:.4rem 0 0;padding:0">
                    @foreach ($selectedEvents as $ev)
                        <li><span class="hrc-dot" style="background:{{ $ev['color'] }};margin-top:.35rem"></span>
                            <span>{{ $ev['label'] }} <span style="color:var(--mut)">&middot; {{ $ev['sub'] }}</span></span></li>
                    @endforeach
                </ul>
            @else
                <p style="margin:.4rem 0 0;color:var(--mut)">Tidak ada agenda pada tanggal ini.</p>
            @endif
        </div>
    @endif
</div>
