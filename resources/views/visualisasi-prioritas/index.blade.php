@extends('layouts.app')

@section('title', 'Visualisasi Wilayah Prioritas')
@section('breadcrumb', 'Visualisasi Wilayah Prioritas')

@section('content')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

@php
    $listTahun = $daftarTahun ?? collect([2025, 2024]);
    $listIndikator = $daftarIndikator ?? collect();
@endphp

<div id="visualisasi-page" class="w-full max-w-full space-y-5">
    {{-- Header & Filter --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-4">
        <div>
            <h1 class="text-lg sm:text-xl font-bold text-[#133123]">
                Visualisasi Peta Wilayah Prioritas
            </h1>
            <p class="text-sm text-slate-500 mt-1">
                Menampilkan sebaran wilayah prioritas berdasarkan indikator ketahanan pangan dan gizi.
            </p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
                <label for="filter-tahun" class="block text-xs font-semibold text-slate-600 mb-1.5">
                    Tahun
                </label>
                <select id="filter-tahun" name="tahun"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-emerald-600 focus:outline-none">
                    @foreach($listTahun as $tahun)
                        <option value="{{ $tahun }}">{{ $tahun }}</option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-1 lg:col-span-2">
                <label for="filter-indikator" class="block text-xs font-semibold text-slate-600 mb-1.5">
                    Jenis Indikator
                </label>
                <select id="filter-indikator" name="id_indikator"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-emerald-600 focus:outline-none">
                    @foreach($listIndikator as $indikator)
                        <option value="{{ $indikator->id_indikator }}">
                            {{ $indikator->nama_indikator ?? $indikator->nama ?? ('Indikator ' . $indikator->id_indikator) }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    {{-- Peta & Side Panel --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        {{-- Kolom Peta (Kiri) --}}
        <div class="lg:col-span-8 min-w-0 bg-white rounded-2xl border border-slate-200/80 p-4 shadow-2xs">
            <div id="map" class="w-full h-[520px] rounded-xl z-10"></div>
        </div>

        {{-- Kolom Side Panel (Kanan) --}}
        <aside id="panel-informasi-wilayah" class="lg:col-span-4 min-w-0 bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-6">
            {{-- Legenda Kategori Prioritas --}}
            <div>
                <h2 class="text-xs font-bold tracking-wider uppercase text-slate-500 mb-3">
                    Kategori Prioritas
                </h2>
                <ul class="space-y-2.5 text-sm text-slate-700">
                    <li class="flex items-center gap-2.5">
                        <span class="w-3.5 h-3.5 rounded-xs bg-red-600 inline-block shrink-0"></span>
                        <span>Sangat Prioritas</span>
                    </li>
                    <li class="flex items-center gap-2.5">
                        <span class="w-3.5 h-3.5 rounded-xs bg-orange-500 inline-block shrink-0"></span>
                        <span>Prioritas</span>
                    </li>
                    <li class="flex items-center gap-2.5">
                        <span class="w-3.5 h-3.5 rounded-xs bg-yellow-400 inline-block shrink-0"></span>
                        <span>Cukup</span>
                    </li>
                    <li class="flex items-center gap-2.5">
                        <span class="w-3.5 h-3.5 rounded-xs bg-emerald-600 inline-block shrink-0"></span>
                        <span>Tidak Prioritas</span>
                    </li>
                </ul>
            </div>

            <hr class="border-slate-200">

            {{-- Rincian Wilayah Spesifik --}}
            <div>
                <h2 class="text-base font-bold text-slate-800 mb-2">
                    Rincian Wilayah
                </h2>

                <div id="panel-empty-state" class="text-sm text-slate-500 leading-relaxed">
                    Klik salah satu wilayah pada peta untuk melihat rincian indikator.
                </div>

                <div id="panel-loading-state" class="hidden text-sm text-slate-500 py-4">
                    Memuat rincian indikator wilayah...
                </div>

                <div id="panel-error-state" class="hidden text-sm text-red-600 bg-red-50 border border-red-200 rounded-lg p-3">
                    Gagal memuat data wilayah. Silakan coba klik kembali.
                </div>

                <div id="panel-detail-state" class="hidden space-y-4">
                    <div>
                        <h3 id="detail-nama-wilayah" class="text-lg font-bold text-slate-900">-</h3>
                        <p id="detail-kategori-prioritas" class="text-sm font-semibold mt-0.5">-</p>
                    </div>

                    <dl class="space-y-2.5 text-sm border-t border-slate-100 pt-3">
                        <div class="flex items-center justify-between gap-2">
                            <dt class="text-slate-600">Indeks Ketahanan Pangan</dt>
                            <dd id="detail-ikp" class="font-semibold text-slate-900">-</dd>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <dt class="text-slate-600">Prevalensi Stunting</dt>
                            <dd id="detail-stunting" class="font-semibold text-slate-900">-</dd>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <dt class="text-slate-600">Jumlah Penduduk Rentan</dt>
                            <dd id="detail-penduduk-rentan" class="font-semibold text-slate-900">-</dd>
                        </div>
                    </dl>

                    <div class="pt-2">
                        <a id="detail-link-wilayah"
                           href="#"
                           class="inline-flex w-full justify-center items-center px-4 py-2.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium transition">
                            Lihat Detail Wilayah
                        </a>
                    </div>
                </div>
            </div>
        </aside>
    </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const map = L.map('map').setView([-2.5489, 118.0149], 5);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    setTimeout(function () {
        map.invalidateSize();
    }, 200);

    window.addEventListener('resize', function () {
        map.invalidateSize();
    });

    const layerGroup = L.layerGroup().addTo(map);

    const tahunSelect = document.getElementById('filter-tahun');
    const indikatorSelect = document.getElementById('filter-indikator');

    const emptyEl = document.getElementById('panel-empty-state');
    const loadingEl = document.getElementById('panel-loading-state');
    const errorEl = document.getElementById('panel-error-state');
    const detailEl = document.getElementById('panel-detail-state');

    const namaEl = document.getElementById('detail-nama-wilayah');
    const kategoriEl = document.getElementById('detail-kategori-prioritas');
    const ikpEl = document.getElementById('detail-ikp');
    const stuntingEl = document.getElementById('detail-stunting');
    const rentanEl = document.getElementById('detail-penduduk-rentan');
    const linkEl = document.getElementById('detail-link-wilayah');

    let selectedWilayahId = null;

    const fallbackCoordsById = {
        2: [-6.9222, 107.6069],    // Kota Bandung
        // Jawa Barat
        174: [-6.5971, 106.8060],  // Bogor
        175: [-6.9278, 106.9271],  // Sukabumi
        176: [-6.8168, 107.1425],  // Cianjur
        177: [-6.9039, 107.6186],  // Bandung
        178: [-7.2279, 107.9087],  // Garut
        179: [-7.3506, 108.2172],  // Tasikmalaya
        180: [-7.3257, 108.3539],  // Ciamis
        181: [-6.9766, 108.4836],  // Kuningan
        182: [-6.7320, 108.5523],  // Cirebon
        183: [-6.8364, 108.2278],  // Majalengka
        184: [-6.8588, 107.9270],  // Sumedang
        185: [-6.3264, 108.3200],  // Indramayu
        186: [-6.5716, 107.7587],  // Subang
        187: [-6.5569, 107.4433],  // Purwakarta
        188: [-6.3050, 107.3025],  // Karawang
        189: [-6.2383, 106.9756],  // Bekasi
        190: [-6.8673, 107.4944],  // Bandung Barat
        191: [-7.6850, 108.6500],  // Pangandaran
        // Jawa Tengah
        201: [-7.7263, 109.0242],  // Cilacap
        202: [-7.4244, 109.2302],  // Banyumas
        203: [-7.3889, 109.3636],  // Purbalingga
        204: [-7.3926, 109.6997],  // Banjarnegara
        205: [-7.6744, 109.6586],  // Kebumen
        206: [-7.7089, 110.0078],  // Purworejo
        207: [-7.3619, 109.9000],  // Wonosobo
        208: [-7.4797, 110.2178],  // Magelang
        209: [-7.5300, 110.5961],  // Boyolali
        210: [-7.7058, 110.6064],  // Klaten
        211: [-7.6836, 110.8283],  // Sukoharjo
        212: [-7.8167, 110.9250],  // Wonogiri
        213: [-7.5964, 110.9511],  // Karanganyar
        214: [-7.4278, 111.0242],  // Sragen
        215: [-7.0872, 110.9128],  // Grobogan
        216: [-6.9697, 111.4128],  // Blora
        217: [-6.7083, 111.3417],  // Rembang
        218: [-6.7558, 111.0381],  // Pati
        // Nusa Tenggara Barat
        301: [-8.7085, 116.1200],  // Lombok Barat
        302: [-8.7029, 116.2725],  // Lombok Tengah
        303: [-8.6500, 116.5350],  // Lombok Timur
        304: [-8.4932, 117.4237],  // Sumbawa
        305: [-8.5364, 118.4622],  // Dompu
        306: [-8.4600, 118.7267],  // Bima
        307: [-8.7500, 116.8500],  // Sumbawa Barat
        308: [-8.3522, 116.1536],  // Lombok Utara
        309: [-8.5833, 116.1167],  // Kota Mataram
        310: [-8.4494, 118.7278],  // Kota Bima
        // Nusa Tenggara Timur
        312: [-10.1772, 123.6070], // Kupang
        313: [-9.8650, 124.2500],  // Timor Tengah Selatan
        314: [-9.4486, 124.4781],  // Timor Tengah Utara
        315: [-9.1014, 124.8944],  // Belu
        316: [-8.2225, 124.5706],  // Alor
        317: [-8.3422, 122.9786],  // Flores Timur
        318: [-8.6472, 122.2167]   // Sikka
    };

    const fallbackCoordsByName = {
        'kota bandung': [-6.9222, 107.6069],
        // Jawa Barat
        'bogor': [-6.5971, 106.8060],
        'sukabumi': [-6.9278, 106.9271],
        'cianjur': [-6.8168, 107.1425],
        'bandung': [-6.9039, 107.6186],
        'garut': [-7.2279, 107.9087],
        'tasikmalaya': [-7.3506, 108.2172],
        'ciamis': [-7.3257, 108.3539],
        'kuningan': [-6.9766, 108.4836],
        'cirebon': [-6.7320, 108.5523],
        'majalengka': [-6.8364, 108.2278],
        'sumedang': [-6.8588, 107.9270],
        'indramayu': [-6.3264, 108.3200],
        'subang': [-6.5716, 107.7587],
        'purwakarta': [-6.5569, 107.4433],
        'karawang': [-6.3050, 107.3025],
        'bekasi': [-6.2383, 106.9756],
        'bandung barat': [-6.8673, 107.4944],
        'pangandaran': [-7.6850, 108.6500],
        // Jawa Tengah
        'cilacap': [-7.7263, 109.0242],
        'banyumas': [-7.4244, 109.2302],
        'purbalingga': [-7.3889, 109.3636],
        'banjarnegara': [-7.3926, 109.6997],
        'kebumen': [-7.6744, 109.6586],
        'purworejo': [-7.7089, 110.0078],
        'wonosobo': [-7.3619, 109.9000],
        'magelang': [-7.4797, 110.2178],
        'boyolali': [-7.5300, 110.5961],
        'klaten': [-7.7058, 110.6064],
        'sukoharjo': [-7.6836, 110.8283],
        'wonogiri': [-7.8167, 110.9250],
        'karanganyar': [-7.5964, 110.9511],
        'sragen': [-7.4278, 111.0242],
        'grobogan': [-7.0872, 110.9128],
        'blora': [-6.9697, 111.4128],
        'rembang': [-6.7083, 111.3417],
        'pati': [-6.7558, 111.0381],
        // Nusa Tenggara Barat
        'lombok barat': [-8.7085, 116.1200],
        'lombok tengah': [-8.7029, 116.2725],
        'lombok timur': [-8.6500, 116.5350],
        'sumbawa': [-8.4932, 117.4237],
        'dompu': [-8.5364, 118.4622],
        'bima': [-8.4600, 118.7267],
        'sumbawa barat': [-8.7500, 116.8500],
        'lombok utara': [-8.3522, 116.1536],
        'kota mataram': [-8.5833, 116.1167],
        'kota bima': [-8.4494, 118.7278],
        // Nusa Tenggara Timur
        'kupang': [-10.1772, 123.6070],
        'timor tengah selatan': [-9.8650, 124.2500],
        'timor tengah utara': [-9.4486, 124.4781],
        'belu': [-9.1014, 124.8944],
        'alor': [-8.2225, 124.5706],
        'flores timur': [-8.3422, 122.9786],
        'sikka': [-8.6472, 122.2167]
    };

    function resolveCoords(item) {
        if (item.lat !== null && item.lat !== undefined && item.lng !== null && item.lng !== undefined) {
            const lat = Number(item.lat);
            const lng = Number(item.lng);
            if (!Number.isNaN(lat) && !Number.isNaN(lng)) {
                return [lat, lng];
            }
        }
        if (item.id_wilayah && fallbackCoordsById[item.id_wilayah]) {
            return fallbackCoordsById[item.id_wilayah];
        }
        const keyName = (item.nama_wilayah || '').toLowerCase().trim();
        if (keyName && fallbackCoordsByName[keyName]) {
            return fallbackCoordsByName[keyName];
        }
        return null;
    }

    function setPanelState(state) {
        emptyEl.classList.toggle('hidden', state !== 'empty');
        loadingEl.classList.toggle('hidden', state !== 'loading');
        errorEl.classList.toggle('hidden', state !== 'error');
        detailEl.classList.toggle('hidden', state !== 'detail');
    }

    function getKategoriHexColor(kategori) {
        switch ((kategori || '').toLowerCase()) {
            case 'sangat prioritas': return '#dc2626';
            case 'prioritas': return '#f97316';
            case 'cukup': return '#facc15';
            case 'tidak prioritas': return '#059669';
            default: return '#64748b';
        }
    }

    function getKategoriTextClass(kategori) {
        switch ((kategori || '').toLowerCase()) {
            case 'sangat prioritas': return 'text-red-600';
            case 'prioritas': return 'text-orange-500';
            case 'cukup': return 'text-yellow-600';
            case 'tidak prioritas': return 'text-emerald-600';
            default: return 'text-slate-700';
        }
    }

    function formatPendudukRentan(val) {
        if (val === null || val === undefined || val === '' || val === '-') return '-';
        const num = Number(val);
        if (Number.isNaN(num)) return String(val);
        if (num >= 1_000_000) {
            return (num / 1_000_000).toLocaleString('id-ID', { maximumFractionDigits: 2 }) + ' Juta';
        }
        return num.toLocaleString('id-ID');
    }

    async function loadWilayahPanel(wilayahId) {
        if (!wilayahId) return;
        selectedWilayahId = wilayahId;
        setPanelState('loading');

        const params = new URLSearchParams();
        if (tahunSelect && tahunSelect.value) params.set('tahun', tahunSelect.value);
        if (indikatorSelect && indikatorSelect.value) params.set('id_indikator', indikatorSelect.value);
        const queryStr = params.toString() ? `?${params.toString()}` : '';

        try {
            const response = await fetch(`/visualisasi-prioritas/wilayah/${encodeURIComponent(wilayahId)}${queryStr}`, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            if (!response.ok) throw new Error('HTTP ' + response.status);

            const d = await response.json();

            namaEl.textContent = d.nama_wilayah ?? '-';

            const kategoriText = d.kategori_prioritas ?? '-';
            kategoriEl.textContent = `Kategori: ${kategoriText}`;
            kategoriEl.className = `text-sm font-semibold mt-0.5 ${getKategoriTextClass(kategoriText)}`;

            ikpEl.textContent = d.skor_ikp !== undefined && d.skor_ikp !== null ? d.skor_ikp : '-';
            stuntingEl.textContent = (d.prevalensi_stunting !== undefined && d.prevalensi_stunting !== null && d.prevalensi_stunting !== '-')
                ? `${d.prevalensi_stunting}%`
                : '-';
            rentanEl.textContent = formatPendudukRentan(d.jumlah_penduduk_rentan);

            if (d.detail_url) {
                linkEl.href = d.detail_url;
                linkEl.classList.remove('hidden');
            } else {
                linkEl.classList.add('hidden');
            }

            setPanelState('detail');
        } catch (err) {
            console.error(err);
            setPanelState('error');
        }
    }

    async function loadMapData() {
        layerGroup.clearLayers();

        const params = new URLSearchParams();
        if (tahunSelect && tahunSelect.value) params.set('tahun', tahunSelect.value);
        if (indikatorSelect && indikatorSelect.value) params.set('id_indikator', indikatorSelect.value);
        const queryStr = params.toString() ? `?${params.toString()}` : '';

        try {
            const response = await fetch(`/visualisasi-prioritas/data${queryStr}`, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            if (!response.ok) throw new Error('HTTP ' + response.status);

            const json = await response.json();
            const list = Array.isArray(json.wilayah) ? json.wilayah : [];

            list.forEach(function (item) {
                const color = getKategoriHexColor(item.kategori);
                const label = `${item.nama_wilayah}${item.provinsi ? ' (' + item.provinsi + ')' : ''}`;

                if (item.geojson) {
                    const geoData = typeof item.geojson === 'string' ? JSON.parse(item.geojson) : item.geojson;
                    const geoLayer = L.geoJSON(geoData, {
                        style: {
                            color: color,
                            weight: 1.5,
                            fillColor: color,
                            fillOpacity: 0.45
                        }
                    });
                    geoLayer.bindTooltip(label, { sticky: true });
                    geoLayer.on('click', function () {
                        loadWilayahPanel(item.id_wilayah);
                    });
                    geoLayer.addTo(layerGroup);
                } else {
                    const coords = resolveCoords(item);
                    if (coords) {
                        const marker = L.circleMarker(coords, {
                            radius: 8,
                            color: '#ffffff',
                            weight: 1.5,
                            fillColor: color,
                            fillOpacity: 0.9
                        });
                        marker.bindTooltip(label);
                        marker.on('click', function () {
                            loadWilayahPanel(item.id_wilayah);
                        });
                        marker.addTo(layerGroup);
                    }
                }
            });

            if (selectedWilayahId) {
                loadWilayahPanel(selectedWilayahId);
            }
        } catch (err) {
            console.error('Gagal memuat data peta:', err);
        }
    }

    if (tahunSelect) tahunSelect.addEventListener('change', loadMapData);
    if (indikatorSelect) indikatorSelect.addEventListener('change', loadMapData);

    loadMapData();
});
</script>
@endsection