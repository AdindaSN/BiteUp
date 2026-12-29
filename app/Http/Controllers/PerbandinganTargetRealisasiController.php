<?php

namespace App\Http\Controllers;

use App\Models\Program;
use App\Models\RealisasiProgram;
use App\Models\Wilayah;
use Carbon\Carbon;
use Illuminate\Http\Request;

class PerbandinganTargetRealisasiController extends Controller
{
    private const NAMA_BULAN = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    public function index(Request $request)
    {
        $daftarTahun = $this->getDaftarTahun();
        $tahunInput = $request->input('tahun');
        if ($tahunInput === 'semua') {
            $tahunDipilih = 'semua';
        } elseif ($tahunInput !== null && $tahunInput !== '' && ctype_digit((string) $tahunInput)) {
            $tahunAngka = (int) $tahunInput;
            $tahunDipilih = ($tahunAngka >= 2000 && $tahunAngka <= 2100) ? $tahunAngka : $daftarTahun[0];
        } else {
            $tahunDipilih = $daftarTahun[0];
        }

        $bulanInput = $request->input('bulan');
        $bulanDipilih = null;
        if ($bulanInput !== null && $bulanInput !== '' && ctype_digit((string) $bulanInput)) {
            $bulanAngka = (int) $bulanInput;
            if ($bulanAngka >= 1 && $bulanAngka <= 12) {
                $bulanDipilih = $bulanAngka;
            }
        }

        $granularityInput = $request->input('granularity', 'monthly');
        $granularityDipilih = in_array($granularityInput, ['monthly', 'quarterly'], true)
            ? $granularityInput
            : 'monthly';

        $wilayahRows = Wilayah::orderBy('provinsi')->orderBy('kabupaten_kota')->get();
        $daftarWilayah = $wilayahRows->map(function ($w) {
            $attrs = $w->getAttributes();
            $nama = ($attrs['kabupaten_kota'] ?? null)
                ?: ($attrs['nama_wilayah'] ?? null)
                ?: ($attrs['nama'] ?? ('Wilayah #' . $w->getKey()));
            $prov = $attrs['provinsi'] ?? null;

            return [
                'id' => (string) $w->getKey(),
                'label' => $prov ? ($nama . ' (' . $prov . ')') : $nama,
            ];
        })->values();

        $wilayahInput = $request->input('wilayah');
        $validIds = $daftarWilayah->pluck('id')->all();
        $wilayahDipilih = ($wilayahInput !== null && $wilayahInput !== '' && in_array((string) $wilayahInput, $validIds, true))
            ? (string) $wilayahInput
            : 'semua';

        $filterRealisasiPeriode = function ($q) use ($tahunDipilih, $bulanDipilih) {
            if ($tahunDipilih !== 'semua') {
                $q->whereYear('tanggal', $tahunDipilih);
            }
            if ($bulanDipilih !== null) {
                $q->whereMonth('tanggal', $bulanDipilih);
            }
        };

        $query = Program::with([
            'wilayah',
            'programSasaran.kelompokSasaran',
            'programSasaran.realisasiProgram' => $filterRealisasiPeriode,
        ]);

        if ($wilayahDipilih !== 'semua') {
            $query->where(function ($q) use ($wilayahDipilih) {
                $q->where('id_wilayah', $wilayahDipilih)
                    ->orWhereHas('programSasaran.kelompokSasaran', function ($sub) use ($wilayahDipilih) {
                        $sub->where('id_wilayah', $wilayahDipilih);
                    });
            });
        }

        if ($tahunDipilih !== 'semua' || $bulanDipilih !== null) {
            $query->where(function ($q) use ($tahunDipilih, $bulanDipilih, $filterRealisasiPeriode) {
                foreach (['tanggal_pelaksanaan', 'tanggal_mulai', 'tanggal_selesai'] as $kolom) {
                    $q->orWhere(function ($sub) use ($kolom, $tahunDipilih, $bulanDipilih) {
                        $sub->whereNotNull($kolom);
                        if ($tahunDipilih !== 'semua') {
                            $sub->whereYear($kolom, $tahunDipilih);
                        }
                        if ($bulanDipilih !== null) {
                            $sub->whereMonth($kolom, $bulanDipilih);
                        }
                    });
                }
                $q->orWhereHas('programSasaran.realisasiProgram', $filterRealisasiPeriode);
            });
        }

        $programs = $query->orderByDesc('id_program')->get();

        $items = $programs->map(function ($program) {
            $target = (int) $program->programSasaran->sum('target_jumlah');
            $realisasi = (int) $program->programSasaran->sum(
                fn ($ps) => (int) $ps->realisasiProgram->sum('jumlah_realisasi')
            );

            $wAttrs = $program->wilayah ? $program->wilayah->getAttributes() : [];
            $wilayahRaw = ($wAttrs['kabupaten_kota'] ?? null)
                ?: ($wAttrs['nama_wilayah'] ?? null)
                ?: ($wAttrs['nama'] ?? null);
            $wilayahNama = ($wilayahRaw !== null && trim((string) $wilayahRaw) !== '' && trim((string) $wilayahRaw) !== '-')
                ? (string) $wilayahRaw
                : 'Belum Terpetakan';

            $capaian = $this->hitungCapaian($target, $realisasi);

            return [
                'id_program' => $program->id_program,
                'nama_program' => $program->nama_program,
                'wilayah' => $wilayahNama,
                'target' => $target,
                'realisasi' => $realisasi,
                'selisih' => $capaian['selisih'],
                'selisih_label' => $this->formatSelisih($capaian['selisih']),
                'persentase' => $capaian['persentase'],
                'persentase_label' => $capaian['persentase'] !== null
                    ? number_format($capaian['persentase'], 1, ',', '.') . '%'
                    : '-',
                'progress_width' => $capaian['persentase'] !== null
                    ? min(100, max(0, $capaian['persentase']))
                    : 0,
                'status' => $capaian['status'],
                'status_code' => $capaian['status_code'],
                'badge_class' => $capaian['badge_class'],
                'catatan_capaian' => $capaian['catatan'],
            ];
        })->values();

        // Filter opsional untuk program terpilih (AC PBI-036)
        $programDipilihInput = $request->input('program_id');
        $programDipilihId = ($programDipilihInput !== null && ctype_digit((string) $programDipilihInput))
            ? (int) $programDipilihInput
            : null;

        $selectedProgram = $programDipilihId !== null
            ? $items->firstWhere('id_program', $programDipilihId)
            : null;

        // Ringkasan agregat + guard pembagi nol
        $totalProgram = $items->count();
        $totalTarget = (int) $items->sum('target');
        $totalRealisasi = (int) $items->sum('realisasi');
        $ringkasanCapaian = $this->hitungCapaian($totalTarget, $totalRealisasi);

        // 1. Top Deficit (horizontal bar chart)
        $topDeficits = $items
            ->filter(fn ($row) => $row['selisih'] < 0)
            ->sortBy('selisih')
            ->take(5)
            ->map(fn ($row) => [
                'id_program' => $row['id_program'],
                'nama_program' => $row['nama_program'],
                'wilayah' => $row['wilayah'],
                'defisit' => abs($row['selisih']),
                'selisih' => $row['selisih'],
                'persentase' => $row['persentase'],
                'status' => $row['status'],
            ])
            ->values();

        // 2. Distribusi Status (doughnut / stacked bar chart)
        $statusCounts = [
            'tercapai' => $items->where('status_code', 'tercapai')->count(),
            'mendekati' => $items->where('status_code', 'mendekati')->count(),
            'kurang_target' => $items->where('status_code', 'kurang_target')->count(),
            'belum_ada_target' => $items->where('status_code', 'belum_ada_target')->count(),
        ];

        $statusDistribution = [
            'labels' => ['Tercapai', 'Mendekati', 'Kurang Target', 'Belum Ada Target'],
            'counts' => array_values($statusCounts),
            'colors' => ['#16a34a', '#d97706', '#dc2626', '#64748b'],
        ];

        // 3. Perbandingan per Wilayah (grouped bar chart)
        $wilayahChart = $items
            ->groupBy('wilayah')
            ->map(function ($rows, $wilayah) {
                $t = (int) $rows->sum('target');
                $r = (int) $rows->sum('realisasi');
                $cap = $this->hitungCapaian($t, $r);

                return [
                    'wilayah' => $wilayah,
                    'target' => $t,
                    'realisasi' => $r,
                    'selisih' => $cap['selisih'],
                    'persentase' => $cap['persentase'],
                ];
            })
            ->sortByDesc('target')
            ->take(8)
            ->values();

        // 4. Tren Bulanan (kompatibilitas PBI-036) + Tren Periode (PBI-037/038)
        $trenBulanan = $this->buildTrenBulanan($programs, $tahunDipilih, $programDipilihId);
        $periodeTren = $this->buildPeriodeTren(
            $programs,
            $tahunDipilih,
            $granularityDipilih,
            $programDipilihId
        );

        // Metadata sinkronisasi data realisasi (AC PBI-037)
        $syncMeta = $this->buildSyncMeta($programs, $periodeTren, $programDipilihId);

        // Deteksi sinyal anomali & stagnasi/plateau (pondasi PBI-038)
        $anomaliSignals = $this->detectPeriodeAnomali($periodeTren, $ringkasanCapaian['selisih']);

        // Insight singkat otomatis untuk pimpinan / petugas
        $insight = $this->buildInsight(
            $items,
            $topDeficits,
            $statusCounts,
            $ringkasanCapaian,
            $anomaliSignals
        );

        return view('perbandingan-target-realisasi.index', [
            'items' => $items,
            'totalProgram' => $totalProgram,
            'totalTarget' => $totalTarget,
            'totalRealisasi' => $totalRealisasi,
            'totalSelisih' => $ringkasanCapaian['selisih'],
            'totalSelisihLabel' => $this->formatSelisih($ringkasanCapaian['selisih']),
            'persentaseKeseluruhan' => $ringkasanCapaian['persentase'],
            'persentaseKeseluruhanLabel' => $ringkasanCapaian['persentase'] !== null
                ? number_format($ringkasanCapaian['persentase'], 1, ',', '.') . '%'
                : '-',
            'statusKeseluruhan' => $ringkasanCapaian['status'],
            'badgeKeseluruhan' => $ringkasanCapaian['badge_class'],
            'programDipilihId' => $programDipilihId,
            'selectedProgram' => $selectedProgram,
            'topDeficits' => $topDeficits,
            'statusDistribution' => $statusDistribution,
            'wilayahChart' => $wilayahChart,
            'trenBulanan' => $trenBulanan,
            'periodeTren' => $periodeTren,
            'syncMeta' => $syncMeta,
            'anomaliSignals' => $anomaliSignals,
            'insight' => $insight,
            'daftarTahun' => $daftarTahun,
            'daftarBulan' => self::NAMA_BULAN,
            'daftarWilayah' => $daftarWilayah,
            'tahunDipilih' => $tahunDipilih,
            'bulanDipilih' => $bulanDipilih,
            'wilayahDipilih' => $wilayahDipilih,
            'granularityDipilih' => $granularityDipilih,
        ]);
    }

    private function hitungCapaian(int|float $target, int|float $realisasi): array
    {
        $selisih = $realisasi - $target;

        if ($target <= 0) {
            $catatan = $realisasi > 0
                ? 'Realisasi tercatat tanpa target (hindari pembagian nol)'
                : 'Target dan realisasi masih 0';

            return [
                'selisih' => $selisih,
                'persentase' => null,
                'status' => 'Belum Ada Target',
                'status_code' => 'belum_ada_target',
                'badge_class' => 'secondary',
                'catatan' => $catatan,
            ];
        }

        $persentase = round(($realisasi / $target) * 100, 1);

        if ($realisasi >= $target) {
            return [
                'selisih' => $selisih,
                'persentase' => $persentase,
                'status' => 'Tercapai',
                'status_code' => 'tercapai',
                'badge_class' => 'success',
                'catatan' => $selisih > 0 ? 'Melampaui target' : 'Sesuai target',
            ];
        }

        if ($persentase >= 50) {
            return [
                'selisih' => $selisih,
                'persentase' => $persentase,
                'status' => 'Mendekati',
                'status_code' => 'mendekati',
                'badge_class' => 'warning',
                'catatan' => 'Pencapaian menengah, perlu percepatan',
            ];
        }

        return [
            'selisih' => $selisih,
            'persentase' => $persentase,
            'status' => 'Kurang Target',
            'status_code' => 'kurang_target',
            'badge_class' => 'danger',
            'catatan' => 'Defisit signifikan, perlu intervensi',
        ];
    }

    private function formatSelisih(int|float $selisih): string
    {
        if ($selisih > 0) {
            return '+' . number_format($selisih, 0, ',', '.');
        }

        return number_format($selisih, 0, ',', '.');
    }

    private function collectRealisasiRows($programs, ?int $programDipilihId = null)
    {
        $rows = collect();

        foreach ($programs as $program) {
            if ($programDipilihId !== null && (int) $program->id_program !== $programDipilihId) {
                continue;
            }
            foreach ($program->programSasaran as $ps) {
                foreach ($ps->realisasiProgram as $realisasi) {
                    $rows->push($realisasi);
                }
            }
        }

        return $rows;
    }

    private function buildTrenBulanan($programs, int|string $tahunDipilih, ?int $programDipilihId = null): array
    {
        $realisasiPerBulan = array_fill(1, 12, 0);
        $hasDataPerBulan = array_fill(1, 12, false);
        $lastActiveMonth = 0;

        foreach ($this->collectRealisasiRows($programs, $programDipilihId) as $realisasi) {
            if (!$realisasi->tanggal) {
                continue;
            }
            $tgl = Carbon::parse($realisasi->tanggal);
            if ($tahunDipilih !== 'semua' && (int) $tgl->year !== (int) $tahunDipilih) {
                continue;
            }
            $bulan = (int) $tgl->month;
            $nilai = (int) $realisasi->jumlah_realisasi;
            $realisasiPerBulan[$bulan] += $nilai;
            $hasDataPerBulan[$bulan] = true;
            if ($bulan > $lastActiveMonth) {
                $lastActiveMonth = $bulan;
            }
        }

        $kumulatif = 0;
        $kumulatifSeries = [];
        foreach (range(1, 12) as $bulan) {
            $kumulatif += $realisasiPerBulan[$bulan];
            $kumulatifSeries[] = ($lastActiveMonth > 0 && $bulan <= $lastActiveMonth)
                ? $kumulatif
                : null;
        }

        return [
            'labels' => array_values(self::NAMA_BULAN),
            'bulanan' => array_values($realisasiPerBulan),
            'kumulatif' => $kumulatifSeries,
            'last_active_month' => $lastActiveMonth,
        ];
    }

    private function buildPeriodeTren(
        $programs,
        int|string $tahunDipilih,
        string $granularity,
        ?int $programDipilihId = null
    ): array {
        $rows = $this->collectRealisasiRows($programs, $programDipilihId)
            ->filter(function ($realisasi) use ($tahunDipilih) {
                if (!$realisasi->tanggal) {
                    return false;
                }
                if ($tahunDipilih === 'semua') {
                    return true;
                }
                return (int) Carbon::parse($realisasi->tanggal)->year === (int) $tahunDipilih;
            });

        if ($granularity === 'quarterly') {
            $buckets = [];
            foreach (range(1, 4) as $q) {
                $key = sprintf('%02d', $q);
                $buckets[$key] = [
                    'key' => $key,
                    'label' => $tahunDipilih === 'semua' ? "Q{$q} (Semua Tahun)" : "Q{$q} {$tahunDipilih}",
                    'nilai' => 0,
                    'count' => 0,
                ];
            }

            foreach ($rows as $row) {
                $tgl = Carbon::parse($row->tanggal);
                $q = (int) $tgl->quarter;
                $key = $tahunDipilih === 'semua'
                    ? sprintf('%04d-Q%d', (int) $tgl->year, $q)
                    : sprintf('%02d', $q);

                if (!isset($buckets[$key])) {
                    $buckets[$key] = [
                        'key' => $key,
                        'label' => sprintf('Q%d %d', $q, (int) $tgl->year),
                        'nilai' => 0,
                        'count' => 0,
                    ];
                }
                $buckets[$key]['nilai'] += (int) $row->jumlah_realisasi;
                $buckets[$key]['count']++;
            }

            ksort($buckets);
        } else {
            $buckets = [];
            if ($tahunDipilih !== 'semua') {
                foreach (self::NAMA_BULAN as $bulan => $nama) {
                    $key = sprintf('%02d', $bulan);
                    $buckets[$key] = [
                        'key' => $key,
                        'label' => $nama,
                        'nilai' => 0,
                        'count' => 0,
                    ];
                }
            }

            foreach ($rows as $row) {
                $tgl = Carbon::parse($row->tanggal);
                $bulan = (int) $tgl->month;
                $key = $tahunDipilih === 'semua'
                    ? sprintf('%04d-%02d', (int) $tgl->year, $bulan)
                    : sprintf('%02d', $bulan);

                if (!isset($buckets[$key])) {
                    $buckets[$key] = [
                        'key' => $key,
                        'label' => (self::NAMA_BULAN[$bulan] ?? $bulan) . ' ' . (int) $tgl->year,
                        'nilai' => 0,
                        'count' => 0,
                    ];
                }
                $buckets[$key]['nilai'] += (int) $row->jumlah_realisasi;
                $buckets[$key]['count']++;
            }

            ksort($buckets);
        }

        $labels = [];
        $values = [];
        $cumulative = [];
        $deltas = [];
        $deltaPcts = [];
        $counts = [];

        $running = 0;
        $prevValue = null;
        $lastActiveIndex = -1;
        $idx = 0;

        foreach ($buckets as $bucket) {
            $nilai = (int) $bucket['nilai'];
            $count = (int) $bucket['count'];

            $labels[] = $bucket['label'];
            $values[] = $nilai;
            $counts[] = $count;

            if ($count > 0) {
                $running += $nilai;
                $cumulative[] = $running;
                $lastActiveIndex = $idx;
            } else {
                $cumulative[] = null;
            }

            if ($prevValue === null || $prevValue === 0) {
                $deltas[] = null;
                $deltaPcts[] = null;
            } else {
                $diff = $nilai - $prevValue;
                $deltas[] = $diff;
                $deltaPcts[] = round(($diff / abs($prevValue)) * 100, 1);
            }

            $prevValue = $nilai;
            $idx++;
        }

        if ($lastActiveIndex >= 0) {
            for ($i = $lastActiveIndex + 1; $i < count($cumulative); $i++) {
                $cumulative[$i] = null;
            }
        }

        return [
            'granularity' => $granularity,
            'labels' => $labels,
            'values' => $values,
            'cumulative' => $cumulative,
            'deltas' => $deltas,
            'delta_pct' => $deltaPcts,
            'counts' => $counts,
            'active_periods_count' => collect($counts)->filter(fn ($c) => $c > 0)->count(),
        ];
    }

    private function buildSyncMeta($programs, array $periodeTren, ?int $programDipilihId = null): array
    {
        $rows = $this->collectRealisasiRows($programs, $programDipilihId);

        $latestUpdated = $rows
            ->map(function ($row) {
                $ts = $row->updated_at ?? $row->created_at ?? null;
                return $ts ? Carbon::parse($ts) : null;
            })
            ->filter()
            ->sortByDesc(fn (Carbon $dt) => $dt->timestamp)
            ->first();

        return [
            'total_records' => $rows->count(),
            'active_periods_count' => $periodeTren['active_periods_count'] ?? 0,
            'last_updated_at' => $latestUpdated
                ? $latestUpdated->timezone(config('app.timezone', 'Asia/Jakarta'))->format('d M Y H:i')
                : '-',
        ];
    }

    private function detectPeriodeAnomali(array $periodeTren, int|float $totalSelisih): array
    {
        $signals = [];
        $labels = $periodeTren['labels'] ?? [];
        $values = $periodeTren['values'] ?? [];
        $counts = $periodeTren['counts'] ?? [];
        $deltaPcts = $periodeTren['delta_pct'] ?? [];

        $countAll = count($values);
        for ($i = 1; $i < $countAll; $i++) {
            if (($counts[$i] ?? 0) === 0 && ($counts[$i - 1] ?? 0) === 0) {
                continue;
            }

            $pct = $deltaPcts[$i] ?? null;
            if ($pct !== null && $pct <= -50) {
                $signals[] = [
                    'type' => 'drop',
                    'label' => $labels[$i] ?? ('Periode ' . ($i + 1)),
                    'message' => "Penurunan tajam {$pct}% dibanding periode sebelumnya",
                ];
            } elseif ($pct !== null && $pct >= 100) {
                $signals[] = [
                    'type' => 'spike',
                    'label' => $labels[$i] ?? ('Periode ' . ($i + 1)),
                    'message' => "Lonjakan signifikan +{$pct}% dibanding periode sebelumnya",
                ];
            }

            // Plateau: realisasi sama/stagnan saat masih defisit agregat
            if ($totalSelisih < 0 && ($counts[$i] ?? 0) > 0 && ($values[$i] ?? 0) === ($values[$i - 1] ?? 0)) {
                $signals[] = [
                    'type' => 'plateau',
                    'label' => $labels[$i] ?? ('Periode ' . ($i + 1)),
                    'message' => 'Realisasi stagnan (plateau) saat masih terdapat defisit target',
                ];
            }
        }

        return $signals;
    }

    private function buildInsight(
        $items,
        $topDeficits,
        array $statusCounts,
        array $ringkasanCapaian,
        array $anomaliSignals = []
    ): string {
        if ($items->isEmpty()) {
            return 'Belum ada data program yang sesuai dengan filter aktif.';
        }

        $parts = [];
        if ($topDeficits->isNotEmpty()) {
            $terparah = $topDeficits->first();
            $parts[] = sprintf(
                'Defisit terbesar pada %s (selisih %s)',
                $terparah['nama_program'],
                $this->formatSelisih($terparah['selisih'])
            );
        }

        if ($statusCounts['belum_ada_target'] > 0) {
            $parts[] = $statusCounts['belum_ada_target'] . ' program belum memiliki target';
        }

        if ($ringkasanCapaian['persentase'] !== null) {
            $parts[] = 'capaian agregat ' . number_format($ringkasanCapaian['persentase'], 1, ',', '.') . '%';
        }

        $plateauCount = collect($anomaliSignals)->where('type', 'plateau')->count();
        if ($plateauCount > 0) {
            $parts[] = $plateauCount . ' sinyal plateau terdeteksi';
        }

        return implode(' · ', $parts) . '.';
    }

    private function getDaftarTahun(): array
    {
        $years = collect();

        foreach (Program::select('tanggal_pelaksanaan', 'tanggal_mulai', 'tanggal_selesai', 'created_at')->get() as $p) {
            foreach ([$p->tanggal_pelaksanaan, $p->tanggal_mulai, $p->tanggal_selesai, $p->created_at] as $tgl) {
                if ($tgl) {
                    $years->push((int) Carbon::parse($tgl)->year);
                }
            }
        }

        foreach (RealisasiProgram::pluck('tanggal') as $tgl) {
            if ($tgl) {
                $years->push((int) Carbon::parse($tgl)->year);
            }
        }

        $daftar = $years->filter(fn ($y) => $y >= 2000 && $y <= 2100)->unique()->sortDesc()->values()->all();

        return !empty($daftar) ? $daftar : [(int) date('Y')];
    }
}