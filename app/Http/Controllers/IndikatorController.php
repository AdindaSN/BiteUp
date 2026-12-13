<?php

namespace App\Http\Controllers;

use App\Models\Indikator;
use Illuminate\Http\Request;

class IndikatorController extends Controller
{
    private function getDaftarDimensi(): array
    {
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

        return array_values(array_unique(array_merge($standarDimensi, $dimensiDb)));
    }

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

        $daftarDimensi = $this->getDaftarDimensi();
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

    public function create()
    {
        $daftarDimensi = $this->getDaftarDimensi();
        return view('indikator.create', compact('daftarDimensi'));
    }

    public function store(Request $request)
    {
        $request->merge([
            'kode' => strtoupper(trim((string) $request->input('kode'))),
            'nama_indikator' => trim((string) $request->input('nama_indikator')),
            'dimensi' => trim((string) $request->input('dimensi')),
            'satuan' => trim((string) $request->input('satuan')),
        ]);

        $validated = $request->validate([
            'kode' => [
                'required',
                'string',
                'max:20',
                function ($attribute, $value, $fail) {
                    $exists = Indikator::whereRaw('LOWER(kode) = ?', [mb_strtolower($value)])->exists();
                    if ($exists) {
                        $fail('Kode indikator "' . $value . '" sudah terdaftar. Gunakan kode indikator lain.');
                    }
                },
            ],
            'nama_indikator' => [
                'required',
                'string',
                'max:255',
                function ($attribute, $value, $fail) {
                    $exists = Indikator::whereRaw('LOWER(nama_indikator) = ?', [mb_strtolower($value)])->exists();
                    if ($exists) {
                        $fail('Nama indikator "' . $value . '" sudah ada dalam daftar.');
                    }
                },
            ],
            'dimensi' => ['required', 'string', 'max:100'],
            'satuan' => ['required', 'string', 'max:50'],
            'bobot' => ['required', 'numeric', 'min:0', 'max:100'],
            'status_aktif' => ['nullable', 'boolean'],
        ], [
            'kode.required' => 'Kode indikator wajib diisi.',
            'kode.max' => 'Kode indikator maksimal 20 karakter.',
            'nama_indikator.required' => 'Nama indikator wajib diisi.',
            'dimensi.required' => 'Kategori / dimensi indikator wajib dipilih.',
            'satuan.required' => 'Satuan indikator wajib diisi.',
            'bobot.required' => 'Bobot indikator wajib diisi.',
            'bobot.numeric' => 'Bobot indikator harus berupa angka.',
            'bobot.min' => 'Bobot indikator tidak boleh kurang dari 0.',
            'bobot.max' => 'Bobot indikator maksimal 100.',
        ]);

        Indikator::create([
            'kode' => $validated['kode'],
            'nama_indikator' => $validated['nama_indikator'],
            'dimensi' => $validated['dimensi'],
            'satuan' => $validated['satuan'],
            'bobot' => $validated['bobot'],
            'status_aktif' => $request->boolean('status_aktif', true),
        ]);

        return redirect()
            ->route('master-indikator.index')
            ->with('success', 'Indikator "' . $validated['nama_indikator'] . '" (' . $validated['kode'] . ') berhasil ditambahkan.');
    }
}