@extends('layouts.app')

@section('title', 'Perencanaan Program - BiteUp')

@section('content')
<div class="space-y-6">

    <!-- Breadcrumb & Title Area -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <nav class="flex items-center gap-2 text-xs text-gray-500 mb-1">
                <span>Beranda</span>
                <svg class="w-3.5 h-3.5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
                <span>Program</span>
                <svg class="w-3.5 h-3.5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
                <span class="text-gray-700 font-medium">Perencanaan Program</span>
            </nav>
            <h1 class="text-2xl font-bold text-gray-800 tracking-tight">Perencanaan Program</h1>
        </div>

        <div>
            <a href="{{ route('perencanaan-program.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-[#10B981] hover:bg-[#059669] text-white text-sm font-semibold rounded-lg shadow-sm shadow-[#10B981]/25 transition-all">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Buat Rencana Program</span>
            </a>
        </div>
    </div>

    <!-- Flash Success (auto-hide) -->
    @if (session('success'))
        <div id="flash-alert" class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3.5 rounded-xl flex items-center justify-between shadow-sm transition-opacity duration-500" role="alert">
            <div class="flex items-center gap-3">
                <div class="w-7 h-7 rounded-full bg-emerald-500/20 text-emerald-700 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                </div>
                <p class="text-sm font-medium">{{ session('success') }}</p>
            </div>
            <button onclick="document.getElementById('flash-alert')?.remove()" class="text-emerald-500 hover:text-emerald-700 p-1" title="Tutup">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <script>
            setTimeout(() => {
                const alert = document.getElementById('flash-alert');
                if (alert) {
                    alert.classList.add('opacity-0');
                    setTimeout(() => alert.remove(), 500);
                }
            }, 3500);
        </script>
    @endif

    <!-- Main Card -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">

        <!-- Filter Bar -->
        <div class="p-4 sm:p-5 border-b border-gray-100">
            <form action="{{ route('perencanaan-program.index') }}" method="GET" class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="flex flex-col sm:flex-row items-center gap-3 flex-1 w-full">
                    <div class="relative w-full sm:w-64">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none text-gray-400">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                        </span>
                        <input
                            type="text"
                            name="search"
                            value="{{ $search ?? '' }}"
                            placeholder="Cari rencana program..."
                            class="w-full pl-9 pr-4 py-2 bg-gray-50 border border-gray-200 rounded-lg text-sm text-gray-700 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#10B981] focus:border-transparent transition"
                        >
                    </div>

                    <div class="w-full sm:w-48">
                        <select name="id_wilayah" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-lg text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-[#10B981]">
                            <option value="">-- Semua Wilayah --</option>
                            @foreach ($wilayahList as $wil)
                                <option value="{{ $wil->id_wilayah }}" @selected(($selectedWilayah ?? '') == $wil->id_wilayah)>
                                    {{ $wil->nama_wilayah ?? $wil->kabupaten_kota ?? $wil->provinsi }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="w-full sm:w-44">
                        <select name="status" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-lg text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-[#10B981]">
                            <option value="">-- Status --</option>
                            <option value="Draft" @selected(($status ?? '') == 'Draft')>Draft</option>
                            <option value="Dalam Proses" @selected(($status ?? '') == 'Dalam Proses')>Dalam Proses</option>
                            <option value="Disetujui" @selected(($status ?? '') == 'Disetujui')>Disetujui</option>
                        </select>
                    </div>

                    <div class="flex items-center gap-2 w-full sm:w-auto">
                        <button type="submit" class="px-4 py-2 bg-gray-800 hover:bg-gray-900 text-white text-sm font-medium rounded-lg transition flex-1 sm:flex-none">
                            Filter
                        </button>
                        @if(!empty($search) || !empty($status) || !empty($selectedWilayah))
                            <a href="{{ route('perencanaan-program.index') }}" class="px-3 py-2 bg-gray-100 hover:bg-gray-200 text-gray-600 text-sm font-medium rounded-lg transition">
                                Reset
                            </a>
                        @endif
                    </div>
                </div>

                <div class="text-xs text-gray-500 whitespace-nowrap self-end lg:self-center">
                    Total: <span class="font-semibold text-gray-700">{{ $programs->count() }}</span> Rencana
                </div>
            </form>
        </div>

        <!-- Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-gray-600">
                <thead class="bg-gray-50/75 text-xs uppercase font-semibold text-gray-500 border-b border-gray-200">
                    <tr>
                        <th class="py-3.5 px-4 w-14 text-center">No</th>
                        <th class="py-3.5 px-4">Program</th>
                        <th class="py-3.5 px-4">Wilayah</th>
                        <th class="py-3.5 px-4">Kelompok Sasaran</th>
                        <th class="py-3.5 px-4">Rencana Kegiatan</th>
                        <th class="py-3.5 px-4 text-center">Status</th>
                        <th class="py-3.5 px-4 text-center w-36">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($programs as $index => $program)
                        @php
                            $sasaranUtama = $program->programSasaran->first();
                            $namaKelompok = $sasaranUtama?->kelompokSasaran?->jenisKelompok?->nama_jenis ?? '-';
                            $badgeClass = match($program->status) {
                                'Draft' => 'bg-amber-100 text-amber-800 border-amber-200',
                                'Dalam Proses' => 'bg-blue-100 text-blue-800 border-blue-200',
                                'Disetujui' => 'bg-[#D1FAE5] text-[#065F46] border-emerald-200',
                                default => 'bg-gray-100 text-gray-800 border-gray-200',
                            };
                        @endphp
                        <tr class="hover:bg-gray-50/60 transition-colors">
                            <td class="py-3.5 px-4 text-center font-medium text-gray-500">{{ $index + 1 }}</td>
                            <td class="py-3.5 px-4 font-semibold text-gray-800">
                                {{ $program->nama_program }}
                                <div class="text-xs font-normal text-gray-400">{{ $program->jenisBantuan->nama_bantuan ?? '-' }}</div>
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                {{ $program->wilayah->nama_wilayah ?? $program->wilayah->kabupaten_kota ?? $program->wilayah->provinsi ?? '-' }}
                            </td>
                            <td class="py-3.5 px-4">
                                <div>{{ $namaKelompok }}</div>
                                @if($sasaranUtama && $sasaranUtama->target_jumlah > 0)
                                    <span class="text-xs text-gray-400">Target: {{ number_format($sasaranUtama->target_jumlah, 0, ',', '.') }}</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 max-w-xs truncate" title="{{ $program->deskripsi }}">
                                {{ $program->deskripsi ?? '-' }}
                            </td>
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium border {{ $badgeClass }}">
                                    {{ $program->status ?? 'Draft' }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <!-- Lihat Detail -->
                                    <a href="{{ route('perencanaan-program.show', $program->id_program) }}" class="p-1.5 text-gray-500 hover:text-emerald-700 hover:bg-emerald-50 rounded-lg transition-colors" title="Lihat Detail">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                    </a>

                                    <!-- Edit -->
                                    <a href="{{ route('perencanaan-program.edit', $program->id_program) }}" class="p-1.5 text-blue-500 hover:text-blue-700 hover:bg-blue-50 rounded-lg transition-colors" title="Edit">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                        </svg>
                                    </a>

                                    <!-- Hapus -->
                                    <form action="{{ route('perencanaan-program.destroy', $program->id_program) }}" method="POST" onsubmit="return confirm('Hapus rencana program ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="p-1.5 text-red-500 hover:text-red-700 hover:bg-red-50 rounded-lg transition-colors" title="Hapus">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                            </svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-gray-400">
                                Belum ada data perencanaan program. Klik <strong>Buat Rencana Program</strong> untuk menambahkan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection