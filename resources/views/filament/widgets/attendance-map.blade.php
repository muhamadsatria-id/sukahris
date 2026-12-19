<x-filament-widgets::widget>
    <x-filament::section heading="Peta Sebaran Absensi Hari Ini" description="Hijau = WFO, biru = Sales / WFH / lapangan, oranye = terlambat">
        @if (count($points))
            <div
                wire:ignore
                x-data="{
                    points: @js($points),
                    load() {
                        if (window.L) return Promise.resolve(window.L);
                        if (window.__hrisLeaflet) return window.__hrisLeaflet;
                        window.__hrisLeaflet = new Promise((resolve, reject) => {
                            const css = document.createElement('link');
                            css.rel = 'stylesheet';
                            css.href = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
                            document.head.appendChild(css);
                            const s = document.createElement('script');
                            s.src = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
                            s.onload = () => resolve(window.L);
                            s.onerror = reject;
                            document.head.appendChild(s);
                        });
                        return window.__hrisLeaflet;
                    },
                    async init() {
                        const L = await this.load();
                        const map = L.map(this.$refs.map);
                        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(map);
                        const bounds = [];
                        this.points.forEach((p) => {
                            const color = p.late ? '#d97706' : (p.field ? '#2563eb' : '#16a34a');
                            L.circleMarker([p.lat, p.lng], { radius: 8, color: '#fff', weight: 2, fillColor: color, fillOpacity: 0.95 })
                                .addTo(map).bindPopup('<b>' + p.name + '</b><br>Masuk: ' + (p.time || '-'));
                            bounds.push([p.lat, p.lng]);
                        });
                        map.fitBounds(bounds, { padding: [30, 30], maxZoom: 16 });
                        setTimeout(() => map.invalidateSize(), 400);
                    }
                }"
            >
                <div x-ref="map" style="height:380px;width:100%;border-radius:.5rem;isolation:isolate;z-index:0"></div>
            </div>
        @else
            <p style="opacity:.7;font-size:.9rem;margin:0">Belum ada data absensi dengan koordinat hari ini.</p>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
