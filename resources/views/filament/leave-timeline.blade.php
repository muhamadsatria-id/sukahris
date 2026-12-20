@php
    use App\Enums\ApprovalStatus;
    $colors = ['approved' => '#16a34a', 'rejected' => '#dc2626', 'pending' => '#d97706', 'cancelled' => '#6b7280', 'expired' => '#6b7280'];
@endphp
<div style="font-size:.875rem;line-height:1.5">
    <div style="margin-bottom:.75rem">
        <b>{{ $record->employee?->full_name }}</b> &middot; {{ $record->leaveType?->name }}<br>
        {{ $record->start_date?->translatedFormat('d F Y') }} &ndash; {{ $record->end_date?->translatedFormat('d F Y') }}
        ({{ $record->total_days }} hari)
        @if ($record->reason)<br><i>&ldquo;{{ $record->reason }}&rdquo;</i>@endif
    </div>

    <b>Alur persetujuan</b>
    @if ($rules->isEmpty())
        <p style="margin:.25rem 0 .75rem;color:#6b7280">Belum ada aturan approval untuk karyawan ini. Pengajuan diproses langsung oleh admin yang berwenang.</p>
    @else
        <ol style="margin:.25rem 0 .75rem 1.1rem;padding:0">
            @foreach ($rules as $rule)
                @php $ok = in_array((int) $rule->approval_level, $done, true); @endphp
                <li>
                    Level {{ $rule->approval_level }}: {{ $rule->approver?->full_name ?? '-' }}
                    {!! $rule->is_mandatory ? '' : '<span style="color:#6b7280">(opsional)</span>' !!}
                    &mdash;
                    <b style="color:{{ $ok ? $colors['approved'] : $colors['pending'] }}">{{ $ok ? 'Sudah disetujui' : 'Menunggu' }}</b>
                </li>
            @endforeach
        </ol>
    @endif

    <b>Riwayat tindakan</b>
    <ol style="margin:.4rem 0 0;padding-left:1rem;border-left:2px solid #d1d5db;list-style:none">
        <li style="margin:0 0 .75rem .5rem"><b>Diajukan</b> &middot; {{ $record->created_at?->translatedFormat('d M Y H:i') }}</li>
        @forelse ($record->approvalLogs as $log)
            @php $st = $log->status instanceof ApprovalStatus ? $log->status : ApprovalStatus::tryFrom((string) $log->status); @endphp
            <li style="margin:0 0 .75rem .5rem">
                <b style="color:{{ $colors[$st?->value ?? 'pending'] }}">{{ $st?->label() ?? '-' }}</b>
                oleh {{ $log->approver?->full_name ?? '-' }}
                ({{ (int) $log->level === 0 ? 'override admin' : 'Level '.$log->level }})
                &middot; {{ $log->action_at?->translatedFormat('d M Y H:i') }}
                @if ($log->notes)<br><span style="color:#6b7280">Catatan: {{ $log->notes }}</span>@endif
            </li>
        @empty
            <li style="margin:0 0 .75rem .5rem;color:#6b7280">Belum ada tindakan approval.</li>
        @endforelse
    </ol>
</div>
