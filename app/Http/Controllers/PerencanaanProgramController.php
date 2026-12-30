<?php

namespace App\Http\Controllers;

use App\Models\JenisBantuan;
use App\Models\KelompokSasaran;
use App\Models\Program;
use App\Models\ProgramSasaran;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class PerencanaanProgramController extends Controller
{
    /**
     * Daftar rencana program bantuan (F-10).
     */
    public function index(Request $request): View
    {
        $query = Program::with([
            'jenisBantuan',
            'wilayah',
            'programSasaran.kelompokSasaran.jenisKelompok',
        ]);

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('nama_program', 'like', "%{$search}%")
                  ->orWhere('deskripsi', 'like', "%{$search}%")
                  ->orWhereHas('jenisBantuan', function ($jb) use ($search) {
                      $jb->where('nama_bantuan', 'like', "%{$search}%");
                  })
                  ->orWhereHas('wilayah', function ($w) use ($search) {
                      $w->where('provinsi', 'like', "%{$search}%")
                        ->orWhere('kabupaten_kota', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('id_wilayah')) {
            $query->where('id_wilayah', $request->input('id_wilayah'));
        }

        $programs = $query->orderBy('created_at', 'desc')->paginate(10)->withQueryString();
        $wilayahList = Wilayah::orderBy('provinsi', 'asc')->get();

        return view('perencanaan-program.index', [
            'programs' => $programs,
            'wilayahList' => $wilayahList,
            'search' => $request->input('search', ''),
            'status' => $request->input('status', ''),
            'selectedWilayah' => $request->input('id_wilayah', ''),
        ]);
    }

    /**
     * Form buat rencana program baru (PBI-029 & PBI-030).
     */
    public function create(): View
    {
        $jenisBantuan = JenisBantuan::orderBy('nama_bantuan', 'asc')->get();
        $wilayahList = Wilayah::orderBy('provinsi', 'asc')->get();
        $kelompokList = KelompokSasaran::with(['jenisKelompok', 'wilayah'])->get();

        return view('perencanaan-program.create', [
            'jenisBantuan' => $jenisBantuan,
            'wilayahList' => $wilayahList,
            'kelompokList' => $kelompokList,
        ]);
    }

    /**
     * Simpan rencana program baru ke database (PBI-029, PBI-030, PBI-031).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_program' => ['required', 'string', 'max:150'],
            'id_jenis_bantuan' => ['required', 'exists:jenis_bantuan,id_jenis_bantuan'],
            'id_wilayah' => ['required', 'exists:wilayah,id_wilayah'],
            'id_kelompok' => ['nullable', 'exists:kelompok_sasaran,id_kelompok_sasaran'],
            'target_jumlah' => ['nullable', 'integer', 'min:1'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'status' => ['required', 'string', 'in:Draft,Dalam Proses,Disetujui'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
        ], [
            'nama_program.required' => 'Nama program wajib diisi.',
            'id_jenis_bantuan.required' => 'Jenis bantuan wajib dipilih.',
            'id_wilayah.required' => 'Wilayah sasaran wajib dipilih.',
            'tanggal_mulai.required' => 'Tanggal mulai wajib diisi.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
            'status.required' => 'Status perencanaan wajib dipilih.',
            'status.in' => 'Status perencanaan harus Draft, Dalam Proses, atau Disetujui.',
        ]);

        if (!empty($validated['id_kelompok'])) {
            $kelompok = KelompokSasaran::find($validated['id_kelompok']);
            if ($kelompok && (int) $kelompok->id_wilayah !== (int) $validated['id_wilayah']) {
                return back()
                    ->withInput()
                    ->withErrors(['id_kelompok' => 'Kelompok sasaran tidak sesuai dengan wilayah yang dipilih.']);
            }
        }

        $userId = Auth::id()
            ?? User::where('email', 'petugas@biteup.com')->value('id_user')
            ?? User::first()?->id_user;

        DB::transaction(function () use ($validated, $userId) {
            $program = Program::create([
                'nama_program' => $validated['nama_program'],
                'id_jenis_bantuan' => $validated['id_jenis_bantuan'],
                'id_wilayah' => $validated['id_wilayah'],
                'tanggal_mulai' => $validated['tanggal_mulai'],
                'tanggal_pelaksanaan' => $validated['tanggal_mulai'],
                'tanggal_selesai' => $validated['tanggal_selesai'] ?? null,
                'status' => $validated['status'],
                'deskripsi' => $validated['deskripsi'] ?? null,
                'id_user' => $userId,
            ]);

            if (!empty($validated['id_kelompok'])) {
                ProgramSasaran::firstOrCreate(
                    [
                        'id_program' => $program->id_program,
                        'id_kelompok' => $validated['id_kelompok'],
                    ],
                    [
                        'target_jumlah' => $validated['target_jumlah'] ?? 0,
                    ]
                );
            }

            $this->catatAuditLog(
                $userId,
                'CREATE',
                "Menambahkan rencana program baru: {$program->nama_program} (Status: {$program->status})"
            );
        });

        return redirect()
            ->route('perencanaan-program.index')
            ->with('success', 'Rencana program bantuan berhasil dibuat.');
    }

    /**
     * Detail rencana program bantuan (lihat data).
     */
    public function show(int $id): View
    {
        $program = Program::with([
            'jenisBantuan',
            'wilayah',
            'user',
            'programSasaran.kelompokSasaran.jenisKelompok',
        ])->findOrFail($id);

        return view('perencanaan-program.show', [
            'program' => $program,
        ]);
    }

    /**
     * Form edit rencana program (PBI-030 & PBI-031).
     */
    public function edit(int $id): View
    {
        $program = Program::with(['jenisBantuan', 'wilayah', 'programSasaran'])->findOrFail($id);
        $jenisBantuan = JenisBantuan::orderBy('nama_bantuan', 'asc')->get();
        $wilayahList = Wilayah::orderBy('provinsi', 'asc')->get();
        $kelompokList = KelompokSasaran::with(['jenisKelompok', 'wilayah'])->get();
        $selectedSasaran = $program->programSasaran->first();

        return view('perencanaan-program.edit', [
            'program' => $program,
            'jenisBantuan' => $jenisBantuan,
            'wilayahList' => $wilayahList,
            'kelompokList' => $kelompokList,
            'selectedSasaran' => $selectedSasaran,
        ]);
    }

    /**
     * Perbarui rencana program & status Draft / Dalam Proses / Disetujui (PBI-030 & PBI-031).
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $program = Program::findOrFail($id);

        $validated = $request->validate([
            'nama_program' => ['required', 'string', 'max:150'],
            'id_jenis_bantuan' => ['required', 'exists:jenis_bantuan,id_jenis_bantuan'],
            'id_wilayah' => ['required', 'exists:wilayah,id_wilayah'],
            'id_kelompok' => ['nullable', 'exists:kelompok_sasaran,id_kelompok_sasaran'],
            'target_jumlah' => ['nullable', 'integer', 'min:1'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'status' => ['required', 'string', 'in:Draft,Dalam Proses,Disetujui'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
        ], [
            'nama_program.required' => 'Nama program wajib diisi.',
            'id_jenis_bantuan.required' => 'Jenis bantuan wajib dipilih.',
            'id_wilayah.required' => 'Wilayah sasaran wajib dipilih.',
            'tanggal_mulai.required' => 'Tanggal mulai wajib diisi.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
            'status.required' => 'Status perencanaan wajib dipilih.',
            'status.in' => 'Status perencanaan harus Draft, Dalam Proses, atau Disetujui.',
        ]);

        if (!empty($validated['id_kelompok'])) {
            $kelompok = KelompokSasaran::find($validated['id_kelompok']);
            if ($kelompok && (int) $kelompok->id_wilayah !== (int) $validated['id_wilayah']) {
                return back()
                    ->withInput()
                    ->withErrors(['id_kelompok' => 'Kelompok sasaran tidak sesuai dengan wilayah yang dipilih.']);
            }
        }

        $userId = Auth::id() ?? $program->id_user;

        DB::transaction(function () use ($program, $validated, $userId) {
            $statusLama = $program->status;

            $program->update([
                'nama_program' => $validated['nama_program'],
                'id_jenis_bantuan' => $validated['id_jenis_bantuan'],
                'id_wilayah' => $validated['id_wilayah'],
                'tanggal_mulai' => $validated['tanggal_mulai'],
                'tanggal_pelaksanaan' => $validated['tanggal_mulai'],
                'tanggal_selesai' => $validated['tanggal_selesai'] ?? null,
                'status' => $validated['status'],
                'deskripsi' => $validated['deskripsi'] ?? null,
            ]);

            if (!empty($validated['id_kelompok'])) {
                $existing = $program->programSasaran()->first();
                if ($existing) {
                    $existing->update([
                        'id_kelompok' => $validated['id_kelompok'],
                        'target_jumlah' => $validated['target_jumlah'] ?? $existing->target_jumlah,
                    ]);
                } else {
                    ProgramSasaran::firstOrCreate(
                        [
                            'id_program' => $program->id_program,
                            'id_kelompok' => $validated['id_kelompok'],
                        ],
                        [
                            'target_jumlah' => $validated['target_jumlah'] ?? 0,
                        ]
                    );
                }
            }

            $keterangan = "Memperbarui rencana program: {$program->nama_program}";
            if ($statusLama !== $validated['status']) {
                $keterangan .= " (Status: {$statusLama} -> {$validated['status']})";
            }

            $this->catatAuditLog($userId, 'UPDATE', $keterangan);
        });

        return redirect()
            ->route('perencanaan-program.index')
            ->with('success', 'Rencana program bantuan berhasil diperbarui.');
    }

    /**
     * Hapus rencana program.
     */
    public function destroy(int $id): RedirectResponse
    {
        $program = Program::findOrFail($id);
        $namaProgram = $program->nama_program;
        $userId = Auth::id() ?? $program->id_user;

        DB::transaction(function () use ($program, $namaProgram, $userId) {
            ProgramSasaran::where('id_program', $program->id_program)->delete();
            $program->delete();
            $this->catatAuditLog($userId, 'DELETE', "Menghapus rencana program: {$namaProgram}");
        });

        return redirect()
            ->route('perencanaan-program.index')
            ->with('success', 'Rencana program bantuan berhasil dihapus.');
    }

    /**
     * Mencatat aktivitas ke tabel audit_log jika tabel tersedia.
     */
    private function catatAuditLog(?int $userId, string $aksi, string $deskripsi): void
    {
        try {
            if (!Schema::hasTable('audit_log')) {
                return;
            }

            $data = [
                'id_user' => $userId,
                'aksi' => $aksi,
                'aktivitas' => $deskripsi,
                'deskripsi' => $deskripsi,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            $columns = Schema::getColumnListing('audit_log');
            $filtered = array_intersect_key($data, array_flip($columns));

            if (!empty($filtered)) {
                DB::table('audit_log')->insert($filtered);
            }
        } catch (\Throwable $e) {
            // Jangan gagalkan transaksi utama jika pencatatan log mengalami kendala skema
        }
    }
}