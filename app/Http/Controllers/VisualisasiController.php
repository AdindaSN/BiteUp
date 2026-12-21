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

            if ($skor < 45.60) {
                $kategori = 'Sangat Prioritas';
            } elseif ($skor <= 53.42) {
                $kategori = 'Prioritas';
            } elseif ($skor <= 69.52) {
                $kategori = 'Cukup';
            } else {
                $kategori = 'Tidak Prioritas';
            }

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
}