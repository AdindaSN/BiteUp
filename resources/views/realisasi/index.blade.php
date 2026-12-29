@extends('layouts.app')

@section('title', 'Realisasi Program')
@section('breadcrumb', 'Realisasi Program')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <p class="text-xs text-slate-400 mb-1">Beranda &rsaquo; Program &rsaquo; <span class="text-slate-600 font-medium">Realisasi Program</span></p>
            <h1 class="text-2xl font-bold text-slate-800 tracking-tight">Pencatatan Realisasi Program</h1>
            <p class="text-sm text-slate-500 mt-0.5">Catat dan pantau hasil pelaksanaan program bantuan pangan &amp; gizi sesuai sasaran dan periode.</p>
        </div>

        <div class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white border border-slate-200/80 shadow-xs text-xs text-slate-600 self-start sm:self-auto">
            <span>Total:</span>
            <span class="font-bold text-slate-800 text-sm">{{ $realisasi->count() }}</span>
            <span>Realisasi Tercatat</span>
        </div>
    </div>

    @if(session('success'))
        <div class="flex items-center gap-3 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">
            <svg class="w-5 h-5 text-emerald-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm">
            <p class="font-semibold mb-1">Periksa kembali data yang diinput:</p>
            <ul class="list-disc list-inside space-y-0.5 text-xs">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="bg-white rounded-2xl shadow-xs border border-slate-200/80 overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/50 flex items-center justify-between">
            <div>
                <h2 class="text-base font-bold text-slate-800">Tambah Data Realisasi</h2>
                <p class="text-xs text-slate-500">Pilih program sasaran dan masukkan capaian realisasi terbaru.</p>
            </div>
        </div>

        <form action="{{ route('realisasi.store') }}" method="POST" class="p-6 space-y-5">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div class="md:col-span-2">
                    <label for="id_program_sasaran" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                        Program &amp; Kelompok Sasaran <span class="text-rose-500">*</span>
                    </label>
                    <select id="id_program_sasaran" name="id_program_sasaran" required
                        class="w-full px-3.5 py-2.5 text-sm text-slate-700 bg-white border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#527653]/25 focus:border-[#527653] transition">
                        <option value="">-- Pilih Program Sasaran --</option>
                        @foreach($programSasaran as $ps)
                            <option value="{{ $ps->id_program_sasaran }}" {{ old('id_program_sasaran') == $ps->id_program_sasaran ? 'selected' : '' }}>
                                {{ $ps->program->nama_program ?? 'Program #' . $ps->id_program }}
                                &mdash; {{ $ps->kelompokSasaran->nama_kelompok ?? 'Sasaran #' . $ps->id_kelompok }}
                                (Target: {{ number_format($ps->target_jumlah) }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="tanggal" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                        Tanggal / Periode Realisasi <span class="text-rose-500">*</span>
                    </label>
                    <input type="date" id="tanggal" name="tanggal" value="{{ old('tanggal', date('Y-m-d')) }}" required
                        class="w-full px-3.5 py-2.5 text-sm text-slate-700 bg-white border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#527653]/25 focus:border-[#527653] transition">
                </div>

                <div>
                    <label for="jumlah_realisasi" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                        Jumlah Realisasi <span class="text-rose-500">*</span>
                    </label>
                    <input type="number" id="jumlah_realisasi" name="jumlah_realisasi" value="{{ old('jumlah_realisasi') }}" min="0" required
                        placeholder="Masukkan angka, contoh: 150"
                        class="w-full px-3.5 py-2.5 text-sm text-slate-700 bg-white border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#527653]/25 focus:border-[#527653] transition">
                </div>

                <div class="md:col-span-2">
                    <label for="keterangan" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                        Keterangan <span class="text-slate-400 font-normal normal-case">(Opsional)</span>
                    </label>
                    <textarea id="keterangan" name="keterangan" rows="3"
                        placeholder="Catatan tambahan pelaksanaan di lapangan..."
                        class="w-full px-3.5 py-2.5 text-sm text-slate-700 bg-white border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#527653]/25 focus:border-[#527653] transition">{{ old('keterangan') }}</textarea>
                </div>
            </div>

            <div class="pt-2 border-t border-slate-100 flex items-center justify-end gap-3">
                <button type="reset"
                    class="px-4 py-2.5 rounded-xl text-sm font-medium text-slate-600 bg-white border border-slate-200 hover:bg-slate-50 transition">
                    Reset
                </button>
                <button type="submit"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-sm font-semibold text-white bg-[#527653] hover:bg-[#3d6e55] shadow-xs transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                    Simpan Realisasi
                </button>
            </div>
        </form>
    </div>

    <div class="bg-white rounded-2xl shadow-xs border border-slate-200/80 overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
            <h2 class="text-base font-bold text-slate-800">Daftar Realisasi Tersimpan</h2>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200/80 text-sm">
                <thead class="bg-slate-50/80 text-slate-500 uppercase text-[11px] font-bold tracking-wider">
                    <tr>
                        <th class="px-6 py-3.5 text-left w-12">No</th>
                        <th class="px-6 py-3.5 text-left">Tanggal</th>
                        <th class="px-6 py-3.5 text-left">Program</th>
                        <th class="px-6 py-3.5 text-left">Kelompok Sasaran</th>
                        <th class="px-6 py-3.5 text-right">Realisasi</th>
                        <th class="px-6 py-3.5 text-left">Keterangan</th>
                        <th class="px-6 py-3.5 text-left">Petugas</th>
                        <th class="px-6 py-3.5 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse($realisasi as $index => $item)
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="px-6 py-4 text-slate-400 font-medium">{{ $index + 1 }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-slate-700 font-medium">
                                {{ \Carbon\Carbon::parse($item->tanggal)->format('d M Y') }}
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-semibold text-slate-800">
                                    {{ $item->programSasaran->program->nama_program ?? '-' }}
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-slate-700 font-medium">
                                    {{ $item->programSasaran->kelompokSasaran->nama_kelompok ?? '-' }}
                                </div>
                                <div class="text-xs text-slate-400">
                                    Target: {{ number_format($item->programSasaran->target_jumlah ?? 0) }}
                                </div>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold bg-[#e8efe9] text-[#1e382b]">
                                    {{ number_format($item->jumlah_realisasi) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-slate-600 max-w-xs">
                                {{ $item->keterangan ?: '-' }}
                            </td>
                            <td class="px-6 py-4 text-slate-600 whitespace-nowrap">
                                {{ $item->user->nama ?? '-' }}
                            </td>
                            <td class="px-6 py-4 text-center whitespace-nowrap">
                                <a href="{{ route('realisasi.edit', $item->id_realisasi) }}"
                                   title="Edit Realisasi"
                                   class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-blue-50 text-blue-600 hover:bg-blue-100 border border-blue-200/70 transition">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                    </svg>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center">
                                <div class="flex flex-col items-center justify-center text-slate-400">
                                    <svg class="w-10 h-10 mb-2 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    <p class="text-sm font-medium text-slate-500">Belum ada data realisasi program yang dicatat.</p>
                                    <p class="text-xs text-slate-400 mt-0.5">Silakan isi form di atas untuk menambahkan data realisasi pertama.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection