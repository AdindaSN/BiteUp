<?php

namespace App\Http\Controllers;

use App\Exports\LaporanMonitoringExport;
use App\Models\Program;
use App\Models\RealisasiProgram;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class LaporanMonitoringController extends Controller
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
        [$daftarTahun, $tahunDipilih, $bulanDipilih, $labelPeriode] = $this->resolvePeriode($request);
        $rekap = $this->buildRekapMonitoring($tahunDipilih, $bulanDipilih);

        return view('laporan-monitoring.index', array_merge($rekap, [
            'daftarTahun' => $daftarTahun,
            'daftarBulan' => self::NAMA_BULAN,
            'tahunDipilih' => $tahunDipilih,
            'bulanDipilih' => $bulanDipilih,
            'labelPeriode' => $labelPeriode,
        ]));
    }

    public function exportPdf(Request $request)
    {
        [, $tahunDipilih, $bulanDipilih, $labelPeriode] = $this->resolvePeriode($request);
        $rekap = $this->buildRekapMonitoring($tahunDipilih, $bulanDipilih);

        $pdf = Pdf::loadView('laporan-monitoring.pdf', array_merge($rekap, [
            'labelPeriode' => $labelPeriode,
            'tanggalCetak' => now('Asia/Jakarta')->format('d/m/Y H:i') . ' WIB',
        ]))->setPaper('a4', 'landscape');

        return $pdf->download($this->buildNamaFile($tahunDipilih, $bulanDipilih, 'pdf'));
    }

    public function exportExcel(Request $request)
    {
        [, $tahunDipilih, $bulanDipilih, $labelPeriode] = $this->resolvePeriode($request);
        $rekap = $this->buildRekapMonitoring($tahunDipilih, $bulanDipilih);

        $export = new LaporanMonitoringExport(
            $rekap['rekapProgram'],
            $labelPeriode,
            $rekap['totalTarget'],
            $rekap['totalRealisasi'],
            $rekap['persentaseCapaian']
        );

        return $export->download($this->buildNamaFile($tahunDipilih, $bulanDipilih, 'xlsx'));
    }

    private function resolvePeriode(Request $request): array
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

        $labelPeriode = $this->buildLabelPeriode($tahunDipilih, $bulanDipilih);

        return [$daftarTahun, $tahunDipilih, $bulanDipilih, $labelPeriode];
    }

    private function buildNamaFile(string|int $tahunDipilih, ?int $bulanDipilih, string $ext): string
    {
        if ($tahunDipilih === 'semua' && $bulanDipilih === null) {
            $suffix = 'Semua_Periode';
        } elseif ($tahunDipilih === 'semua' && $bulanDipilih !== null) {
            $suffix = self::NAMA_BULAN[$bulanDipilih] . '_Semua_Tahun';
        } elseif ($bulanDipilih !== null) {
            $suffix = self::NAMA_BULAN[$bulanDipilih] . '_' . $tahunDipilih;
        } else {
            $suffix = (string) $tahunDipilih;
        }

        return 'Laporan_Monitoring_' . $suffix . '.' . $ext;
    }

    private function getDaftarTahun(): array
    {
        $years = collect();

        $programDates = Program::select(
            'tanggal_pelaksanaan',
            'tanggal_mulai',
            'tanggal_selesai',
            'created_at'
        )->get();

        foreach ($programDates as $program) {
            foreach ([$program->tanggal_pelaksanaan, $program->tanggal_mulai, $program->tanggal_selesai, $program->created_at] as $tgl) {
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

        $daftarTahun = $years
            ->filter(fn ($y) => $y >= 2000 && $y <= 2100)
            ->unique()
            ->sortDesc()
            ->values()
            ->all();

        return !empty($daftarTahun) ? $daftarTahun : [(int) date('Y')];
    }

    private function buildLabelPeriode(string|int $tahunDipilih, ?int $bulanDipilih): string
    {
        if ($tahunDipilih === 'semua' && $bulanDipilih === null) {
            return 'Semua Periode';
        }

        if ($tahunDipilih === 'semua' && $bulanDipilih !== null) {
            return 'Bulan ' . self::NAMA_BULAN[$bulanDipilih] . ' (Semua Tahun)';
        }

        if ($bulanDipilih !== null) {
            return self::NAMA_BULAN[$bulanDipilih] . ' ' . $tahunDipilih;
        }

        return 'Tahun ' . $tahunDipilih;
    }

    private function buildRekapMonitoring(string|int $tahunDipilih, ?int $bulanDipilih): array
    {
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
            'jenisBantuan',
            'programSasaran.kelompokSasaran',
            'programSasaran.realisasiProgram' => $filterRealisasiPeriode,
        ]);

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

                $q->orWhere(function ($sub) use ($tahunDipilih, $bulanDipilih) {
                    $sub->whereNull('tanggal_pelaksanaan')
                        ->whereNull('tanggal_mulai')
                        ->whereNull('tanggal_selesai')
                        ->whereNotNull('created_at');
                    if ($tahunDipilih !== 'semua') {
                        $sub->whereYear('created_at', $tahunDipilih);
                    }
                    if ($bulanDipilih !== null) {
                        $sub->whereMonth('created_at', $bulanDipilih);
                    }
                });

                $q->orWhereHas('programSasaran.realisasiProgram', $filterRealisasiPeriode);
            });
        }

        $programs = $query->orderByDesc('id_program')->get();

        $rekapProgram = $programs->map(function ($program) {
            $target = (int) $program->programSasaran->sum('target_jumlah');
            $realisasi = (int) $program->programSasaran->sum(
                fn ($ps) => (int) $ps->realisasiProgram->sum('jumlah_realisasi')
            );
            $capaian = $target > 0 ? round(($realisasi / $target) * 100, 1) : 0.0;

            $jbAttrs = $program->jenisBantuan ? $program->jenisBantuan->getAttributes() : [];
            $namaJenisBantuan = $jbAttrs['nama_jenis_bantuan']
                ?? $jbAttrs['nama_bantuan']
                ?? $jbAttrs['nama_jenis']
                ?? $jbAttrs['nama']
                ?? '-';

            $wilayahAttrs = $program->wilayah ? $program->wilayah->getAttributes() : [];
            $namaWilayah = ($wilayahAttrs['kabupaten_kota'] ?? null) ?: ($wilayahAttrs['nama_wilayah'] ?? null) ?: ($wilayahAttrs['kab_kota'] ?? null) ?: ($wilayahAttrs['nama_kabupaten'] ?? null) ?: ($wilayahAttrs['nama'] ?? null) ?: '-';
            $provinsi = $wilayahAttrs['provinsi'] ?? '-';

            if ($program->tanggal_mulai && $program->tanggal_selesai) {
                $jadwal = $program->tanggal_mulai->format('d M Y') . ' – ' . $program->tanggal_selesai->format('d M Y');
            } elseif ($program->tanggal_pelaksanaan) {
                $jadwal = $program->tanggal_pelaksanaan->format('d M Y');
            } elseif ($program->created_at) {
                $jadwal = $program->created_at->format('d M Y');
            } else {
                $jadwal = '-';
            }

            return [
                'id_program' => $program->id_program,
                'nama_program' => $program->nama_program,
                'nama_program_pendek' => Str::limit($program->nama_program, 22),
                'jenis_bantuan' => $namaJenisBantuan,
                'wilayah' => $namaWilayah,
                'provinsi' => $provinsi,
                'jadwal' => $jadwal,
                'target' => $target,
                'realisasi' => $realisasi,
                'capaian' => $capaian,
                'status' => $program->status ?? 'Aktif',
            ];
        })->values();

        $totalProgram = $rekapProgram->count();
        $totalTarget = (int) $rekapProgram->sum('target');
        $totalRealisasi = (int) $rekapProgram->sum('realisasi');
        $persentaseCapaian = $totalTarget > 0 ? round(($totalRealisasi / $totalTarget) * 100, 1) : 0.0;

        if ($tahunDipilih === 'semua') {
            $trendRows = RealisasiProgram::orderBy('tanggal')->get();
            $groupedByYear = $trendRows->groupBy(fn ($item) => (int) Carbon::parse($item->tanggal)->year);
            $sortedYears = collect($this->getDaftarTahun())->sort()->values();

            $trendLabels = $sortedYears->map(fn ($y) => (string) $y)->all();
            $trendData = $sortedYears->map(
                fn ($y) => (int) ($groupedByYear->get($y)?->sum('jumlah_realisasi') ?? 0)
            )->all();
            $judulTren = 'Tren Realisasi per Tahun';
        } else {
            $trendRows = RealisasiProgram::whereYear('tanggal', $tahunDipilih)->get();
            $groupedByMonth = $trendRows->groupBy(fn ($item) => (int) Carbon::parse($item->tanggal)->month);

            $trendLabels = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            $trendData = [];
            for ($m = 1; $m <= 12; $m++) {
                $trendData[] = (int) ($groupedByMonth->get($m)?->sum('jumlah_realisasi') ?? 0);
            }
            $judulTren = 'Tren Realisasi Bulanan (' . $tahunDipilih . ')';
        }

        return [
            'rekapProgram' => $rekapProgram,
            'totalProgram' => $totalProgram,
            'totalTarget' => $totalTarget,
            'totalRealisasi' => $totalRealisasi,
            'persentaseCapaian' => $persentaseCapaian,
            'chartLabels' => $rekapProgram->pluck('nama_program_pendek')->all(),
            'chartFullNames' => $rekapProgram->pluck('nama_program')->all(),
            'chartTarget' => $rekapProgram->pluck('target')->all(),
            'chartRealisasi' => $rekapProgram->pluck('realisasi')->all(),
            'trendLabels' => $trendLabels,
            'trendData' => $trendData,
            'judulTren' => $judulTren,
        ];
    }
}