@php
    $img = fn (?string $p) => $p ? asset('storage/'.$p) : null;
@endphp
<div style="font-size:.875rem;line-height:1.5">
    <p style="margin:0 0 .5rem"><b>{{ $record->employee?->full_name }}</b> &middot; {{ $record->date?->translatedFormat('l, d F Y') }}</p>
    @if ($record->is_mock_location)
        <p style="margin:0 0 .75rem;color:#dc2626"><b>&#9888; Terdeteksi Fake GPS</b> pada absensi ini.</p>
    @endif
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:1rem">
        @foreach ([['Masuk', $record->check_in_at, $record->check_in_photo, $record->check_in_latitude, $record->check_in_longitude, $record->check_in_method],
                   ['Pulang', $record->check_out_at, $record->check_out_photo, $record->check_out_latitude, $record->check_out_longitude, $record->check_out_method]] as [$label, $time, $photo, $lat, $lng, $method])
            <div style="border:1px solid rgba(127,127,127,.3);border-radius:.5rem;padding:.75rem">
                <b>{{ $label }}</b>: {{ $time?->format('H:i') ?? '-' }}
                @if ($method) <span style="opacity:.7">({{ $method->label() }})</span> @endif
                @if ($img($photo))
                    <img src="{{ $img($photo) }}" alt="Foto {{ $label }}" style="margin-top:.5rem;width:100%;max-height:220px;object-fit:cover;border-radius:.5rem">
                @else
                    <p style="margin:.5rem 0 0;opacity:.6">Tidak ada foto.</p>
                @endif
                @if ($lat && $lng)
                    <p style="margin:.5rem 0 0"><a href="https://www.google.com/maps?q={{ $lat }},{{ $lng }}" target="_blank" style="color:#2563eb;text-decoration:underline">{{ $lat }}, {{ $lng }}</a></p>
                @endif
            </div>
        @endforeach
    </div>
    <p style="margin:.75rem 0 0;opacity:.8">
        Status: <b>{{ $record->status?->label() }}</b> &middot; Telat: {{ (int) $record->late_minutes }} mnt &middot;
        Jam kerja: {{ intdiv((int) $record->work_minutes, 60) }}j {{ (int) $record->work_minutes % 60 }}m
        @if ($record->workLocation) &middot; Lokasi: {{ $record->workLocation->name }} @endif
    </p>
    @if ($record->notes)<p style="margin:.25rem 0 0;opacity:.8">Catatan: {{ $record->notes }}</p>@endif
</div>
