@php
    use App\Enums\ApprovalStatus;
    $colors = ['approved' => '#16a34a', 'rejected' => '#dc2626', 'pending' => '#d97706', 'cancelled' => '#6b7280', 'expired' => '#6b7280'];
@endphp
<div style="font-size:.875rem;line-height:1.5">
    <p style="margin:0 0 .5rem"><b>{{ $title }}</b>@if ($reason)<br><i>&ldquo;{{ $reason }}&rdquo;</i>@endif</p>
    <b>Alur persetujuan</b>
    @if ($rules->isEmpty())
        <p style="margin:.25rem 0 .75rem;color:#6b7280">Belum ada aturan approval; diproses langsung oleh admin yang berwenang.</p>
    @else
        <ol style="margin:.25rem 0 .75rem 1.1rem;padding:0">
            @foreach ($rules as $rule)
                @php $ok = in_array((int) $rule->approval_level, $done, true); @endphp
                <li>Level {{ $rule->approval_level }}: {{ $rule->approver?->full_name ?? '-' }}
                    {!! $rule->is_mandatory ? '' : '<span style="color:#6b7280">(opsional)</span>' !!} &mdash;
                    <b style="color:{{ $ok ? $colors['approved'] : $colors['pending'] }}">{{ $ok ? 'Sudah disetujui' : 'Menunggu' }}</b></li>
            @endforeach
        </ol>
    @endif
    <b>Riwayat tindakan</b>
    <ol style="margin:.4rem 0 0;padding-left:1rem;border-left:2px solid #d1d5db;list-style:none">
        @forelse ($logs as $log)
            @php $st = $log->status instanceof ApprovalStatus ? $log->status : ApprovalStatus::tryFrom((string) $log->status); @endphp
            <li style="margin:0 0 .75rem .5rem">
                <b style="color:{{ $colors[$st?->value ?? 'pending'] }}">{{ $st?->label() ?? '-' }}</b>
                oleh {{ $log->approver?->full_name ?? '-' }} ({{ (int) $log->level === 0 ? 'override admin' : 'Level '.$log->level }})
                &middot; {{ $log->action_at?->translatedFormat('d M Y H:i') }}
                @if ($log->notes)<br><span style="color:#6b7280">Catatan: {{ $log->notes }}</span>@endif
            </li>
        @empty
            <li style="margin:0 0 .75rem .5rem;color:#6b7280">Belum ada tindakan approval.</li>
        @endforelse
    </ol>
</div>
