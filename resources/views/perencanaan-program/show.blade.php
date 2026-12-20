@extends('layouts.app')

@section('title', 'Detail Rencana Program - BiteUp')

@section('content')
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

<div class="max-w-4xl mx-auto space-y-6">

    <!-- Breadcrumb & Title -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <nav class="flex items-center gap-2 text-xs text-gray-500 mb-1">
                <span>Beranda</span>
                <svg class="w-3.5 h-3.5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
                <a href="{{ route('perencanaan-program.index') }}" class="hover:text-[#10B981] transition">Perencanaan Program</a>
                <svg class="w-3.5 h-3.5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
                <span class="text-gray-700 font-medium">Detail</span>
            </nav>
            <h1 class="text-2xl font-bold text-gray-800 tracking-tight">Detail Rencana Program</h1>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('perencanaan-program.index') }}" class="inline-flex items-center gap-2 px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium rounded-lg transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                <span>Kembali</span>
            </a>
            <a href="{{ route('perencanaan-program.edit', $program->id_program) }}" class="inline-flex items-center gap-2 px-4 py-2 bg-[#10B981] hover:bg-[#059669] text-white text-sm font-semibold rounded-lg shadow-sm transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                </svg>
                <span>Edit</span>
            </a>
        </div>
    </div>

    <!-- Detail Card -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="px-6 py-5 border-b border-gray-100 bg-gray-50/50 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-lg font-bold text-gray-800">{{ $program->nama_program }}</h2>
                <p class="text-xs text-gray-500 mt-0.5">{{ $program->jenisBantuan->nama_bantuan ?? '-' }}</p>
            </div>
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold border self-start sm:self-auto {{ $badgeClass }}">
                {{ $program->status ?? 'Draft' }}
            </span>
        </div>

        <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6 text-sm">
            <div>
                <p class="text-xs font-medium text-gray-400 uppercase tracking-wider mb-1">Wilayah Sasaran</p>
                <p class="font-semibold text-gray-800">
                    {{ $program->wilayah->kabupaten_kota ? $program->wilayah->kabupaten_kota . ', ' . $program->wilayah->provinsi : ($program->wilayah->provinsi ?? '-') }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium text-gray-400 uppercase tracking-wider mb-1">Kelompok Sasaran</p>
                <p class="font-semibold text-gray-800">{{ $namaKelompok }}</p>
                @if($sasaranUtama && $sasaranUtama->target_jumlah > 0)
                    <p class="text-xs text-gray-500 mt-0.5">Target Penerima: {{ number_format($sasaranUtama->target_jumlah, 0, ',', '.') }}</p>
                @endif
            </div>

            <div>
                <p class="text-xs font-medium text-gray-400 uppercase tracking-wider mb-1">Tanggal Mulai</p>
                <p class="font-semibold text-gray-800">
                    {{ $program->tanggal_mulai ? \Carbon\Carbon::parse($program->tanggal_mulai)->translatedFormat('d F Y') : '-' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium text-gray-400 uppercase tracking-wider mb-1">Tanggal Selesai</p>
                <p class="font-semibold text-gray-800">
                    {{ $program->tanggal_selesai ? \Carbon\Carbon::parse($program->tanggal_selesai)->translatedFormat('d F Y') : '-' }}
                </p>
            </div>

            <div class="md:col-span-2">
                <p class="text-xs font-medium text-gray-400 uppercase tracking-wider mb-1">Rencana Kegiatan / Deskripsi</p>
                <div class="p-4 bg-gray-50 border border-gray-100 rounded-lg text-gray-700 leading-relaxed">
                    {{ $program->deskripsi ?? 'Belum ada deskripsi rencana kegiatan.' }}
                </div>
            </div>
        </div>
    </div>

</div>
@endsection