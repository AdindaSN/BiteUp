@extends('layouts.app')

@section('title', 'Tambah Indikator')
@section('breadcrumb', 'Daftar Indikator / Tambah Indikator')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <!-- HEADER -->
    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-[#133123] tracking-tight">Tambah Indikator Baru</h1>
            <p class="text-sm text-slate-500 mt-1">Isi detail kode, nama, kategori dimensi, satuan, dan bobot indikator ketahanan pangan &amp; gizi.</p>
        </div>
        <a href="{{ route('master-indikator.index') }}"
           class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-sm font-semibold transition">
            <span>&larr; Kembali</span>
        </a>
    </div>

    <!-- ALERT ERROR UMUM -->
    @if($errors->any())
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm">
            <p class="font-bold">Gagal menyimpan indikator baru. Periksa kembali kolom berikut:</p>
            <ul class="list-disc list-inside mt-1 space-y-0.5 text-xs">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- FORM TAMBAH INDIKATOR -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-8 shadow-2xs">
        <form action="{{ route('master-indikator.store') }}" method="POST" class="space-y-5">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
                <!-- KODE INDIKATOR -->
                <div>
                    <label for="kode" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                        Kode Indikator <span class="text-rose-500">*</span>
                    </label>
                    <input type="text"
                           id="kode"
                           name="kode"
                           value="{{ old('kode') }}"
                           placeholder="Contoh: IK10"
                           class="w-full rounded-xl border {{ $errors->has('kode') ? 'border-rose-400 bg-rose-50/40' : 'border-slate-300' }} px-3.5 py-2.5 text-sm font-mono uppercase focus:border-[#527653] focus:ring-2 focus:ring-[#527653]/20 outline-none transition">
                    @error('kode')
                        <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- KATEGORI / DIMENSI -->
                <div class="sm:col-span-2">
                    <label for="dimensi" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                        Kategori / Dimensi <span class="text-rose-500">*</span>
                    </label>
                    <select id="dimensi"
                            name="dimensi"
                            class="w-full rounded-xl border {{ $errors->has('dimensi') ? 'border-rose-400 bg-rose-50/40' : 'border-slate-300 bg-white' }} px-3.5 py-2.5 text-sm focus:border-[#527653] focus:ring-2 focus:ring-[#527653]/20 outline-none transition">
                        <option value="">-- Pilih Kategori / Dimensi --</option>
                        @foreach($daftarDimensi as $dim)
                            <option value="{{ $dim }}" {{ old('dimensi') === $dim ? 'selected' : '' }}>
                                {{ $dim }}
                            </option>
                        @endforeach
                    </select>
                    @error('dimensi')
                        <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- NAMA INDIKATOR -->
            <div>
                <label for="nama_indikator" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                    Nama Indikator <span class="text-rose-500">*</span>
                </label>
                <input type="text"
                       id="nama_indikator"
                       name="nama_indikator"
                       value="{{ old('nama_indikator') }}"
                       placeholder="Contoh: Persentase Rumah Tangga Tanpa Akses Air Bersih"
                       class="w-full rounded-xl border {{ $errors->has('nama_indikator') ? 'border-rose-400 bg-rose-50/40' : 'border-slate-300' }} px-3.5 py-2.5 text-sm focus:border-[#527653] focus:ring-2 focus:ring-[#527653]/20 outline-none transition">
                @error('nama_indikator')
                    <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <!-- SATUAN -->
                <div>
                    <label for="satuan" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                        Satuan <span class="text-rose-500">*</span>
                    </label>
                    <input type="text"
                           id="satuan"
                           name="satuan"
                           value="{{ old('satuan') }}"
                           placeholder="Contoh: %, Skor, Indeks, Jiwa"
                           class="w-full rounded-xl border {{ $errors->has('satuan') ? 'border-rose-400 bg-rose-50/40' : 'border-slate-300' }} px-3.5 py-2.5 text-sm focus:border-[#527653] focus:ring-2 focus:ring-[#527653]/20 outline-none transition">
                    @error('satuan')
                        <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- BOBOT INDIKATOR -->
                <div>
                    <label for="bobot" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                        Bobot Indikator (0 &ndash; 100) <span class="text-rose-500">*</span>
                    </label>
                    <input type="number"
                           step="0.01"
                           min="0"
                           max="100"
                           id="bobot"
                           name="bobot"
                           value="{{ old('bobot', '10.00') }}"
                           placeholder="Contoh: 12.50"
                           class="w-full rounded-xl border {{ $errors->has('bobot') ? 'border-rose-400 bg-rose-50/40' : 'border-slate-300' }} px-3.5 py-2.5 text-sm focus:border-[#527653] focus:ring-2 focus:ring-[#527653]/20 outline-none transition">
                    @error('bobot')
                        <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- STATUS AKTIF -->
            <div class="pt-1">
                <label class="inline-flex items-center gap-3 cursor-pointer select-none">
                    <input type="hidden" name="status_aktif" value="0">
                    <input type="checkbox"
                           name="status_aktif"
                           value="1"
                           {{ old('status_aktif', '1') == '1' ? 'checked' : '' }}
                           class="w-4 h-4 rounded border-slate-300 text-[#133123] focus:ring-[#527653]">
                    <div>
                        <span class="text-sm font-semibold text-slate-800">Aktifkan indikator ini</span>
                        <p class="text-xs text-slate-500">Indikator aktif akan tampil dan digunakan dalam pencatatan data wilayah.</p>
                    </div>
                </label>
            </div>

            <!-- TOMBOL AKSI -->
            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('master-indikator.index') }}"
                   class="px-4 py-2.5 rounded-xl border border-slate-300 text-slate-700 hover:bg-slate-50 text-sm font-semibold transition">
                    Batal
                </a>
                <button type="submit"
                        class="px-5 py-2.5 rounded-xl bg-[#133123] hover:bg-[#1e4a35] text-white text-sm font-semibold shadow-sm transition">
                    Simpan Indikator
                </button>
            </div>
        </form>
    </div>
</div>
@endsection