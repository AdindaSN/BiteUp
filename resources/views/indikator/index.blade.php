@extends('layouts.app')

@section('title', 'Daftar Indikator')
@section('breadcrumb', 'Daftar Indikator')

@section('content')
<div class="space-y-6">
    <!-- HEADER -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-[#133123] tracking-tight">Daftar Indikator Ketahanan Pangan &amp; Gizi</h1>
            <p class="text-sm text-slate-500 mt-1">Kelola master indikator FSVA beserta kategori dimensi, satuan ukur, bobot perhitungan, dan status aktif.</p>
        </div>

        @if(Route::has('master-indikator.create'))
            <a href="{{ route('master-indikator.create') }}"
               class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-[#133123] hover:bg-[#1e4a35] text-white text-sm font-semibold shadow-sm transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                </svg>
                <span>Tambah Indikator</span>
            </a>
        @endif
    </div>

    <!-- NOTIFIKASI -->
    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex items-start gap-3">
            <svg class="w-5 h-5 text-emerald-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <div class="font-medium">{{ session('success') }}</div>
        </div>
    @endif

    <!-- RINGKASAN KARTU -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200/80 p-4 flex items-center justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total Indikator</p>
                <p class="text-2xl font-extrabold text-slate-800 mt-1">{{ $totalSemua }}</p>
            </div>
            <div class="w-10 h-10 rounded-xl bg-[#e8efe9] text-[#133123] flex items-center justify-center font-bold text-sm">
                ALL
            </div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 p-4 flex items-center justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Status Aktif</p>
                <p class="text-2xl font-extrabold text-emerald-700 mt-1">{{ $totalAktif }}</p>
            </div>
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
            </div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 p-4 flex items-center justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Status Nonaktif</p>
                <p class="text-2xl font-extrabold text-slate-600 mt-1">{{ $totalNonaktif }}</p>
            </div>
            <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-500 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                </svg>
            </div>
        </div>
    </div>

    <!-- FILTER & PENCARIAN -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
        <form action="{{ route('master-indikator.index') }}" method="GET" class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
            <div class="md:col-span-5">
                <label for="cari" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">Cari Nama atau Kode Indikator</label>
                <input type="text"
                       id="cari"
                       name="cari"
                       value="{{ request('cari') }}"
                       placeholder="Contoh: Stunting, Kemiskinan, atau IK01..."
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-[#527653] focus:ring-2 focus:ring-[#527653]/20 outline-none transition">
            </div>

            <div class="md:col-span-3">
                <label for="dimensi" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">Kategori / Dimensi</label>
                <select id="dimensi"
                        name="dimensi"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-white focus:border-[#527653] focus:ring-2 focus:ring-[#527653]/20 outline-none transition">
                    <option value="">Semua Kategori / Dimensi</option>
                    @foreach($daftarDimensi as $dim)
                        <option value="{{ $dim }}" {{ request('dimensi') === $dim ? 'selected' : '' }}>
                            {{ $dim }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-2">
                <label for="status" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">Status Aktif</label>
                <select id="status"
                        name="status"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-white focus:border-[#527653] focus:ring-2 focus:ring-[#527653]/20 outline-none transition">
                    <option value="">Semua Status</option>
                    <option value="aktif" {{ request('status') === 'aktif' ? 'selected' : '' }}>Aktif</option>
                    <option value="nonaktif" {{ request('status') === 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                </select>
            </div>

            <div class="md:col-span-2 flex items-center gap-2">
                <button type="submit"
                        class="flex-1 px-4 py-2.5 rounded-xl bg-[#527653] hover:bg-[#3d6e55] text-white text-sm font-semibold transition">
                    Terapkan
                </button>
                @if(request()->hasAny(['cari', 'dimensi', 'status']) && (request('cari') !== '' || request('dimensi') !== '' || request('status') !== ''))
                    <a href="{{ route('master-indikator.index') }}"
                       class="px-3 py-2.5 rounded-xl border border-slate-300 text-slate-600 hover:bg-slate-50 text-sm font-medium transition"
                       title="Reset Filter">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- TABEL DAFTAR INDIKATOR -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/90 border-b border-slate-200/80 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="py-3.5 px-5">Kode</th>
                        <th class="py-3.5 px-5">Nama Indikator</th>
                        <th class="py-3.5 px-5">Kategori / Dimensi</th>
                        <th class="py-3.5 px-5">Satuan</th>
                        <th class="py-3.5 px-5 text-right">Bobot</th>
                        <th class="py-3.5 px-5 text-center">Status</th>
                        @if(Route::has('master-indikator.edit'))
                            <th class="py-3.5 px-5 text-right">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse($indikator as $item)
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="py-3.5 px-5 font-mono text-xs font-bold text-[#133123] whitespace-nowrap">
                                {{ $item->kode }}
                            </td>
                            <td class="py-3.5 px-5">
                                <div class="font-semibold text-slate-800">{{ $item->nama_indikator }}</div>
                                @if($item->data_indikator_count > 0)
                                    <span class="text-[11px] text-slate-400">Terhubung ke {{ number_format($item->data_indikator_count, 0, ',', '.') }} rekaman data wilayah</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-5 whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold bg-[#e8efe9] text-[#1e382b]">
                                    {{ $item->dimensi }}
                                </span>
                            </td>
                            <td class="py-3.5 px-5 text-slate-600 font-medium whitespace-nowrap">
                                {{ $item->satuan }}
                            </td>
                            <td class="py-3.5 px-5 text-right font-semibold text-slate-700 whitespace-nowrap">
                                {{ number_format((float) $item->bobot, 2, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-5 text-center whitespace-nowrap">
                                @if($item->status_aktif)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-600 border border-slate-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                        Nonaktif
                                    </span>
                                @endif
                            </td>
                            @if(Route::has('master-indikator.edit'))
                                <td class="py-3.5 px-5 text-right whitespace-nowrap">
                                    <a href="{{ route('master-indikator.edit', $item->id_indikator) }}"
                                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-[#133123] bg-slate-100 hover:bg-[#e8efe9] border border-slate-200/80 transition">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                        </svg>
                                        <span>Edit</span>
                                    </a>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 px-5 text-center">
                                <p class="text-sm font-semibold text-slate-600">Tidak ada indikator yang sesuai dengan filter pencarian.</p>
                                <p class="text-xs text-slate-400 mt-1">Coba ubah kata kunci pencarian atau reset filter.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($indikator->hasPages())
            <div class="px-5 py-4 border-t border-slate-100 bg-slate-50/50">
                {{ $indikator->links() }}
            </div>
        @endif
    </div>
</div>
@endsection