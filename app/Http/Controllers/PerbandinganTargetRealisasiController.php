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
            $wilayahNama = ($wAttrs['kabupaten_kota'] ?? null)
                ?: ($wAttrs['nama_wilayah'] ?? null)
                ?: ($wAttrs['nama'] ?? '-');

            return [
                'id_program' => $program->id_program,
                'nama_program' => $program->nama_program,
                'wilayah' => $wilayahNama,
                'target' => $target,
                'realisasi' => $realisasi,
            ];
        })->values();

        $totalProgram = $items->count();
        $totalTarget = (int) $items->sum('target');
        $totalRealisasi = (int) $items->sum('realisasi');

        return view('perbandingan-target-realisasi.index', [
            'items' => $items,
            'totalProgram' => $totalProgram,
            'totalTarget' => $totalTarget,
            'totalRealisasi' => $totalRealisasi,
            'daftarTahun' => $daftarTahun,
            'daftarBulan' => self::NAMA_BULAN,
            'daftarWilayah' => $daftarWilayah,
            'tahunDipilih' => $tahunDipilih,
            'bulanDipilih' => $bulanDipilih,
            'wilayahDipilih' => $wilayahDipilih,
        ]);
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