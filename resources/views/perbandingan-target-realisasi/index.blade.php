@extends('layouts.app')

@section('title', 'Monitoring Target vs Realisasi')
@section('breadcrumb', 'Monitoring Target vs Realisasi')

@section('content')
@php
    $itemsCollection = collect($items ?? []);
    $totalTargetNum = (int) ($totalTarget ?? 0);
    $totalRealisasiNum = (int) ($totalRealisasi ?? 0);

    // Hitung kekurangan target (defisit) & selisih
    $totalKekurangan = max(0, $totalTargetNum - $totalRealisasiNum);
    $totalSelisih = $totalRealisasiNum - $totalTargetNum;
    $persenTotal = $totalTargetNum > 0 ? round(($totalRealisasiNum / $totalTargetNum) * 100, 1) : 0;

    $namaBulanAktif = $bulanDipilih !== null
        ? ($daftarBulan[(int) $bulanDipilih] ?? 'Bulan ' . $bulanDipilih)
        : 'Semua Bulan';

    $labelWilayahAktif = 'Semua Wilayah';
    if ($wilayahDipilih !== 'semua') {
        $foundWilayah = collect($daftarWilayah ?? [])->firstWhere('id', (string) $wilayahDipilih);
        $labelWilayahAktif = $foundWilayah['label'] ?? (string) $wilayahDipilih;
    }

    $enrichedItems = $itemsCollection->map(function ($row) {
        $target = (int) ($row['target'] ?? 0);
        $realisasi = (int) ($row['realisasi'] ?? 0);
        $kekurangan = max(0, $target - $realisasi);
        $selisih = $realisasi - $target;
        $persen = $target > 0 ? round(($realisasi / $target) * 100, 1) : ($realisasi > 0 ? 100 : 0);

        if ($target > 0 && $realisasi >= $target) {
            $status = 'Tercapai';
            $statusClass = 'bg-emerald-50 text-emerald-700 border-emerald-200';
        } elseif ($realisasi === 0 && $target > 0) {
            $status = 'Kritis (0%)';
            $statusClass = 'bg-rose-50 text-rose-700 border-rose-200';
        } else {
            $status = 'Kurang Target';
            $statusClass = 'bg-amber-50 text-amber-700 border-amber-200';
        }

        return [
            'nama_program' => $row['nama_program'] ?? '-',
            'wilayah'      => $row['wilayah'] ?? '-',
            'target'       => $target,
            'realisasi'    => $realisasi,
            'kekurangan'   => $kekurangan,
            'selisih'      => $selisih,
            'persen'       => $persen,
            'status'       => $status,
            'status_class' => $statusClass,
        ];
    });

    $jumlahKritis = $enrichedItems->where('status', 'Kritis (0%)')->count();
    $jumlahKurang = $enrichedItems->where('status', 'Kurang Target')->count();
    $jumlahTercapai = $enrichedItems->where('status', 'Tercapai')->count();

    $chartLabels = $enrichedItems->pluck('nama_program')->values();
    $chartPersen = $enrichedItems->pluck('persen')->values();
    $chartKekurangan = $enrichedItems->pluck('kekurangan')->values();
@endphp

<div class="space-y-6">
    <!-- HEADER -->
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800 tracking-tight">
                Monitoring Target vs Realisasi (Gap &amp; Capaian)
            </h1>
            <p class="text-sm text-slate-500 mt-1">
                Analisis persentase pencapaian, kekurangan target, dan tren realisasi per wilayah &amp; periode (F-12).
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 text-xs">
            <span class="px-3 py-1.5 rounded-xl bg-rose-50 text-rose-700 border border-rose-200 font-semibold">
                Kritis: {{ $jumlahKritis }}
            </span>
            <span class="px-3 py-1.5 rounded-xl bg-amber-50 text-amber-700 border border-amber-200 font-semibold">
                Kurang: {{ $jumlahKurang }}
            </span>
            <span class="px-3 py-1.5 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200 font-semibold">
                Tercapai: {{ $jumlahTercapai }}
            </span>
        </div>
    </div>

    <!-- FILTER -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
        <form method="GET" action="{{ route('pimpinan.perbandingan-target-realisasi.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-4 items-end">
            <div class="sm:col-span-3">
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

            <div class="sm:col-span-3">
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

            <div class="sm:col-span-4">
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
            <div>
                Periode aktif:
                <span class="font-semibold text-slate-700">{{ $tahunDipilih === 'semua' ? 'Semua Tahun' : $tahunDipilih }}</span>
                ·
                <span class="font-semibold text-slate-700">{{ $namaBulanAktif }}</span>
                ·
                <span class="font-semibold text-slate-700">{{ $labelWilayahAktif }}</span>
            </div>
            @if($totalRealisasiNum === 0 && $totalTargetNum > 0)
                <span class="inline-flex items-center gap-1.5 text-amber-700 bg-amber-50 border border-amber-200 px-2.5 py-1 rounded-lg font-medium">
                    Realisasi masih 0 — seluruh target tercatat sebagai kekurangan
                </span>
            @endif
        </div>
    </div>

    <!-- KPI CARDS -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Persentase Capaian</p>
            <p class="text-3xl font-bold text-slate-800 mt-2">{{ number_format($persenTotal, 1, ',', '.') }}%</p>
            <p class="text-xs text-slate-500 mt-1">{{ $totalProgram }} program terpantau</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total Target</p>
            <p class="text-3xl font-bold text-sky-700 mt-2">{{ number_format($totalTargetNum, 0, ',', '.') }}</p>
            <p class="text-xs text-slate-500 mt-1">Sasaran periode terpilih</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total Realisasi</p>
            <p class="text-3xl font-bold text-[#527653] mt-2">{{ number_format($totalRealisasiNum, 0, ',', '.') }}</p>
            <p class="text-xs mt-1 font-medium {{ $totalSelisih >= 0 ? 'text-emerald-700' : 'text-slate-500' }}">
                Selisih: {{ $totalSelisih > 0 ? '+' : '' }}{{ number_format($totalSelisih, 0, ',', '.') }}
            </p>
        </div>
        <div class="bg-white rounded-2xl border border-rose-200/80 shadow-sm p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-rose-600">Kekurangan Target</p>
            <p class="text-3xl font-bold text-rose-700 mt-2">{{ number_format($totalKekurangan, 0, ',', '.') }}</p>
            <p class="text-xs text-rose-600/80 mt-1">Defisit menuju 100% target</p>
        </div>
    </div>

    <!-- GRAFIK TREN CAPAIAN & DEFISIT -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4">
            <div>
                <h2 class="text-base font-bold text-slate-800">Tren Persentase Capaian &amp; Kekurangan Target</h2>
                <p class="text-xs text-slate-500">Garis menunjukkan % capaian; batang menunjukkan sisa kekurangan target.</p>
            </div>
        </div>
        @if($enrichedItems->isEmpty())
            <div class="py-10 text-center text-sm text-slate-500">
                Tidak ada data untuk divisualisasikan.
            </div>
        @else
            <div class="h-72">
                <canvas id="trenCapaianChart"></canvas>
            </div>
        @endif
    </div>

    <!-- TABEL DIAGNOSIS GAP -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-sm font-bold text-slate-800">Rincian Kekurangan &amp; Capaian per Program</h2>
            <div class="flex items-center gap-2 text-xs">
                <button type="button" data-filter-status="all" class="status-filter-btn px-3 py-1.5 rounded-lg bg-slate-800 text-white font-semibold">
                    Semua
                </button>
                <button type="button" data-filter-status="gap" class="status-filter-btn px-3 py-1.5 rounded-lg bg-slate-100 text-slate-700 hover:bg-slate-200 font-semibold">
                    Ada Kekurangan
                </button>
                <button type="button" data-filter-status="done" class="status-filter-btn px-3 py-1.5 rounded-lg bg-slate-100 text-slate-700 hover:bg-slate-200 font-semibold">
                    Tercapai
                </button>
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
                        <th class="px-4 py-3 text-right">Kekurangan</th>
                        <th class="px-4 py-3 text-left min-w-[160px]">% Pencapaian</th>
                        <th class="px-4 py-3 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($enrichedItems as $i => $row)
                        @php
                            $isDone = $row['status'] === 'Tercapai';
                            $barWidth = min(100, max(0, $row['persen']));
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition" data-row-status="{{ $isDone ? 'done' : 'gap' }}">
                            <td class="px-4 py-3 text-slate-500">{{ $i + 1 }}</td>
                            <td class="px-4 py-3 font-semibold text-slate-800">{{ $row['nama_program'] }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $row['wilayah'] ?: '-' }}</td>
                            <td class="px-4 py-3 text-right font-medium text-sky-700">{{ number_format($row['target'], 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-right font-semibold text-[#527653]">{{ number_format($row['realisasi'], 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-right font-semibold {{ $row['kekurangan'] > 0 ? 'text-rose-700' : 'text-emerald-700' }}">
                                {{ number_format($row['kekurangan'], 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <div class="flex-1 h-2 bg-slate-100 rounded-full overflow-hidden">
                                        <div class="h-full {{ $isDone ? 'bg-emerald-600' : 'bg-amber-500' }} rounded-full" style="width: {{ $barWidth }}%"></div>
                                    </div>
                                    <span class="text-xs font-semibold text-slate-700 w-12 text-right">{{ number_format($row['persen'], 1, ',', '.') }}%</span>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border {{ $row['status_class'] }}">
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
                        <td class="px-4 py-3 text-right text-rose-700">{{ number_format($totalKekurangan, 0, ',', '.') }}</td>
                        <td class="px-4 py-3 text-left text-xs text-slate-700">{{ number_format($persenTotal, 1, ',', '.') }}%</td>
                        <td class="px-4 py-3"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

@if(!$enrichedItems->isEmpty())
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script>
        (function () {
            const canvas = document.getElementById('trenCapaianChart');
            if (!canvas || typeof Chart === 'undefined') return;

            new Chart(canvas, {
                type: 'bar',
                data: {
                    labels: @json($chartLabels),
                    datasets: [
                        {
                            type: 'line',
                            label: '% Pencapaian',
                            data: @json($chartPersen),
                            yAxisID: 'yPersen',
                            borderColor: '#133123',
                            backgroundColor: '#133123',
                            tension: 0.3,
                            borderWidth: 2.5,
                            pointRadius: 3
                        },
                        {
                            type: 'bar',
                            label: 'Kekurangan Target',
                            data: @json($chartKekurangan),
                            yAxisID: 'yNilai',
                            backgroundColor: 'rgba(225, 29, 72, 0.22)',
                            borderColor: 'rgba(225, 29, 72, 0.7)',
                            borderWidth: 1,
                            borderRadius: 6
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    scales: {
                        yPersen: {
                            type: 'linear',
                            position: 'left',
                            min: 0,
                            max: 100,
                            ticks: { callback: (v) => v + '%' }
                        },
                        yNilai: {
                            type: 'linear',
                            position: 'right',
                            beginAtZero: true,
                            grid: { drawOnChartArea: false },
                            ticks: { callback: (v) => Number(v).toLocaleString('id-ID') }
                        }
                    }
                }
            });
        })();
    </script>
@endif

<script>
    (function () {
        const buttons = document.querySelectorAll('.status-filter-btn');
        const rows = document.querySelectorAll('tbody tr[data-row-status]');

        buttons.forEach((btn) => {
            btn.addEventListener('click', () => {
                const targetStatus = btn.dataset.filterStatus;

                buttons.forEach((b) => {
                    b.className = 'status-filter-btn px-3 py-1.5 rounded-lg bg-slate-100 text-slate-700 hover:bg-slate-200 font-semibold';
                });
                btn.className = 'status-filter-btn px-3 py-1.5 rounded-lg bg-slate-800 text-white font-semibold';

                rows.forEach((tr) => {
                    const rowStatus = tr.dataset.rowStatus;
                    const show = targetStatus === 'all' || targetStatus === rowStatus;
                    tr.classList.toggle('hidden', !show);
                });
            });
        });
    })();
</script>
@endsection