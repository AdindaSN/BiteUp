@extends('layouts.app')

@section('title', 'Visualisasi Wilayah Prioritas')
@section('breadcrumb', 'Visualisasi Wilayah Prioritas')

@section('content')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

@php
    $listTahun = $daftarTahun ?? collect([2024]);
    $listIndikator = $daftarIndikator ?? collect();
@endphp

<div id="visualisasi-page" class="space-y-5">
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
        <h1 class="text-lg sm:text-xl font-bold text-[#133123]">
            Visualisasi Peta Wilayah Prioritas
        </h1>
        <p class="text-xs sm:text-sm text-slate-500 mt-1">
            Menampilkan sebaran wilayah prioritas berdasarkan tahun dan jenis indikator.
        </p>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
        <div class="flex flex-wrap items-end gap-4">
            <div class="flex flex-col gap-1.5 min-w-[200px]">
                <label for="visualisasi-filter-tahun" class="text-xs font-semibold text-slate-700">
                    Tahun
                </label>
                <select id="visualisasi-filter-tahun"
                        name="tahun"
                        class="rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 focus:border-[#315B46] focus:outline-none">
                    @foreach($listTahun as $th)
                        <option value="{{ $th }}">{{ $th }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex flex-col gap-1.5 min-w-[260px]">
                <label for="visualisasi-filter-indikator" class="text-xs font-semibold text-slate-700">
                    Jenis Indikator
                </label>
                <select id="visualisasi-filter-indikator"
                        name="id_indikator"
                        class="rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 focus:border-[#315B46] focus:outline-none">
                    @foreach($listIndikator as $ind)
                        <option value="{{ $ind->id_indikator }}">
                            {{ $ind->nama_indikator ?? $ind->nama ?? $ind->id_indikator }}
                        </option>
                    @endforeach
                </select>
            </div>

            <span id="visualisasi-status-loading" class="hidden text-xs font-medium text-[#315B46] pb-2">
                Memuat data peta...
            </span>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200/80 p-4 shadow-2xs">
            <div id="visualisasi-map" class="w-full rounded-xl z-10" style="min-height: 460px;"></div>
        </div>

        <aside id="visualisasi-sidebar-panel" class="lg:col-span-4 bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-4">
            <div>
                <h2 class="text-sm font-bold text-[#133123] uppercase tracking-wide">
                    Kategori Prioritas
                </h2>
                <ul id="visualisasi-legend-list" class="mt-3 space-y-2.5 text-sm text-slate-700">
                    <li class="flex items-center gap-2.5">
                        <span class="w-3.5 h-3.5 rounded-xs bg-red-600 inline-block flex-shrink-0"></span>
                        <span>Sangat Prioritas</span>
                    </li>
                    <li class="flex items-center gap-2.5">
                        <span class="w-3.5 h-3.5 rounded-xs bg-orange-500 inline-block flex-shrink-0"></span>
                        <span>Prioritas</span>
                    </li>
                    <li class="flex items-center gap-2.5">
                        <span class="w-3.5 h-3.5 rounded-xs bg-amber-400 inline-block flex-shrink-0"></span>
                        <span>Cukup</span>
                    </li>
                    <li class="flex items-center gap-2.5">
                        <span class="w-3.5 h-3.5 rounded-xs bg-emerald-600 inline-block flex-shrink-0"></span>
                        <span>Tidak Prioritas</span>
                    </li>
                </ul>
            </div>

            <hr class="border-slate-200/80">

            <div id="visualisasi-detail-wilayah" class="space-y-2 text-sm">
                <h3 class="font-bold text-[#133123]">Rincian Wilayah</h3>
                <p id="visualisasi-detail-placeholder" class="text-slate-500 text-xs leading-relaxed">
                    Pilih wilayah pada peta untuk melihat detail kategori dan skor indikator.
                </p>
                <div id="visualisasi-detail-content" class="hidden space-y-1.5 text-slate-700">
                    <p><span class="font-semibold">Wilayah:</span> <span id="visualisasi-detail-nama">-</span></p>
                    <p><span class="font-semibold">Kategori:</span> <span id="visualisasi-detail-kategori">-</span></p>
                    <p><span class="font-semibold">Skor Indikator:</span> <span id="visualisasi-detail-skor">-</span></p>
                </div>
            </div>
        </aside>
    </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    window.VisualisasiPeta = window.VisualisasiPeta || {
        map: null,
        layerGroup: null,
        dataUrl: @json(route('visualisasi.data')),
        colorMap: {
            'Sangat Prioritas': '#dc2626',
            'Prioritas': '#f97316',
            'Cukup': '#eab308',
            'Tidak Prioritas': '#16a34a',
        },

        init() {
            const mapEl = document.getElementById('visualisasi-map');
            if (!mapEl || typeof L === 'undefined') return;

            this.map = L.map('visualisasi-map').setView([-2.5489, 118.0149], 5);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(this.map);

            this.layerGroup = L.layerGroup().addTo(this.map);

            const tahunSelect = document.getElementById('visualisasi-filter-tahun');
            const indikatorSelect = document.getElementById('visualisasi-filter-indikator');

            if (tahunSelect) {
                tahunSelect.addEventListener('change', () => this.loadData());
            }
            if (indikatorSelect) {
                indikatorSelect.addEventListener('change', () => this.loadData());
            }

            this.loadData();
        },

        getColor(kategori) {
            return this.colorMap[kategori] || '#64748b';
        },

        setLoading(isLoading) {
            const el = document.getElementById('visualisasi-status-loading');
            if (!el) return;
            el.classList.toggle('hidden', !isLoading);
        },

        async loadData() {
            const tahun = document.getElementById('visualisasi-filter-tahun')?.value || '';
            const idIndikator = document.getElementById('visualisasi-filter-indikator')?.value || '';

            this.setLoading(true);
            try {
                const params = new URLSearchParams({ tahun, id_indikator: idIndikator });
                const response = await fetch(`${this.dataUrl}?${params.toString()}`, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });

                if (!response.ok) return;

                const payload = await response.json();
                this.renderWilayah(Array.isArray(payload.wilayah) ? payload.wilayah : []);
            } finally {
                this.setLoading(false);
            }
        },

        renderWilayah(items) {
            if (!this.layerGroup) return;
            this.layerGroup.clearLayers();

            const bounds = [];

            items.forEach((item) => {
                const warna = this.getColor(item.kategori);
                let layer = null;

                if (item.geojson) {
                    const geoData = typeof item.geojson === 'string' ? JSON.parse(item.geojson) : item.geojson;
                    layer = L.geoJSON(geoData, {
                        style: {
                            color: '#1e293b',
                            weight: 1.2,
                            fillColor: warna,
                            fillOpacity: 0.78,
                        }
                    });
                    if (layer.getBounds && layer.getBounds().isValid()) {
                        bounds.push(layer.getBounds());
                    }
                } else if (typeof item.lat === 'number' && typeof item.lng === 'number') {
                    layer = L.circleMarker([item.lat, item.lng], {
                        radius: 8,
                        color: '#1e293b',
                        weight: 1.2,
                        fillColor: warna,
                        fillOpacity: 0.85,
                    });
                    bounds.push(L.latLngBounds([[item.lat, item.lng]]));
                }

                if (layer) {
                    layer.bindTooltip(`${item.nama_wilayah} (${item.kategori})`);
                    layer.on('click', () => this.showDetail(item));
                    layer.addTo(this.layerGroup);
                }
            });

            if (bounds.length > 0 && this.map) {
                let merged = bounds[0];
                for (let i = 1; i < bounds.length; i++) {
                    merged = merged.extend(bounds[i]);
                }
                if (merged.isValid()) {
                    this.map.fitBounds(merged.pad(0.1));
                }
            }
        },

        showDetail(item) {
            const placeholder = document.getElementById('visualisasi-detail-placeholder');
            const content = document.getElementById('visualisasi-detail-content');
            const namaEl = document.getElementById('visualisasi-detail-nama');
            const kategoriEl = document.getElementById('visualisasi-detail-kategori');
            const skorEl = document.getElementById('visualisasi-detail-skor');

            if (placeholder) placeholder.classList.add('hidden');
            if (content) content.classList.remove('hidden');
            if (namaEl) namaEl.textContent = item.nama_wilayah || '-';
            if (kategoriEl) kategoriEl.textContent = item.kategori || '-';
            if (skorEl) skorEl.textContent = item.skor ?? '-';
        }
    };

    document.addEventListener('DOMContentLoaded', function () {
        window.VisualisasiPeta.init();
    });
</script>
@endsection