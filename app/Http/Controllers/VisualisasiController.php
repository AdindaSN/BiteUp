<?php

namespace App\Http\Controllers;

use App\Models\DataIndikator;
use App\Models\Indikator;
use Illuminate\Http\Request;

class VisualisasiController extends Controller
{
    public function index()
    {
        $daftarTahun = DataIndikator::select('tahun')
            ->distinct()
            ->orderBy('tahun', 'desc')
            ->pluck('tahun');

        if ($daftarTahun->isEmpty()) {
            $daftarTahun = collect([2024]);
        }

        $daftarIndikator = Indikator::orderBy('id_indikator')->get();

        return view('visualisasi-prioritas.index', compact('daftarTahun', 'daftarIndikator'));
    }

    public function data(Request $request)
    {
        $tahun = $request->query('tahun');
        $idIndikator = $request->query('id_indikator');

        $query = DataIndikator::with(['wilayah', 'indikator']);

        if (!empty($tahun)) {
            $query->where('tahun', $tahun);
        }

        if (!empty($idIndikator)) {
            $query->where('id_indikator', $idIndikator);
        }

        $rows = $query->orderBy('id_wilayah')->get();

        $wilayahList = $rows->map(function ($row) {
            $skor = (float) ($row->nilai ?? 0);
            $kategori = $this->tentukanKategoriPrioritas($skor);

            $wilayah = $row->wilayah;
            $lat = $wilayah->latitude ?? $wilayah->lat ?? null;
            $lng = $wilayah->longitude ?? $wilayah->lng ?? null;

            return [
                'id_wilayah'   => $row->id_wilayah,
                'nama_wilayah' => $wilayah->kabupaten_kota ?? $wilayah->provinsi ?? 'Wilayah',
                'provinsi'     => $wilayah->provinsi ?? null,
                'skor'         => $skor,
                'kategori'     => $kategori,
                'lat'          => is_numeric($lat) ? (float) $lat : null,
                'lng'          => is_numeric($lng) ? (float) $lng : null,
                'geojson'      => $wilayah->geojson ?? null,
            ];
        })->values();

        return response()->json([
            'tahun'        => $tahun,
            'id_indikator' => $idIndikator,
            'wilayah'      => $wilayahList,
        ]);
    }

    public function detailWilayah(Request $request, $wilayahId)
    {
        $tahun = $request->query('tahun');
        $idIndikator = $request->query('id_indikator');

        $query = DataIndikator::with(['wilayah', 'indikator'])
            ->where('id_wilayah', $wilayahId);

        if (!empty($tahun)) {
            $query->where('tahun', $tahun);
        }

        $rows = $query->get();

        if ($rows->isEmpty()) {
            return response()->json([
                'message' => 'Data wilayah tidak ditemukan.',
            ], 404);
        }

        $firstRow = $rows->first();
        $wilayah = $firstRow->wilayah;

        $namaWilayah = $wilayah->kabupaten_kota
            ?? $wilayah->provinsi
            ?? 'Wilayah';

        if (!empty($wilayah?->provinsi) && !empty($wilayah?->kabupaten_kota)) {
            $namaWilayah = $wilayah->kabupaten_kota . ' - ' . $wilayah->provinsi;
        }

        $skorIkp = $this->ambilNilaiIndikator($rows, ['ikp', 'ketahanan pangan', 'indeks ketahanan pangan']);
        $prevalensiStunting = $this->ambilNilaiIndikator($rows, ['stunting', 'prevalensi stunting']);
        $jumlahPendudukRentan = $this->ambilNilaiIndikator($rows, ['rentan', 'penduduk rentan']);

        // Jika di tabel indikator belum ada indikator "rentan", aktifkan baris di bawah
        // jika ingin mengambil nilai dari indikator "miskin" / "persentase penduduk miskin" sementara:
        if ($jumlahPendudukRentan === null) {
            $jumlahPendudukRentan = $this->ambilNilaiIndikator($rows, ['miskin', 'persentase penduduk miskin']);
        }

        $rowAcuan = !empty($idIndikator)
            ? ($rows->firstWhere('id_indikator', $idIndikator) ?? $firstRow)
            : $firstRow;

        $skorAcuan = (float) ($rowAcuan->nilai ?? 0);
        $kategoriPrioritas = $this->tentukanKategoriPrioritas($skorAcuan);

        return response()->json([
            'id_wilayah'             => (int) $wilayahId,
            'tahun'                  => $tahun ?? $firstRow->tahun,
            'nama_wilayah'           => $namaWilayah,
            'provinsi'               => $wilayah->provinsi ?? null,
            'kategori_prioritas'     => $kategoriPrioritas,
            'skor_ikp'               => $skorIkp !== null ? (float) $skorIkp : '-',
            'prevalensi_stunting'    => $prevalensiStunting !== null ? (float) $prevalensiStunting : '-',
            'jumlah_penduduk_rentan' => $jumlahPendudukRentan !== null ? (float) $jumlahPendudukRentan : '-',
            'detail_url'             => url('/wilayah/' . $wilayahId),
        ]);
    }

    private function tentukanKategoriPrioritas(float $skor): string
    {
        if ($skor < 45.60) {
            return 'Sangat Prioritas';
        }

        if ($skor <= 53.42) {
            return 'Prioritas';
        }

        if ($skor <= 69.52) {
            return 'Cukup';
        }

        return 'Tidak Prioritas';
    }

    private function ambilNilaiIndikator($rows, array $keywords)
    {
        $match = $rows->first(function ($item) use ($keywords) {
            $namaIndikator = strtolower((string) ($item->indikator->nama_indikator ?? $item->indikator->nama ?? ''));
            $kodeIndikator = strtolower((string) ($item->indikator->kode_indikator ?? $item->indikator->kode ?? ''));

            foreach ($keywords as $keyword) {
                $needle = strtolower($keyword);
                if ($kodeIndikator === $needle || str_contains($namaIndikator, $needle)) {
                    return true;
                }
            }

            return false;
        });

        return $match ? $match->nilai : null;
    }
}