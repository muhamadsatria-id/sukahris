@php
    $statePath = $getStatePath();
    $prefix = \Illuminate\Support\Str::beforeLast($statePath, '.');
    $path = fn (?string $field): ?string => $field ? ($prefix === $statePath ? $field : $prefix.'.'.$field) : null;
    $ent = fn (?string $p): string => $p ? "\$wire.\$entangle('{$p}')" : 'null';
    $addr = $path($getAddressField());
@endphp

<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div
        wire:ignore
        x-data="{
            lat: {!! $ent($path($getLatitudeField())) !!},
            lng: {!! $ent($path($getLongitudeField())) !!},
            radius: {!! $ent($path($getRadiusField())) !!},
            address: {!! $ent($addr) !!},
            hasAddress: {{ $addr ? 'true' : 'false' }},
            map: null, marker: null, circle: null, query: '', results: [], busy: false, msg: '',
            loadLeaflet() {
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
                const L = await this.loadLeaflet();
                const has = this.lat && this.lng;
                this.map = L.map(this.$refs.map).setView([parseFloat(this.lat) || -6.2088, parseFloat(this.lng) || 106.8456], has ? 16 : 11);
                L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(this.map);
                this.map.on('click', (e) => this.setPoint(e.latlng.lat, e.latlng.lng, true));
                this.draw();
                this.$watch('lat', () => this.draw());
                this.$watch('lng', () => this.draw());
                this.$watch('radius', () => this.draw());
                setTimeout(() => this.map.invalidateSize(), 400);
            },
            draw() {
                const L = window.L;
                const la = parseFloat(this.lat), ln = parseFloat(this.lng);
                if (!this.map || isNaN(la) || isNaN(ln)) return;
                const p = [la, ln];
                if (!this.marker) {
                    this.marker = L.marker(p, { draggable: true }).addTo(this.map);
                    this.marker.on('dragend', () => { const q = this.marker.getLatLng(); this.setPoint(q.lat, q.lng, true); });
                } else {
                    this.marker.setLatLng(p);
                }
                const r = parseFloat(this.radius) || 100;
                if (!this.circle) {
                    this.circle = L.circle(p, { radius: r, color: '#2563eb', fillOpacity: 0.15 }).addTo(this.map);
                } else {
                    this.circle.setLatLng(p);
                    this.circle.setRadius(r);
                }
            },
            setPoint(la, ln, reverse) {
                this.lat = +la.toFixed(7);
                this.lng = +ln.toFixed(7);
                this.draw();
                if (reverse) this.reverse(la, ln);
            },
            async reverse(la, ln) {
                if (!this.hasAddress) return;
                try {
                    const r = await fetch('https://nominatim.openstreetmap.org/reverse?format=jsonv2&accept-language=id&lat=' + la + '&lon=' + ln);
                    const j = await r.json();
                    if (j.display_name) this.address = j.display_name;
                } catch (e) {}
            },
            async search() {
                if (!this.query.trim()) return;
                this.busy = true; this.msg = ''; this.results = [];
                try {
                    const r = await fetch('https://nominatim.openstreetmap.org/search?format=jsonv2&limit=6&accept-language=id&q=' + encodeURIComponent(this.query));
                    this.results = await r.json();
                    if (!this.results.length) this.msg = 'Alamat tidak ditemukan. Coba kata kunci lain.';
                } catch (e) { this.msg = 'Gagal mencari alamat. Periksa koneksi internet.'; }
                this.busy = false;
            },
            pick(item) {
                const la = parseFloat(item.lat), ln = parseFloat(item.lon);
                this.setPoint(la, ln, false);
                if (this.hasAddress) this.address = item.display_name;
                this.map.setView([la, ln], 17);
                this.results = [];
            },
            locate() {
                if (!navigator.geolocation) { this.msg = 'Browser tidak mendukung lokasi.'; return; }
                navigator.geolocation.getCurrentPosition(
                    (pos) => { this.setPoint(pos.coords.latitude, pos.coords.longitude, true); this.map.setView([pos.coords.latitude, pos.coords.longitude], 17); },
                    () => { this.msg = 'Tidak bisa mengakses lokasi Anda.'; }
                );
            }
        }"
        style="width:100%"
    >
        <div style="display:flex;gap:.5rem;margin-bottom:.5rem;align-items:center">
            <div style="flex:1">
                <x-filament::input.wrapper>
                    <x-filament::input type="text" x-model="query" x-on:keydown.enter.prevent="search()" placeholder="Ketik alamat / nama tempat, lalu tekan Enter..." />
                </x-filament::input.wrapper>
            </div>
            <x-filament::button type="button" color="primary" x-on:click="search()" x-bind:disabled="busy">Cari</x-filament::button>
            <x-filament::button type="button" color="gray" x-on:click="locate()">Lokasi Saya</x-filament::button>
        </div>

        <p x-show="msg" x-text="msg" style="color:#dc2626;font-size:.8rem;margin:0 0 .5rem"></p>

        <ul x-show="results.length" style="border:1px solid rgba(127,127,127,.3);border-radius:.5rem;margin:0 0 .5rem;max-height:180px;overflow:auto;list-style:none;padding:0">
            <template x-for="item in results" :key="item.place_id">
                <li x-on:click="pick(item)" x-text="item.display_name"
                    style="padding:.5rem .75rem;cursor:pointer;font-size:.85rem;border-bottom:1px solid rgba(127,127,127,.15)"></li>
            </template>
        </ul>

        <div x-ref="map" style="height:360px;width:100%;border-radius:.5rem;border:1px solid rgba(127,127,127,.3);isolation:isolate;z-index:0"></div>
        <p style="font-size:.75rem;margin:.35rem 0 0;opacity:.7">Klik peta atau geser pin untuk menentukan titik. Lingkaran biru menunjukkan radius absen.</p>
    </div>
</x-dynamic-component>
