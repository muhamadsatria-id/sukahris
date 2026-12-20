@php
    $img = fn (?string $p) => $p ? asset('storage/'.$p) : null;
    $src = ['attendance' => 'Absen Lembur (aplikasi mobile)', 'manual' => 'Input admin', 'request' => 'Pengajuan sebelum lembur'][$record->source] ?? $record->source;
@endphp
<div style="font-size:.875rem;line-height:1.5">
    <p style="margin:0 0 .5rem"><b>{{ $record->employee?->full_name }}</b> &middot; {{ $record->date?->translatedFormat('l, d F Y') }}</p>
    <p style="margin:0 0 .5rem;opacity:.85">
        Sumber: {{ $src }} &middot; Durasi:
        {{ $record->isOngoing() ? 'Berlangsung' : intdiv((int) $record->total_minutes, 60).'j '.((int) $record->total_minutes % 60).'m' }}
        &middot; Status: <b>{{ $record->status?->label() }}</b>
        @if ($record->expires_at && $record->status?->value === 'pending')
            &middot; Batas persetujuan: {{ $record->expires_at->translatedFormat('d M Y H:i') }}
        @endif
    </p>
    @if ($record->is_mock_location)<p style="margin:0 0 .75rem;color:#dc2626"><b>&#9888; Terdeteksi Fake GPS</b></p>@endif
    @if ($record->description)<p style="margin:0 0 .75rem">Keterangan: {{ $record->description }}</p>@endif
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:1rem">
        @foreach ([['Mulai', $record->start_at, $record->start_photo, $record->start_latitude, $record->start_longitude],
                   ['Selesai', $record->end_at, $record->end_photo, $record->end_latitude, $record->end_longitude]] as [$label, $time, $photo, $lat, $lng])
            <div style="border:1px solid rgba(127,127,127,.3);border-radius:.5rem;padding:.75rem">
                <b>{{ $label }}</b>: {{ $time?->format('d M H:i') ?? '-' }}
                @if ($img($photo))<img src="{{ $img($photo) }}" alt="Foto {{ $label }}" style="margin-top:.5rem;width:100%;max-height:200px;object-fit:cover;border-radius:.5rem">@endif
                @if ($lat && $lng)<p style="margin:.5rem 0 0"><a href="https://www.google.com/maps?q={{ $lat }},{{ $lng }}" target="_blank" style="color:#2563eb;text-decoration:underline">{{ $lat }}, {{ $lng }}</a></p>@endif
            </div>
        @endforeach
    </div>
    @if ($img($record->evidence_photo))
        <p style="margin:.75rem 0 .25rem"><b>Bukti</b></p>
        <img src="{{ $img($record->evidence_photo) }}" alt="Bukti lembur" style="width:100%;max-height:260px;object-fit:cover;border-radius:.5rem">
    @endif
</div>
