@extends('layouts.app')

@section('title', 'Edit Realisasi Program')
@section('breadcrumb', 'Edit Realisasi Program')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <div class="flex items-center justify-between gap-4">
        <div>
            <p class="text-xs text-slate-400 mb-1">Beranda &rsaquo; Program &rsaquo; Realisasi Program &rsaquo; <span class="text-slate-600 font-medium">Edit</span></p>
            <h1 class="text-2xl font-bold text-slate-800 tracking-tight">Perbarui Data Realisasi</h1>
            <p class="text-sm text-slate-500 mt-0.5">Ubah informasi capaian realisasi program yang sudah tercatat.</p>
        </div>

        <a href="{{ route('realisasi.index') }}"
           class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 bg-white border border-slate-200 hover:bg-slate-50 transition">
            &larr; Kembali
        </a>
    </div>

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
        <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/50">
            <h2 class="text-base font-bold text-slate-800">Form Edit Realisasi</h2>
        </div>

        <form action="{{ route('realisasi.update', $realisasi->id_realisasi) }}" method="POST" class="p-6 space-y-5">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div class="md:col-span-2">
                    <label for="id_program_sasaran" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                        Program &amp; Kelompok Sasaran <span class="text-rose-500">*</span>
                    </label>
                    <select id="id_program_sasaran" name="id_program_sasaran" required
                        class="w-full px-3.5 py-2.5 text-sm text-slate-700 bg-white border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#527653]/25 focus:border-[#527653] transition">
                        <option value="">-- Pilih Program Sasaran --</option>
                        @foreach($programSasaran as $ps)
                            <option value="{{ $ps->id_program_sasaran }}"
                                {{ old('id_program_sasaran', $realisasi->id_program_sasaran) == $ps->id_program_sasaran ? 'selected' : '' }}>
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
                    <input type="date" id="tanggal" name="tanggal"
                        value="{{ old('tanggal', $realisasi->tanggal) }}" required
                        class="w-full px-3.5 py-2.5 text-sm text-slate-700 bg-white border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#527653]/25 focus:border-[#527653] transition">
                </div>

                <div>
                    <label for="jumlah_realisasi" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                        Jumlah Realisasi <span class="text-rose-500">*</span>
                    </label>
                    <input type="number" id="jumlah_realisasi" name="jumlah_realisasi"
                        value="{{ old('jumlah_realisasi', $realisasi->jumlah_realisasi) }}" min="0" required
                        class="w-full px-3.5 py-2.5 text-sm text-slate-700 bg-white border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#527653]/25 focus:border-[#527653] transition">
                </div>

                <div class="md:col-span-2">
                    <label for="keterangan" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                        Keterangan <span class="text-slate-400 font-normal normal-case">(Opsional)</span>
                    </label>
                    <textarea id="keterangan" name="keterangan" rows="3"
                        placeholder="Catatan tambahan pelaksanaan di lapangan..."
                        class="w-full px-3.5 py-2.5 text-sm text-slate-700 bg-white border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#527653]/25 focus:border-[#527653] transition">{{ old('keterangan', $realisasi->keterangan) }}</textarea>
                </div>
            </div>

            <div class="pt-2 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('realisasi.index') }}"
                   class="px-4 py-2.5 rounded-xl text-sm font-medium text-slate-600 bg-white border border-slate-200 hover:bg-slate-50 transition">
                    Batal
                </a>
                <button type="submit"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-sm font-semibold text-white bg-[#527653] hover:bg-[#3d6e55] shadow-xs transition">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection