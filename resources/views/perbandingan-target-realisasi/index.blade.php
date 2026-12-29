@extends('layouts.app')

@section('title', 'Monitoring Target vs Realisasi')
@section('breadcrumb', 'Monitoring Target vs Realisasi')

@section('content')
@php
    $itemsCollection = collect($items ?? []);
    $totalTargetNum = (int) ($totalTarget ?? 0);
    $totalRealisasiNum = (int) ($totalRealisasi ?? 0);
    $totalSelisihNum = (int) ($totalSelisih ?? ($totalRealisasiNum - $totalTargetNum));
    $totalKekurangan = max(0, $totalTargetNum - $totalRealisasiNum);
    $persenTotal = $persentaseKeseluruhan ?? ($totalTargetNum > 0 ? round(($totalRealisasiNum / $totalTargetNum) * 100, 1) : null);

    $namaBulanAktif = $bulanDipilih !== null
        ? ($daftarBulan[(int) $bulanDipilih] ?? 'Bulan ' . $bulanDipilih)
        : 'Semua Bulan';

    $labelWilayahAktif = 'Semua Wilayah';
    if ($wilayahDipilih !== 'semua') {
        $foundWilayah = collect($daftarWilayah ?? [])->firstWhere('id', (string) $wilayahDipilih);
        $labelWilayahAktif = $foundWilayah['label'] ?? (string) $wilayahDipilih;
    }

    $granularityAktif = $granularityDipilih ?? 'monthly';
    $periodeTrenData = $periodeTren ?? [];
    $hasPeriodeTren = !empty($periodeTrenData['labels'] ?? []);
    $syncMetaData = $syncMeta ?? [
        'total_records' => 0,
        'active_periods_count' => 0,
        'last_updated_at' => '-',
    ];
    $anomaliList = collect($anomaliSignals ?? []);

    $badgeStyle = function (?string $badgeClass): string {
        return match ($badgeClass) {
            'success' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'warning' => 'bg-amber-50 text-amber-700 border-amber-200',
            'danger'  => 'bg-rose-50 text-rose-700 border-rose-200',
            default   => 'bg-slate-100 text-slate-600 border-slate-200',
        };
    };

    $barStyle = function (?string $badgeClass): string {
        return match ($badgeClass) {
            'success' => 'bg-emerald-600',
            'warning' => 'bg-amber-500',
            'danger'  => 'bg-rose-600',
            default   => 'bg-slate-400',
        };
    };

    $jumlahTercapai = $itemsCollection->where('status_code', 'tercapai')->count();
    $jumlahMendekati = $itemsCollection->where('status_code', 'mendekati')->count();
    $jumlahKurang = $itemsCollection->where('status_code', 'kurang_target')->count();
    $jumlahTanpaTarget = $itemsCollection->where('status_code', 'belum_ada_target')->count();

    $chartLabels = $itemsCollection->pluck('nama_program')->values();
    $chartTarget = $itemsCollection->map(fn ($r) => (int) ($r['target'] ?? 0))->values();
    $chartRealisasi = $itemsCollection->map(fn ($r) => (int) ($r['realisasi'] ?? 0))->values();
    $chartPersen = $itemsCollection->map(fn ($r) => $r['persentase'] ?? null)->values();
    $chartSelisih = $itemsCollection->map(fn ($r) => (int) ($r['selisih'] ?? ((int) ($r['realisasi'] ?? 0) - (int) ($r['target'] ?? 0))))->values();

    $periodeLabel = 'Periode: ' . ($tahunDipilih === 'semua' ? 'Semua Tahun' : 'Tahun ' . $tahunDipilih)
        . ($bulanDipilih !== null ? ' · ' . $namaBulanAktif : '')
        . ($wilayahDipilih !== 'semua' ? ' · ' . $labelWilayahAktif : '')
        . ' · ' . ($granularityAktif === 'quarterly' ? 'Triwulanan' : 'Bulanan');
@endphp

<div class="space-y-6">
    <!-- HEADER -->
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800 tracking-tight">
                Monitoring Target vs Realisasi (Gap &amp; Capaian)
            </h1>
            <p class="text-sm text-slate-500 mt-1">
                Analisis persentase pencapaian, selisih target-realisasi, dan tren program berdasarkan periode (F-12).
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 text-xs">
            <span class="px-3 py-1.5 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200 font-semibold">
                Tercapai: {{ $jumlahTercapai }}
            </span>
            <span class="px-3 py-1.5 rounded-xl bg-amber-50 text-amber-700 border border-amber-200 font-semibold">
                Mendekati: {{ $jumlahMendekati }}
            </span>
            <span class="px-3 py-1.5 rounded-xl bg-rose-50 text-rose-700 border border-rose-200 font-semibold">
                Kurang: {{ $jumlahKurang }}
            </span>
            <span class="px-3 py-1.5 rounded-xl bg-slate-100 text-slate-600 border border-slate-200 font-semibold">
                Tanpa Target: {{ $jumlahTanpaTarget }}
            </span>
        </div>
    </div>

    <!-- INSIGHT SINGKAT -->
    @if(!empty($insight))
        <div class="bg-brand-50 border border-brand-100 rounded-2xl px-4 py-3 text-xs sm:text-sm text-brand-900 flex items-center gap-2.5">
            <span class="w-2 h-2 rounded-full bg-[#527653] flex-shrink-0"></span>
            <span>{{ $insight }}</span>
        </div>
    @endif

    <!-- SINYAL ANOMALI & STAGNASI (PONDASI PBI-038) -->
    @if($anomaliList->isNotEmpty())
        <div class="bg-amber-50/70 border border-amber-200 rounded-2xl px-4 py-3.5">
            <div class="text-[11px] font-bold uppercase tracking-wider text-amber-800 mb-2">
                Sinyal Anomali &amp; Stagnasi Periode
            </div>
            <div class="flex flex-wrap gap-2">
                @foreach($anomaliList as $signal)
                    @php
                        $signalTone = match ($signal['type'] ?? '') {
                            'drop' => 'bg-rose-50 text-rose-700 border-rose-200',
                            'spike' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                            default => 'bg-amber-100/80 text-amber-900 border-amber-300',
                        };
                    @endphp
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium border {{ $signalTone }}">
                        <strong>{{ $signal['label'] ?? 'Periode' }}</strong>
                        <span>· {{ $signal['message'] ?? '' }}</span>
                    </span>
                @endforeach
            </div>
        </div>
    @endif

    <!-- FILTER -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
        <form method="GET" action="{{ route('pimpinan.perbandingan-target-realisasi.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-4 items-end">
            <div class="sm:col-span-2">
                <label for="tahun" class="block text-xs font-semibold text-slate-600 mb-1.5">Tahun</label>
                <select name="tahun" id="tahun" onchange="this.form.submit()" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm bg-white focus:border-[#527653] focus:ring-0">
                    <option value="semua" {{ $tahunDipilih === 'semua' ? 'selected' : '' }}>Semua Tahun</option>
                    @foreach($daftarTahun as $tahun)
                        <option value="{{ $tahun }}" {{ (string) $tahunDipilih === (string) $tahun ? 'selected' : '' }}>
                            {{ $tahun }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-2">
                <label for="bulan" class="block text-xs font-semibold text-slate-600 mb-1.5">Bulan</label>
                <select name="bulan" id="bulan" onchange="this.form.submit()" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm bg-white focus:border-[#527653] focus:ring-0">
                    <option value="" {{ $bulanDipilih === null ? 'selected' : '' }}>Semua Bulan</option>
                    @foreach($daftarBulan as $angka => $nama)
                        <option value="{{ $angka }}" {{ (int) $bulanDipilih === (int) $angka ? 'selected' : '' }}>
                            {{ $nama }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-2">
                <label for="granularity" class="block text-xs font-semibold text-slate-600 mb-1.5">Periode Tren</label>
                <select name="granularity" id="granularity" onchange="this.form.submit()" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm bg-white focus:border-[#527653] focus:ring-0">
                    <option value="monthly" {{ $granularityAktif === 'monthly' ? 'selected' : '' }}>Bulanan</option>
                    <option value="quarterly" {{ $granularityAktif === 'quarterly' ? 'selected' : '' }}>Triwulanan</option>
                </select>
            </div>

            <div class="sm:col-span-2">
                <label for="wilayah" class="block text-xs font-semibold text-slate-600 mb-1.5">Wilayah</label>
                <select name="wilayah" id="wilayah" onchange="this.form.submit()" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm bg-white focus:border-[#527653] focus:ring-0">
                    <option value="semua" {{ $wilayahDipilih === 'semua' ? 'selected' : '' }}>Semua Wilayah</option>
                    @foreach($daftarWilayah as $wil)
                        <option value="{{ $wil['id'] }}" {{ (string) $wilayahDipilih === (string) $wil['id'] ? 'selected' : '' }}>
                            {{ $wil['label'] }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-2">
                <label for="program_id" class="block text-xs font-semibold text-slate-600 mb-1.5">Fokus Program</label>
                <select name="program_id" id="program_id" onchange="this.form.submit()" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm bg-white focus:border-[#527653] focus:ring-0">
                    <option value="">Semua Program</option>
                    @foreach($itemsCollection as $opt)
                        <option value="{{ $opt['id_program'] }}" {{ (int) ($programDipilihId ?? 0) === (int) $opt['id_program'] ? 'selected' : '' }}>
                            {{ $opt['nama_program'] }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-2 flex gap-2">
                <button type="submit" class="flex-1 px-3 py-2.5 rounded-xl bg-[#527653] hover:bg-[#416042] text-white text-sm font-semibold transition">
                    Filter
                </button>
                <a href="{{ route('pimpinan.perbandingan-target-realisasi.index') }}" class="px-3 py-2.5 rounded-xl border border-slate-300 hover:bg-slate-50 text-slate-700 text-sm font-medium transition">
                    Reset
                </a>
            </div>
        </form>

        <div class="mt-4 pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
            <div class="flex flex-wrap items-center gap-2">
                <span>
                    Periode aktif:
                    <strong class="text-slate-700">{{ $tahunDipilih === 'semua' ? 'Semua Tahun' : $tahunDipilih }}</strong>
                    · <strong class="text-slate-700">{{ $namaBulanAktif }}</strong>
                    · <strong class="text-slate-700">{{ $labelWilayahAktif }}</strong>
                </span>
                <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 font-medium">
                    {{ $syncMetaData['total_records'] }} data realisasi
                </span>
                <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 font-medium">
                    {{ $syncMetaData['active_periods_count'] }} periode aktif
                </span>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <span>Update terakhir: <strong class="text-slate-700">{{ $syncMetaData['last_updated_at'] }}</strong></span>
                @if($totalTargetNum === 0 && $totalProgram > 0)
                    <span class="inline-flex items-center gap-1.5 text-slate-700 bg-slate-100 border border-slate-200 px-2.5 py-1 rounded-lg font-medium">
                        Target agregat masih 0 — bebas pembagian nol
                    </span>
                @elseif($totalRealisasiNum === 0 && $totalTargetNum > 0)
                    <span class="inline-flex items-center gap-1.5 text-amber-700 bg-amber-50 border border-amber-200 px-2.5 py-1 rounded-lg font-medium">
                        Realisasi masih 0 — seluruh target tercatat sebagai kekurangan
                    </span>
                @endif
            </div>
        </div>
    </div>

    <!-- FOKUS PROGRAM TERPILIH (AC PBI-036) -->
    @if(!empty($selectedProgram))
        <div class="bg-white rounded-2xl border-2 border-[#527653]/30 shadow-sm p-5">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#527653]">Program Terpilih</span>
                    <h2 class="text-lg font-bold text-slate-800">{{ $selectedProgram['nama_program'] }}</h2>
                    <p class="text-xs text-slate-500">Wilayah: {{ $selectedProgram['wilayah'] }} · {{ $selectedProgram['catatan_capaian'] }}</p>
                </div>
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold border {{ $badgeStyle($selectedProgram['badge_class'] ?? null) }}">
                    {{ $selectedProgram['status'] }}
                </span>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div class="rounded-xl bg-slate-50 p-3.5 border border-slate-100">
                    <p class="text-[11px] font-semibold text-slate-500 uppercase">Target</p>
                    <p class="text-xl font-bold text-sky-700 mt-1">{{ number_format($selectedProgram['target'], 0, ',', '.') }}</p>
                </div>
                <div class="rounded-xl bg-slate-50 p-3.5 border border-slate-100">
                    <p class="text-[11px] font-semibold text-slate-500 uppercase">Realisasi</p>
                    <p class="text-xl font-bold text-[#527653] mt-1">{{ number_format($selectedProgram['realisasi'], 0, ',', '.') }}</p>
                </div>
                <div class="rounded-xl bg-slate-50 p-3.5 border border-slate-100">
                    <p class="text-[11px] font-semibold text-slate-500 uppercase">Selisih</p>
                    <p class="text-xl font-bold {{ $selectedProgram['selisih'] >= 0 ? 'text-emerald-700' : 'text-rose-700' }} mt-1">
                        {{ $selectedProgram['selisih_label'] }}
                    </p>
                </div>
                <div class="rounded-xl bg-slate-50 p-3.5 border border-slate-100">
                    <p class="text-[11px] font-semibold text-slate-500 uppercase">% Capaian</p>
                    <p class="text-xl font-bold text-slate-800 mt-1">{{ $selectedProgram['persentase_label'] }}</p>
                </div>
            </div>
        </div>
    @endif

    <!-- KPI CARDS -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Persentase Capaian</p>
            <p class="text-3xl font-bold text-slate-800 mt-2">
                {{ $persentaseKeseluruhanLabel ?? ($persenTotal !== null ? number_format($persenTotal, 1, ',', '.') . '%' : '-') }}
            </p>
            <p class="text-xs text-slate-500 mt-1">{{ $totalProgram }} program · {{ $statusKeseluruhan ?? 'Netral' }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total Target</p>
            <p class="text-3xl font-bold text-sky-700 mt-2">{{ number_format($totalTargetNum, 0, ',', '.') }}</p>
            <p class="text-xs text-slate-500 mt-1">Sasaran periode terpilih</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total Realisasi</p>
            <p class="text-3xl font-bold text-[#527653] mt-2">{{ number_format($totalRealisasiNum, 0, ',', '.') }}</p>
            <p class="text-xs mt-1 font-medium {{ $totalSelisihNum >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                Selisih: {{ $totalSelisihLabel ?? (($totalSelisihNum > 0 ? '+' : '') . number_format($totalSelisihNum, 0, ',', '.')) }}
            </p>
        </div>
        <div class="bg-white rounded-2xl border border-rose-200/80 shadow-sm p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-rose-600">Kekurangan Target</p>
            <p class="text-3xl font-bold text-rose-700 mt-2">{{ number_format($totalKekurangan, 0, ',', '.') }}</p>
            <p class="text-xs text-rose-600/80 mt-1">Defisit menuju 100% target</p>
        </div>
    </div>

    <!-- GRAFIK UTAMA: TARGET VS REALISASI PER PROGRAM -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4">
            <div>
                <h2 class="text-base font-bold text-slate-800">Perbandingan Target vs Realisasi per Program</h2>
                <p class="text-xs text-slate-500">{{ $periodeLabel }}</p>
            </div>
        </div>
        @if($itemsCollection->isEmpty())
            <div class="py-10 text-center text-sm text-slate-500">Tidak ada data untuk divisualisasikan.</div>
        @else
            <div class="overflow-x-auto">
                <div class="h-72 min-w-[640px]">
                    <canvas id="trenCapaianChart"></canvas>
                </div>
            </div>
        @endif
    </div>

    <!-- DIAGRAM TAMBAHAN (GRID 2 KOLOM) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
            <h2 class="text-base font-bold text-slate-800">Top 5 Defisit Program</h2>
            <p class="text-xs text-slate-500 mb-4">Program dengan kekurangan terbesar yang perlu prioritas intervensi.</p>
            @if(collect($topDeficits ?? [])->isEmpty())
                <div class="py-10 text-center text-sm text-slate-500">Tidak ada program dengan defisit pada filter ini.</div>
            @else
                <div class="h-64">
                    <canvas id="topDeficitChart"></canvas>
                </div>
            @endif
        </div>

        <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
            <div class="flex items-center justify-between gap-2 mb-4">
                <div>
                    <h2 class="text-base font-bold text-slate-800">Distribusi Status Pencapaian</h2>
                    <p class="text-xs text-slate-500">Klik segmen untuk cross-filter tabel di bawah.</p>
                </div>
            </div>
            @if($itemsCollection->isEmpty())
                <div class="py-10 text-center text-sm text-slate-500">Belum ada data status.</div>
            @else
                <div class="h-64">
                    <canvas id="statusDistChart"></canvas>
                </div>
            @endif
        </div>
    </div>

    <!-- DIAGRAM PENDUKUNG: WILAYAH & TREN PERIODE -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
            <h2 class="text-base font-bold text-slate-800">Target vs Realisasi per Wilayah</h2>
            <p class="text-xs text-slate-500 mb-4">Klik bar wilayah untuk cross-filter tabel diagnosis di bawah.</p>
            @if(collect($wilayahChart ?? [])->isEmpty())
                <div class="py-10 text-center text-sm text-slate-500">Belum ada data wilayah.</div>
            @else
                <div class="h-64">
                    <canvas id="wilayahChartCanvas"></canvas>
                </div>
            @endif
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
            <div class="flex items-center justify-between gap-2 mb-4">
                <div>
                    <h2 class="text-base font-bold text-slate-800">
                        Perkembangan Realisasi {{ $granularityAktif === 'quarterly' ? 'Triwulanan' : 'Bulanan' }} &amp; Kumulatif
                    </h2>
                    <p class="text-xs text-slate-500">Kumulatif berhenti di periode aktif terakhir agar ekor kosong tidak menyesatkan.</p>
                </div>
            </div>
            <div class="h-64">
                <canvas id="trenBulananCanvas"></canvas>
            </div>
        </div>
    </div>

    <!-- TABEL DIAGNOSIS GAP -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                <h2 class="text-sm font-bold text-slate-800">Rincian Selisih &amp; Capaian per Program</h2>
                <span id="crossFilterIndicator" class="hidden px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-50 text-amber-800 border border-amber-200"></span>
            </div>
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <button type="button" data-filter-status="all" class="status-filter-btn px-3 py-1.5 rounded-lg bg-slate-800 text-white font-semibold">Semua</button>
                <button type="button" data-filter-status="gap" class="status-filter-btn px-3 py-1.5 rounded-lg bg-slate-100 text-slate-700 hover:bg-slate-200 font-semibold">Ada Kekurangan</button>
                <button type="button" data-filter-status="done" class="status-filter-btn px-3 py-1.5 rounded-lg bg-slate-100 text-slate-700 hover:bg-slate-200 font-semibold">Tercapai</button>
                <button type="button" id="resetCrossFilterBtn" class="hidden px-3 py-1.5 rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-50 font-semibold">Reset Grafik</button>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3 text-left">No</th>
                        <th class="px-4 py-3 text-left">Nama Program</th>
                        <th class="px-4 py-3 text-left">Wilayah</th>
                        <th class="px-4 py-3 text-right">Target</th>
                        <th class="px-4 py-3 text-right">Realisasi</th>
                        <th class="px-4 py-3 text-right">Selisih</th>
                        <th class="px-4 py-3 text-left min-w-[165px]">% Pencapaian</th>
                        <th class="px-4 py-3 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($itemsCollection as $i => $row)
                        @php
                            $statusCodeRow = $row['status_code'] ?? '';
                            $isDone = $statusCodeRow === 'tercapai';
                            $wilayahRow = $row['wilayah'] ?: 'Belum Terpetakan';
                            $barWidth = (int) ($row['progress_width'] ?? 0);
                            $selisihRow = (int) ($row['selisih'] ?? ($row['realisasi'] - $row['target']));
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition"
                            data-diagnosis-row
                            data-row-status="{{ $isDone ? 'done' : 'gap' }}"
                            data-status-code="{{ $statusCodeRow }}"
                            data-wilayah="{{ $wilayahRow }}">
                            <td class="px-4 py-3 text-slate-500">{{ $i + 1 }}</td>
                            <td class="px-4 py-3 font-semibold text-slate-800">{{ $row['nama_program'] }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $wilayahRow }}</td>
                            <td class="px-4 py-3 text-right font-medium text-sky-700">{{ number_format($row['target'], 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-right font-semibold text-[#527653]">{{ number_format($row['realisasi'], 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-right font-semibold {{ $selisihRow >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                                {{ $row['selisih_label'] ?? (($selisihRow > 0 ? '+' : '') . number_format($selisihRow, 0, ',', '.')) }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <div class="flex-1 h-2 bg-slate-100 rounded-full overflow-hidden">
                                        <div class="h-full {{ $barStyle($row['badge_class'] ?? null) }} rounded-full" style="width: {{ $barWidth }}%"></div>
                                    </div>
                                    <span class="text-xs font-semibold text-slate-700 w-12 text-right">{{ $row['persentase_label'] ?? '-' }}</span>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border {{ $badgeStyle($row['badge_class'] ?? null) }}">
                                    {{ $row['status'] }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-8 text-center text-slate-500">
                                Belum ada data perbandingan pada filter yang dipilih.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot class="bg-slate-50 font-bold text-slate-800 border-t">
                    <tr>
                        <td colspan="3" class="px-4 py-3 text-right">Total</td>
                        <td class="px-4 py-3 text-right text-sky-700">{{ number_format($totalTargetNum, 0, ',', '.') }}</td>
                        <td class="px-4 py-3 text-right text-[#527653]">{{ number_format($totalRealisasiNum, 0, ',', '.') }}</td>
                        <td class="px-4 py-3 text-right {{ $totalSelisihNum >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                            {{ $totalSelisihLabel ?? (($totalSelisihNum > 0 ? '+' : '') . number_format($totalSelisihNum, 0, ',', '.')) }}
                        </td>
                        <td class="px-4 py-3 text-left text-xs text-slate-700">
                            {{ $persentaseKeseluruhanLabel ?? ($persenTotal !== null ? number_format($persenTotal, 1, ',', '.') . '%' : '-') }}
                        </td>
                        <td class="px-4 py-3"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script>
        (function () {
            if (typeof Chart === 'undefined') return;

            const crossState = {
                group: 'all', // all | gap | done
                wilayah: null,
                statusCode: null,
            };

            const indicator = document.getElementById('crossFilterIndicator');
            const resetBtn = document.getElementById('resetCrossFilterBtn');
            const statusButtons = document.querySelectorAll('.status-filter-btn');

            function syncFilterButtons() {
                statusButtons.forEach((btn) => {
                    const active = btn.dataset.filterStatus === crossState.group;
                    btn.className = active
                        ? 'status-filter-btn px-3 py-1.5 rounded-lg bg-slate-800 text-white font-semibold'
                        : 'status-filter-btn px-3 py-1.5 rounded-lg bg-slate-100 text-slate-700 hover:bg-slate-200 font-semibold';
                });
            }

            function applyTableFilters() {
                const rows = document.querySelectorAll('[data-diagnosis-row]');
                rows.forEach((row) => {
                    const matchGroup = crossState.group === 'all' || row.dataset.rowStatus === crossState.group;
                    const matchWilayah = !crossState.wilayah || row.dataset.wilayah === crossState.wilayah;
                    const matchStatus = !crossState.statusCode || row.dataset.statusCode === crossState.statusCode;
                    row.classList.toggle('hidden', !(matchGroup && matchWilayah && matchStatus));
                });

                const parts = [];
                if (crossState.wilayah) parts.push(`Wilayah: ${crossState.wilayah}`);
                if (crossState.statusCode) parts.push(`Status: ${crossState.statusCode.replaceAll('_', ' ')}`);

                if (indicator && resetBtn) {
                    if (parts.length > 0) {
                        indicator.textContent = `Filter Grafik: ${parts.join(' · ')}`;
                        indicator.classList.remove('hidden');
                        resetBtn.classList.remove('hidden');
                    } else {
                        indicator.classList.add('hidden');
                        resetBtn.classList.add('hidden');
                    }
                }
                syncFilterButtons();
            }

            statusButtons.forEach((btn) => {
                btn.addEventListener('click', () => {
                    crossState.group = btn.dataset.filterStatus || 'all';
                    applyTableFilters();
                });
            });

            if (resetBtn) {
                resetBtn.addEventListener('click', () => {
                    crossState.wilayah = null;
                    crossState.statusCode = null;
                    crossState.group = 'all';
                    applyTableFilters();
                });
            }

            const trenCanvas = document.getElementById('trenCapaianChart');
            if (trenCanvas) {
                const chartTarget = @json($chartTarget);
                const chartRealisasi = @json($chartRealisasi);
                const chartPersen = @json($chartPersen);
                const chartSelisih = @json($chartSelisih);

                new Chart(trenCanvas, {
                    type: 'bar',
                    data: {
                        labels: @json($chartLabels),
                        datasets: [
                            {
                                label: 'Target',
                                data: chartTarget,
                                backgroundColor: '#38bdf8',
                                hoverBackgroundColor: '#0284c7',
                                borderRadius: { topLeft: 6, topRight: 6 },
                                borderSkipped: 'bottom',
                                maxBarThickness: 38
                            },
                            {
                                label: 'Realisasi',
                                data: chartRealisasi,
                                backgroundColor: '#16a34a',
                                hoverBackgroundColor: '#15803d',
                                borderRadius: { topLeft: 6, topRight: 6 },
                                borderSkipped: 'bottom',
                                maxBarThickness: 38
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', intersect: false },
                        plugins: {
                            legend: {
                                position: 'top',
                                align: 'center',
                                labels: {
                                    boxWidth: 32,
                                    boxHeight: 14,
                                    padding: 18,
                                    color: '#475569',
                                    font: { size: 12, weight: '600' }
                                }
                            },
                            tooltip: {
                                callbacks: {
                                    afterBody: (items) => {
                                        if (!items.length) return [];
                                        const idx = items[0].dataIndex;
                                        const sel = chartSelisih[idx] ?? 0;
                                        const sign = sel > 0 ? '+' : '';
                                        const pct = chartPersen[idx];
                                        const pctText = (pct !== null && pct !== undefined)
                                            ? `${Number(pct).toLocaleString('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 1 })}%`
                                            : '-';

                                        return [
                                            `Selisih: ${sign}${Number(sel).toLocaleString('id-ID')}`,
                                            `Capaian: ${pctText}`
                                        ];
                                    }
                                }
                            }
                        },
                        scales: {
                            x: {
                                grid: { display: false },
                                ticks: {
                                    color: '#475569',
                                    maxRotation: 30,
                                    autoSkip: true
                                }
                            },
                            y: {
                                beginAtZero: true,
                                border: { display: false },
                                grid: { color: '#e2e8f0' },
                                ticks: {
                                    color: '#475569',
                                    callback: (v) => Number(v).toLocaleString('id-ID')
                                }
                            }
                        }
                    }
                });
            }

            const topDeficitData = @json($topDeficits ?? []);
            const topDeficitCanvas = document.getElementById('topDeficitChart');
            if (topDeficitCanvas && topDeficitData.length > 0) {
                new Chart(topDeficitCanvas, {
                    type: 'bar',
                    data: {
                        labels: topDeficitData.map((d) => d.nama_program),
                        datasets: [{
                            label: 'Defisit (Unit)',
                            data: topDeficitData.map((d) => d.defisit),
                            backgroundColor: 'rgba(220, 38, 38, 0.75)',
                            borderRadius: 6
                        }]
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: { x: { beginAtZero: true } }
                    }
                });
            }

            const distData = @json($statusDistribution ?? ['labels' => [], 'counts' => [], 'colors' => []]);
            const distCanvas = document.getElementById('statusDistChart');
            const statusCodesMap = ['tercapai', 'mendekati', 'kurang_target', 'belum_ada_target'];
            if (distCanvas && (distData.counts || []).some((n) => n > 0)) {
                new Chart(distCanvas, {
                    type: 'doughnut',
                    data: {
                        labels: distData.labels,
                        datasets: [{
                            data: distData.counts,
                            backgroundColor: distData.colors,
                            borderWidth: 2,
                            borderColor: '#ffffff'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { position: 'bottom' } },
                        onClick: (_event, elements) => {
                            if (!elements.length) return;
                            const code = statusCodesMap[elements[0].index] || null;
                            crossState.statusCode = crossState.statusCode === code ? null : code;
                            applyTableFilters();
                        }
                    }
                });
            }

            const wilayahData = @json($wilayahChart ?? []);
            const wilayahCanvas = document.getElementById('wilayahChartCanvas');
            if (wilayahCanvas && wilayahData.length > 0) {
                new Chart(wilayahCanvas, {
                    type: 'bar',
                    data: {
                        labels: wilayahData.map((w) => w.wilayah),
                        datasets: [
                            { label: 'Target', data: wilayahData.map((w) => w.target), backgroundColor: 'rgba(2, 132, 199, 0.7)', borderRadius: 6 },
                            { label: 'Realisasi', data: wilayahData.map((w) => w.realisasi), backgroundColor: 'rgba(82, 118, 83, 0.85)', borderRadius: 6 }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: { y: { beginAtZero: true } },
                        onClick: (_event, elements) => {
                            if (!elements.length) return;
                            const w = wilayahData[elements[0].index]?.wilayah || null;
                            crossState.wilayah = crossState.wilayah === w ? null : w;
                            applyTableFilters();
                        }
                    }
                });
            }

            const periodeTren = @json($periodeTren ?? []);
            const trenBulanan = @json($trenBulanan ?? ['labels' => [], 'bulanan' => [], 'kumulatif' => []]);
            const trenBulananCanvas = document.getElementById('trenBulananCanvas');
            if (trenBulananCanvas) {
                const usePeriode = Array.isArray(periodeTren.labels) && periodeTren.labels.length > 0;
                const labels = usePeriode ? periodeTren.labels : (trenBulanan.labels || []);
                const values = usePeriode ? (periodeTren.values || []) : (trenBulanan.bulanan || []);
                const cumulative = usePeriode ? (periodeTren.cumulative || []) : (trenBulanan.kumulatif || []);
                const deltas = usePeriode ? (periodeTren.deltas || []) : [];
                const deltaPcts = usePeriode ? (periodeTren.delta_pct || []) : [];

                new Chart(trenBulananCanvas, {
                    type: 'line',
                    data: {
                        labels,
                        datasets: [
                            {
                                label: 'Realisasi Periode',
                                data: values,
                                borderColor: '#527653',
                                backgroundColor: 'rgba(82, 118, 83, 0.15)',
                                fill: true,
                                tension: 0.35
                            },
                            {
                                label: 'Kumulatif (Periode Aktif)',
                                data: cumulative,
                                borderColor: '#1e382b',
                                borderDash: [5, 5],
                                spanGaps: false,
                                tension: 0.3
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', intersect: false },
                        plugins: {
                            legend: { position: 'top', labels: { padding: 14 } },
                            tooltip: {
                                callbacks: {
                                    afterBody: (items) => {
                                        if (!items.length || !deltas.length) return [];
                                        const idx = items[0].dataIndex;
                                        const diff = deltas[idx];
                                        if (diff === null || diff === undefined) {
                                            return ['Perubahan vs periode lalu: -'];
                                        }
                                        const sign = diff > 0 ? '+' : '';
                                        const pct = deltaPcts[idx];
                                        const pctText = (pct !== null && pct !== undefined) ? ` (${sign}${pct}%)` : '';
                                        return [`Perubahan vs periode lalu: ${sign}${Number(diff).toLocaleString('id-ID')}${pctText}`];
                                    }
                                }
                            }
                        },
                        scales: {
                            x: {
                                ticks: {
                                    autoSkip: true,
                                    maxRotation: 30
                                }
                            },
                            y: { beginAtZero: true }
                        }
                    }
                });
            }
        })();
    </script>
@endpush