<div style="font-size:.85rem;line-height:1.5">
    <p style="margin:0 0 .5rem"><b>{{ $record->description }}</b></p>
    <p style="margin:0 0 .5rem;color:#6b7280">
        {{ $record->created_at?->translatedFormat('d F Y H:i:s') }} &middot;
        {{ $record->employee?->full_name ?? 'Sistem' }} &middot; IP {{ $record->ip_address ?? '-' }}
    </p>
    @if ($record->user_agent)<p style="margin:0 0 .5rem;color:#6b7280;word-break:break-all">{{ $record->user_agent }}</p>@endif
    @if ($record->properties)
        <pre style="background:rgba(127,127,127,.12);padding:.75rem;border-radius:.5rem;overflow:auto;white-space:pre-wrap">{{ json_encode($record->properties, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
    @else
        <p style="color:#6b7280">Tidak ada detail perubahan.</p>
    @endif
</div>
