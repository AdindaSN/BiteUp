@extends('layouts.app')

@section('title', 'Edit Rencana Program - BiteUp')

@section('content')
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
                <span class="text-gray-700 font-medium">Edit Rencana</span>
            </nav>
            <h1 class="text-2xl font-bold text-gray-800 tracking-tight">Edit Rencana Program</h1>
        </div>

        <a href="{{ route('perencanaan-program.index') }}" class="inline-flex items-center gap-2 px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium rounded-lg transition self-start sm:self-auto">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            <span>Kembali</span>
        </a>
    </div>

    <!-- Error Validation Summary -->
    @if ($errors->any())
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3.5 rounded-xl text-sm shadow-sm">
            <p class="font-semibold mb-1">Periksa kembali input Anda:</p>
            <ul class="list-disc list-inside space-y-0.5 text-xs">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Form Card -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/50">
            <h2 class="text-sm font-semibold text-gray-800">Perbarui Rencana Program Bantuan</h2>
            <p class="text-xs text-gray-500 mt-0.5">Ubah detail program, wilayah/kelompok sasaran, atau perbarui status perencanaan.</p>
        </div>

        <form action="{{ route('perencanaan-program.update', $program->id_program) }}" method="POST" class="p-6 space-y-5">
            @csrf
            @method('PUT')

            <!-- Nama Program -->
            <div>
                <label for="nama_program" class="block text-sm font-medium text-gray-700 mb-1.5">
                    Nama Program <span class="text-red-500">*</span>
                </label>
                <input
                    type="text"
                    name="nama_program"
                    id="nama_program"
                    value="{{ old('nama_program', $program->nama_program) }}"
                    required
                    class="w-full px-4 py-2.5 bg-white border @error('nama_program') border-red-400 @else border-gray-300 @enderror rounded-lg text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-[#10B981] focus:border-transparent"
                >
                @error('nama_program')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <!-- Jenis Bantuan & Wilayah -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label for="id_jenis_bantuan" class="block text-sm font-medium text-gray-700 mb-1.5">
                        Jenis Bantuan <span class="text-red-500">*</span>
                    </label>
                    <select
                        name="id_jenis_bantuan"
                        id="id_jenis_bantuan"
                        required
                        class="w-full px-4 py-2.5 bg-white border @error('id_jenis_bantuan') border-red-400 @else border-gray-300 @enderror rounded-lg text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-[#10B981]"
                    >
                        <option value="">-- Pilih Jenis Bantuan --</option>
                        @foreach ($jenisBantuan as $jb)
                            <option value="{{ $jb->id_jenis_bantuan }}" @selected(old('id_jenis_bantuan', $program->id_jenis_bantuan) == $jb->id_jenis_bantuan)>
                                {{ $jb->nama_bantuan }}
                            </option>
                        @endforeach
                    </select>
                    @error('id_jenis_bantuan')
                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="id_wilayah" class="block text-sm font-medium text-gray-700 mb-1.5">
                        Wilayah Sasaran <span class="text-red-500">*</span>
                    </label>
                    <select
                        name="id_wilayah"
                        id="id_wilayah"
                        required
                        class="w-full px-4 py-2.5 bg-white border @error('id_wilayah') border-red-400 @else border-gray-300 @enderror rounded-lg text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-[#10B981]"
                    >
                        <option value="">-- Pilih Wilayah --</option>
                        @foreach ($wilayahList as $wil)
                            <option value="{{ $wil->id_wilayah }}" @selected(old('id_wilayah', $program->id_wilayah) == $wil->id_wilayah)>
                                {{ $wil->kabupaten_kota ? $wil->kabupaten_kota . ', ' . $wil->provinsi : $wil->provinsi }}
                            </option>
                        @endforeach
                    </select>
                    @error('id_wilayah')
                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Kelompok Sasaran & Target Jumlah -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label for="id_kelompok" class="block text-sm font-medium text-gray-700 mb-1.5">
                        Kelompok Sasaran
                    </label>
                    <select
                        name="id_kelompok"
                        id="id_kelompok"
                        class="w-full px-4 py-2.5 bg-white border @error('id_kelompok') border-red-400 @else border-gray-300 @enderror rounded-lg text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-[#10B981]"
                    >
                        <option value="">-- Pilih Kelompok Sasaran --</option>
                        @foreach ($kelompokList as $kel)
                            <option
                                value="{{ $kel->id_kelompok_sasaran }}"
                                data-wilayah="{{ $kel->id_wilayah }}"
                                @selected(old('id_kelompok', $selectedSasaran?->id_kelompok) == $kel->id_kelompok_sasaran)
                            >
                                {{ $kel->jenisKelompok->nama_jenis ?? 'Kelompok' }} — {{ $kel->wilayah->kabupaten_kota ?? $kel->wilayah->provinsi ?? '' }} ({{ number_format($kel->jumlah ?? 0, 0, ',', '.') }})
                            </option>
                        @endforeach
                    </select>
                    <p class="text-[11px] text-gray-400 mt-1">Otomatis difilter berdasarkan wilayah sasaran yang dipilih.</p>
                    @error('id_kelompok')
                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="target_jumlah" class="block text-sm font-medium text-gray-700 mb-1.5">
                        Target Jumlah Penerima
                    </label>
                    <input
                        type="number"
                        name="target_jumlah"
                        id="target_jumlah"
                        min="1"
                        value="{{ old('target_jumlah', $selectedSasaran?->target_jumlah) }}"
                        placeholder="Contoh: 500"
                        class="w-full px-4 py-2.5 bg-white border @error('target_jumlah') border-red-400 @else border-gray-300 @enderror rounded-lg text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-[#10B981]"
                    >
                    @error('target_jumlah')
                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Periode & Status (3 opsi sesuai mockup) -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                <div>
                    <label for="tanggal_mulai" class="block text-sm font-medium text-gray-700 mb-1.5">
                        Tanggal Mulai <span class="text-red-500">*</span>
                    </label>
                    <input
                        type="date"
                        name="tanggal_mulai"
                        id="tanggal_mulai"
                        value="{{ old('tanggal_mulai', $program->tanggal_mulai ? \Carbon\Carbon::parse($program->tanggal_mulai)->format('Y-m-d') : '') }}"
                        required
                        class="w-full px-4 py-2.5 bg-white border @error('tanggal_mulai') border-red-400 @else border-gray-300 @enderror rounded-lg text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-[#10B981]"
                    >
                    @error('tanggal_mulai')
                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="tanggal_selesai" class="block text-sm font-medium text-gray-700 mb-1.5">
                        Tanggal Selesai
                    </label>
                    <input
                        type="date"
                        name="tanggal_selesai"
                        id="tanggal_selesai"
                        value="{{ old('tanggal_selesai', $program->tanggal_selesai ? \Carbon\Carbon::parse($program->tanggal_selesai)->format('Y-m-d') : '') }}"
                        class="w-full px-4 py-2.5 bg-white border @error('tanggal_selesai') border-red-400 @else border-gray-300 @enderror rounded-lg text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-[#10B981]"
                    >
                    @error('tanggal_selesai')
                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="status" class="block text-sm font-medium text-gray-700 mb-1.5">
                        Status <span class="text-red-500">*</span>
                    </label>
                    <select
                        name="status"
                        id="status"
                        required
                        class="w-full px-4 py-2.5 bg-white border @error('status') border-red-400 @else border-gray-300 @enderror rounded-lg text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-[#10B981]"
                    >
                        <option value="Draft" @selected(old('status', $program->status) == 'Draft')>Draft</option>
                        <option value="Dalam Proses" @selected(old('status', $program->status) == 'Dalam Proses')>Dalam Proses</option>
                        <option value="Disetujui" @selected(old('status', $program->status) == 'Disetujui')>Disetujui</option>
                    </select>
                    @error('status')
                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Rencana Kegiatan / Deskripsi -->
            <div>
                <label for="deskripsi" class="block text-sm font-medium text-gray-700 mb-1.5">
                    Rencana Kegiatan / Deskripsi
                </label>
                <textarea
                    name="deskripsi"
                    id="deskripsi"
                    rows="4"
                    class="w-full px-4 py-2.5 bg-white border @error('deskripsi') border-red-400 @else border-gray-300 @enderror rounded-lg text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-[#10B981]"
                >{{ old('deskripsi', $program->deskripsi) }}</textarea>
                @error('deskripsi')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <!-- Actions -->
            <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100">
                <a href="{{ route('perencanaan-program.index') }}" class="px-5 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium rounded-lg transition">
                    Batal
                </a>
                <button type="submit" class="px-5 py-2.5 bg-[#10B981] hover:bg-[#059669] text-white text-sm font-semibold rounded-lg shadow-sm shadow-[#10B981]/25 transition">
                    Perbarui Rencana
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Filter otomatis Kelompok Sasaran sesuai Wilayah -->
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const wilayahSelect = document.getElementById('id_wilayah');
        const kelompokSelect = document.getElementById('id_kelompok');
        const allOptions = Array.from(kelompokSelect.querySelectorAll('option[data-wilayah]'));

        function filterKelompok() {
            const selectedWilayah = wilayahSelect.value;
            const currentValue = kelompokSelect.value;
            let currentStillValid = false;

            allOptions.forEach(option => {
                const match = !selectedWilayah || option.dataset.wilayah === selectedWilayah;
                option.hidden = !match;
                option.disabled = !match;
                if (match && option.value === currentValue) {
                    currentStillValid = true;
                }
            });

            if (currentValue && !currentStillValid) {
                kelompokSelect.value = '';
            }
        }

        wilayahSelect.addEventListener('change', filterKelompok);
        filterKelompok();
    });
</script>
@endsection