<?php

namespace App\Http\Controllers;

use App\Models\RealisasiProgram;
use App\Models\ProgramSasaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RealisasiProgramController extends Controller
{
    public function index()
    {
        $realisasi = RealisasiProgram::with([
            'programSasaran.program',
            'programSasaran.kelompokSasaran',
            'user'
        ])->orderByDesc('tanggal')->get();

        $programSasaran = ProgramSasaran::with(['program', 'kelompokSasaran'])->get();

        return view('realisasi.index', compact('realisasi', 'programSasaran'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_program_sasaran' => 'required|exists:program_sasaran,id_program_sasaran',
            'tanggal'            => 'required|date',
            'jumlah_realisasi'   => 'required|integer|min:0',
            'keterangan'         => 'nullable|string|max:255',
        ], [
            'id_program_sasaran.required' => 'Program & sasaran wajib dipilih.',
            'tanggal.required'            => 'Tanggal/periode realisasi wajib diisi.',
            'jumlah_realisasi.required'   => 'Jumlah realisasi wajib diisi.',
            'jumlah_realisasi.integer'    => 'Jumlah realisasi harus berupa angka bulat.',
            'jumlah_realisasi.min'        => 'Jumlah realisasi tidak boleh bernilai negatif.',
        ]);

        RealisasiProgram::create([
            'id_program_sasaran' => $validated['id_program_sasaran'],
            'id_user'            => Auth::id(),
            'tanggal'            => $validated['tanggal'],
            'jumlah_realisasi'   => $validated['jumlah_realisasi'],
            'keterangan'         => $validated['keterangan'] ?? null,
        ]);

        return redirect()->route('realisasi.index')
            ->with('success', 'Data realisasi program berhasil disimpan.');
    }

    public function edit($id)
    {
        $realisasi = RealisasiProgram::findOrFail($id);
        $programSasaran = ProgramSasaran::with(['program', 'kelompokSasaran'])->get();

        return view('realisasi.edit', compact('realisasi', 'programSasaran'));
    }

    public function update(Request $request, $id)
    {
        $realisasi = RealisasiProgram::findOrFail($id);

        $validated = $request->validate([
            'id_program_sasaran' => 'required|exists:program_sasaran,id_program_sasaran',
            'tanggal'            => 'required|date',
            'jumlah_realisasi'   => 'required|integer|min:0',
            'keterangan'         => 'nullable|string|max:255',
        ], [
            'id_program_sasaran.required' => 'Program & sasaran wajib dipilih.',
            'tanggal.required'            => 'Tanggal/periode realisasi wajib diisi.',
            'jumlah_realisasi.required'   => 'Jumlah realisasi wajib diisi.',
            'jumlah_realisasi.integer'    => 'Jumlah realisasi harus berupa angka bulat.',
            'jumlah_realisasi.min'        => 'Jumlah realisasi tidak boleh bernilai negatif.',
        ]);

        $realisasi->update([
            'id_program_sasaran' => $validated['id_program_sasaran'],
            'tanggal'            => $validated['tanggal'],
            'jumlah_realisasi'   => $validated['jumlah_realisasi'],
            'keterangan'         => $validated['keterangan'] ?? null,
        ]);

        return redirect()->route('realisasi.index')
            ->with('success', 'Data realisasi program berhasil diperbarui.');
    }
}