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

        // 4. Tren Bulanan Realisasi (line/area chart pendukung)
        $trenBulanan = $this->buildTrenBulanan($programs, $tahunDipilih);

        // Insight singkat otomatis untuk pimpinan
        $insight = $this->buildInsight($items, $topDeficits, $statusCounts, $ringkasanCapaian);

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
            'insight' => $insight,
            'daftarTahun' => $daftarTahun,
            'daftarBulan' => self::NAMA_BULAN,
            'daftarWilayah' => $daftarWilayah,
            'tahunDipilih' => $tahunDipilih,
            'bulanDipilih' => $bulanDipilih,
            'wilayahDipilih' => $wilayahDipilih,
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

    private function buildTrenBulanan($programs, int|string $tahunDipilih): array
    {
        $realisasiPerBulan = array_fill(1, 12, 0);

        foreach ($programs as $program) {
            foreach ($program->programSasaran as $ps) {
                foreach ($ps->realisasiProgram as $realisasi) {
                    if (!$realisasi->tanggal) {
                        continue;
                    }
                    $tgl = Carbon::parse($realisasi->tanggal);
                    if ($tahunDipilih !== 'semua' && (int) $tgl->year !== (int) $tahunDipilih) {
                        continue;
                    }
                    $bulan = (int) $tgl->month;
                    $realisasiPerBulan[$bulan] += (int) $realisasi->jumlah_realisasi;
                }
            }
        }

        $kumulatif = 0;
        $kumulatifSeries = [];
        foreach (range(1, 12) as $bulan) {
            $kumulatif += $realisasiPerBulan[$bulan];
            $kumulatifSeries[] = $kumulatif;
        }

        return [
            'labels' => array_values(self::NAMA_BULAN),
            'bulanan' => array_values($realisasiPerBulan),
            'kumulatif' => $kumulatifSeries,
        ];
    }

    private function buildInsight($items, $topDeficits, array $statusCounts, array $ringkasanCapaian): string
    {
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