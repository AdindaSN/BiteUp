@extends('layouts.app')

@section('title', 'Laporan Hasil Monitoring')

@section('content')
<div class="space-y-6">
    <!-- Header Halaman -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <p class="text-xs text-slate-500 mb-1">BiteUp / Laporan Hasil Monitoring</p>
            <h1 class="text-2xl font-bold text-slate-800">Laporan Hasil Monitoring Program</h1>
            <p class="text-sm text-slate-500 mt-1">
                Rekapitulasi target dan realisasi pelaksanaan program intervensi —
                <span class="font-semibold text-[#527653]">{{ $labelPeriode }}</span>
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('laporan-monitoring.export-pdf', ['tahun' => $tahunDipilih, 'bulan' => $bulanDipilih]) }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold shadow-sm transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <span>Unduh PDF</span>
            </a>

            <a href="{{ route('laporan-monitoring.export-excel', ['tahun' => $tahunDipilih, 'bulan' => $bulanDipilih]) }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#527653] hover:bg-[#416042] text-white text-xs font-semibold shadow-sm transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                </svg>
                <span>Unduh Excel</span>
            </a>
        </div>
    </div>

    <!-- Filter Periode (PBI-026) -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
        <form method="GET" action="{{ route('laporan-monitoring.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-4 items-end">
            <div class="sm:col-span-4">
                <label for="tahun" class="block text-xs font-semibold text-slate-600 mb-1.5">Tahun Periode</label>
                <select name="tahun" id="tahun" onchange="this.form.submit()"
                        class="w-full rounded-xl border-slate-300 text-sm focus:border-[#527653] focus:ring-[#527653]">
                    <option value="semua" {{ $tahunDipilih === 'semua' ? 'selected' : '' }}>Semua Tahun</option>
                    @foreach($daftarTahun as $tahun)
                        <option value="{{ $tahun }}" {{ (string) $tahunDipilih === (string) $tahun ? 'selected' : '' }}>
                            {{ $tahun }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-4">
                <label for="bulan" class="block text-xs font-semibold text-slate-600 mb-1.5">Bulan</label>
                <select name="bulan" id="bulan" onchange="this.form.submit()"
                        class="w-full rounded-xl border-slate-300 text-sm focus:border-[#527653] focus:ring-[#527653]">
                    <option value="" {{ $bulanDipilih === null ? 'selected' : '' }}>Semua Bulan</option>
                    @foreach($daftarBulan as $angka => $nama)
                        <option value="{{ $angka }}" {{ (int) $bulanDipilih === (int) $angka ? 'selected' : '' }}>
                            {{ $nama }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-4 flex items-center gap-2">
                <button type="submit"
                        class="flex-1 px-4 py-2.5 rounded-xl bg-[#527653] hover:bg-[#416042] text-white text-sm font-semibold transition">
                    Tampilkan
                </button>
                <a href="{{ route('laporan-monitoring.index') }}"
                   class="px-4 py-2.5 rounded-xl border border-slate-300 hover:bg-slate-50 text-slate-700 text-sm font-medium transition">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <!-- 4 Kartu Ringkasan Angka (PBI-027) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total Program</p>
            <p class="text-3xl font-bold text-slate-800 mt-2">{{ number_format($totalProgram, 0, ',', '.') }}</p>
            <p class="text-xs text-slate-500 mt-1">Program pada periode terpilih</p>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total Target Sasaran</p>
            <p class="text-3xl font-bold text-sky-700 mt-2">{{ number_format($totalTarget, 0, ',', '.') }}</p>
            <p class="text-xs text-slate-500 mt-1">Akumulasi target penerima</p>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total Realisasi</p>
            <p class="text-3xl font-bold text-[#527653] mt-2">{{ number_format($totalRealisasi, 0, ',', '.') }}</p>
            <p class="text-xs text-slate-500 mt-1">Realisasi tersalurkan</p>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Capaian Realisasi</p>
            <p class="text-3xl font-bold {{ $persentaseCapaian >= 80 ? 'text-emerald-600' : ($persentaseCapaian >= 50 ? 'text-amber-600' : 'text-rose-600') }} mt-2">
                {{ number_format($persentaseCapaian, 1, ',', '.') }}%
            </p>
            <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden mt-2">
                <div class="h-full rounded-full {{ $persentaseCapaian >= 80 ? 'bg-emerald-500' : ($persentaseCapaian >= 50 ? 'bg-amber-500' : 'bg-rose-500') }}"
                     style="width: {{ min($persentaseCapaian, 100) }}%"></div>
            </div>
        </div>
    </div>

    @if($rekapProgram->isEmpty())
        <!-- Empty State -->
        <div class="bg-white rounded-2xl border border-dashed border-slate-300 p-10 text-center">
            <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-3">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-6m4 6V7m4 10v-3M5 20h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
            </div>
            <h2 class="text-base font-semibold text-slate-800">Belum ada data monitoring</h2>
            <p class="text-sm text-slate-500 mt-1">
                Tidak ditemukan program maupun realisasi pada periode <span class="font-medium">{{ $labelPeriode }}</span>.
            </p>
            <a href="{{ route('laporan-monitoring.index', ['tahun' => 'semua']) }}"
               class="inline-flex items-center px-4 py-2 mt-4 rounded-xl bg-[#527653] hover:bg-[#416042] text-white text-sm font-medium transition">
                Lihat Semua Periode
            </a>
        </div>
    @else
        @if($totalRealisasi === 0)
            <div class="rounded-xl bg-amber-50 border border-amber-200 px-4 py-3 text-xs text-amber-800">
                Belum ada catatan realisasi yang diinput pada periode <strong>{{ $labelPeriode }}</strong>. Angka target sudah ditampilkan dan nilai realisasi akan otomatis terbarui setelah pencatatan realisasi dilakukan.
            </div>
        @endif

        <!-- 2 Grafik Realisasi Program (Chart.js) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
            <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
                <div class="mb-4">
                    <h2 class="text-base font-bold text-slate-800">Perbandingan Target vs Realisasi per Program</h2>
                    <p class="text-xs text-slate-500">Periode: {{ $labelPeriode }}</p>
                </div>
                <div class="relative h-72">
                    <canvas id="chartTargetRealisasi"></canvas>
                </div>
            </div>

            <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
                <div class="mb-4">
                    <h2 class="text-base font-bold text-slate-800">{{ $judulTren }}</h2>
                    <p class="text-xs text-slate-500">Total unit realisasi tercatat</p>
                </div>
                <div class="relative h-72">
                    <canvas id="chartTrenRealisasi"></canvas>
                </div>
            </div>
        </div>

        <!-- Tabel Rekapitulasi Hasil Monitoring -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-slate-800">Tabel Rekapitulasi Hasil Monitoring ({{ $labelPeriode }})</h2>
                    <p class="text-xs text-slate-500">Menampilkan {{ $totalProgram }} program</p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold">No</th>
                            <th class="px-4 py-3 text-left font-semibold">Nama Program</th>
                            <th class="px-4 py-3 text-left font-semibold">Jenis Bantuan</th>
                            <th class="px-4 py-3 text-left font-semibold">Wilayah</th>
                            <th class="px-4 py-3 text-left font-semibold">Jadwal</th>
                            <th class="px-4 py-3 text-right font-semibold">Target</th>
                            <th class="px-4 py-3 text-right font-semibold">Realisasi</th>
                            <th class="px-4 py-3 text-left font-semibold">Capaian</th>
                            <th class="px-4 py-3 text-center font-semibold">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach($rekapProgram as $index => $row)
                            @php
                                $statusLower = strtolower($row['status']);
                                $badgeClass = match (true) {
                                    str_contains($statusLower, 'selesai') => 'bg-emerald-100 text-emerald-700',
                                    str_contains($statusLower, 'aktif'), str_contains($statusLower, 'berjalan') => 'bg-sky-100 text-sky-700',
                                    str_contains($statusLower, 'tunda'), str_contains($statusLower, 'non') => 'bg-amber-100 text-amber-700',
                                    default => 'bg-slate-100 text-slate-700',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3 text-slate-500">{{ $index + 1 }}</td>
                                <td class="px-4 py-3 font-semibold text-slate-800">{{ $row['nama_program'] }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $row['jenis_bantuan'] }}</td>
                                <td class="px-4 py-3 text-slate-600">
                                    <div>{{ $row['wilayah'] }}</div>
                                    <div class="text-xs text-slate-400">{{ $row['provinsi'] }}</div>
                                </td>
                                <td class="px-4 py-3 text-slate-600 whitespace-nowrap">{{ $row['jadwal'] }}</td>
                                <td class="px-4 py-3 text-right font-medium text-slate-700">{{ number_format($row['target'], 0, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right font-semibold text-[#527653]">{{ number_format($row['realisasi'], 0, ',', '.') }}</td>
                                <td class="px-4 py-3 min-w-[130px]">
                                    <div class="flex items-center justify-between text-xs mb-1">
                                        <span class="font-semibold text-slate-700">{{ number_format($row['capaian'], 1, ',', '.') }}%</span>
                                    </div>
                                    <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden">
                                        <div class="h-full rounded-full {{ $row['capaian'] >= 80 ? 'bg-emerald-500' : ($row['capaian'] >= 50 ? 'bg-amber-500' : 'bg-rose-500') }}"
                                             style="width: {{ min($row['capaian'], 100) }}%"></div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-semibold {{ $badgeClass }}">
                                        {{ $row['status'] }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-slate-50 font-bold text-slate-800 border-t-2 border-slate-200">
                        <tr>
                            <td colspan="5" class="px-4 py-3 text-right">Total Keseluruhan</td>
                            <td class="px-4 py-3 text-right">{{ number_format($totalTarget, 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-right text-[#527653]">{{ number_format($totalRealisasi, 0, ',', '.') }}</td>
                            <td class="px-4 py-3">{{ number_format($persentaseCapaian, 1, ',', '.') }}%</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- Script Chart.js -->
        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const chartLabels = @json($chartLabels);
                const chartFullNames = @json($chartFullNames);
                const chartTarget = @json($chartTarget);
                const chartRealisasi = @json($chartRealisasi);

                const trendLabels = @json($trendLabels);
                const trendData = @json($trendData);
                const bulanDipilih = @json($bulanDipilih);

                const ctxBar = document.getElementById('chartTargetRealisasi');
                if (ctxBar) {
                    new Chart(ctxBar, {
                        type: 'bar',
                        data: {
                            labels: chartLabels,
                            datasets: [
                                {
                                    label: 'Target',
                                    data: chartTarget,
                                    backgroundColor: 'rgba(148, 163, 184, 0.7)',
                                    borderRadius: 6,
                                },
                                {
                                    label: 'Realisasi',
                                    data: chartRealisasi,
                                    backgroundColor: 'rgba(82, 118, 83, 0.9)',
                                    borderRadius: 6,
                                }
                            ]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: { position: 'top' },
                                tooltip: {
                                    callbacks: {
                                        title: function (items) {
                                            const idx = items[0].dataIndex;
                                            return chartFullNames[idx] || items[0].label;
                                        }
                                    }
                                }
                            },
                            scales: {
                                y: { beginAtZero: true }
                            }
                        }
                    });
                }

                const ctxTrend = document.getElementById('chartTrenRealisasi');
                if (ctxTrend) {
                    const barColors = trendLabels.map((_, idx) => {
                        if (bulanDipilih !== null && (idx + 1) === bulanDipilih) {
                            return 'rgba(22, 101, 52, 0.95)';
                        }
                        return 'rgba(82, 118, 83, 0.65)';
                    });

                    new Chart(ctxTrend, {
                        type: 'bar',
                        data: {
                            labels: trendLabels,
                            datasets: [
                                {
                                    label: 'Realisasi',
                                    data: trendData,
                                    backgroundColor: barColors,
                                    borderRadius: 6,
                                }
                            ]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: { display: false }
                            },
                            scales: {
                                y: { beginAtZero: true }
                            }
                        }
                    });
                }
            });
        </script>
    @endif
</div>
@endsection