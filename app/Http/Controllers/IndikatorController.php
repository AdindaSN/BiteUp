<?php

namespace App\Http\Controllers;

use App\Models\Indikator;
use Illuminate\Http\Request;

class IndikatorController extends Controller
{
    public function index(Request $request)
    {
        $query = Indikator::withCount('dataIndikator');

        if ($request->filled('cari')) {
            $cari = trim((string) $request->cari);
            $query->where(function ($q) use ($cari) {
                $q->where('nama_indikator', 'like', "%{$cari}%")
                  ->orWhere('kode', 'like', "%{$cari}%");
            });
        }

        if ($request->filled('dimensi')) {
            $query->where('dimensi', $request->dimensi);
        }

        if ($request->filled('status')) {
            if ($request->status === 'aktif') {
                $query->where('status_aktif', true);
            } elseif ($request->status === 'nonaktif') {
                $query->where('status_aktif', false);
            }
        }

        $indikator = $query->orderBy('kode', 'asc')
            ->paginate(15)
            ->withQueryString();

        $standarDimensi = [
            'Ketersediaan Pangan',
            'Keterjangkauan Pangan',
            'Pemanfaatan Pangan',
            'Komposit FSVA',
        ];
        $dimensiDb = Indikator::whereNotNull('dimensi')
            ->where('dimensi', '!=', '')
            ->distinct()
            ->pluck('dimensi')
            ->toArray();
        $daftarDimensi = array_values(array_unique(array_merge($standarDimensi, $dimensiDb)));

        $totalSemua = Indikator::count();
        $totalAktif = Indikator::where('status_aktif', true)->count();
        $totalNonaktif = Indikator::where('status_aktif', false)->count();

        return view('indikator.index', compact(
            'indikator',
            'daftarDimensi',
            'totalSemua',
            'totalAktif',
            'totalNonaktif'
        ));
    }
}