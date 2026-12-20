<x-filament-panels::page>
    <x-filament::section>
        <style>
            .rl{font-size:.85rem}
            .rl-bar{display:flex;flex-wrap:wrap;gap:.75rem;margin-bottom:1rem}
            .rl select{border:1px solid rgba(127,127,127,.35);background:transparent;color:inherit;border-radius:.5rem;padding:.4rem .7rem}
            .rl table{width:100%;border-collapse:collapse}
            .rl th{text-align:left;padding:.5rem;border-bottom:2px solid rgba(127,127,127,.35);white-space:nowrap}
            .rl td{padding:.5rem;border-bottom:1px solid rgba(127,127,127,.2)}
            .rl .n{text-align:right;font-variant-numeric:tabular-nums}
            .rl tfoot td{font-weight:700;border-top:2px solid rgba(127,127,127,.35)}
            .rl a{color:#2563eb;text-decoration:underline}
            .rl-wrap{overflow-x:auto}
        </style>
        @php $rows = $this->rows(); @endphp
        <div class="rl">
            <div class="rl-bar">
                <select wire:model.live="month">
                    @foreach ($this->monthOptions() as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach
                </select>
                <select wire:model.live="department">
                    <option value="">Semua divisi</option>
                    @foreach ($this->departmentOptions() as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach
                </select>
            </div>
            <p style="margin:0 0 .75rem;opacity:.75">Hanya lembur yang <b>disetujui</b> dihitung sebagai jam lembur. Lembur yang masih menunggu ditampilkan terpisah.</p>
            <div class="rl-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Karyawan</th><th>Divisi</th>
                            <th class="n">Disetujui (kali)</th><th class="n">Total Disetujui</th><th class="n">Jam (desimal)</th>
                            <th class="n">Menunggu</th><th class="n">Ditolak / Batal / Kedaluwarsa</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $r)
                            <tr>
                                <td>
                                    <a href="{{ \App\Filament\Resources\Overtimes\OvertimeResource::getUrl('index', ['filters' => ['employee_id' => ['value' => $r['employee_id']]]]) }}">{{ $r['name'] }}</a>
                                    @if ($r['nip'])<span style="opacity:.6"> {{ $r['nip'] }}</span>@endif
                                </td>
                                <td>{{ $r['department'] ?? '-' }}</td>
                                <td class="n">{{ $r['approved_count'] }}</td>
                                <td class="n">{{ \App\Support\OvertimeService::format($r['approved_minutes']) }}</td>
                                <td class="n">{{ number_format($r['approved_hours'], 2, ',', '.') }}</td>
                                <td class="n">{{ $r['pending_count'] ? $r['pending_count'].' ('.\App\Support\OvertimeService::format($r['pending_minutes']).')' : '-' }}</td>
                                <td class="n">{{ $r['other_count'] ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" style="padding:1.5rem;text-align:center;opacity:.65">Belum ada data lembur pada periode ini.</td></tr>
                        @endforelse
                    </tbody>
                    @if ($rows->isNotEmpty())
                        <tfoot>
                            <tr>
                                <td colspan="2">Total</td>
                                <td class="n">{{ $rows->sum('approved_count') }}</td>
                                <td class="n">{{ \App\Support\OvertimeService::format((int) $rows->sum('approved_minutes')) }}</td>
                                <td class="n">{{ number_format($rows->sum('approved_hours'), 2, ',', '.') }}</td>
                                <td class="n">{{ $rows->sum('pending_count') }}</td>
                                <td class="n">{{ $rows->sum('other_count') }}</td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>
    </x-filament::section>
</x-filament-panels::page>
