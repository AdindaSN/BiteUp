@extends('layouts.app')

@section('title', 'Edit Rencana Program - BiteUp')

@section('content')
<div class="space-y-6">

    <!-- Breadcrumb & Title -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <nav class="flex items-center gap-2 text-xs text-gray-500 mb-1">
                <span>Beranda</span>
                <svg class="w-3.5 h-3.5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
                <a href="{{ route('perencanaan-program.index') }}" class="hover:text-emerald-700">Perencanaan Program</a>
                <svg class="w-3.5 h-3.5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
                <span class="text-gray-700 font-medium">Edit Rencana</span>
            </nav>
            <h1 class="text-2xl font-bold text-gray-800 tracking-tight">Edit Rencana Program</h1>
            <p class="text-xs text-gray-500 mt-0.5">Perbarui rincian perencanaan, kelompok sasaran, atau status untuk <strong>{{ $program->nama_program }}</strong>.</p>
        </div>

        <a href="{{ route('perencanaan-program.index') }}" class="inline-flex items-center gap-2 px-3.5 py-2 bg-white hover:bg-gray-50 text-gray-700 text-sm font-medium rounded-lg border border-gray-300 shadow-sm">
            Kembali ke Daftar
        </a>
    </div>

    <!-- Error Alert -->
    @if ($errors->any())
        <div class="bg-red-50 border border-red-200 text-red-800 px-4 py-3.5 rounded-xl text-sm">
            <p class="font-semibold mb-1">Terdapat kesalahan pada isian formulir:</p>
            <ul class="list-disc list-inside text-xs space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Form Card -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="px-6 py-5 border-b border-gray-100 flex items-center gap-2.5">
            <div class="w-2 h-6 bg-[#10B981] rounded-full"></div>
            <h2 class="text-base font-semibold text-gray-800">Formulir Perubahan Rencana Program</h2>
        </div>

        <form action="{{ route('perencanaan-program.update', $program->id_program) }}" method="POST" class="p-6 sm:p-8 space-y-6">
            @csrf
            @method('PUT')

            <!-- Nama Program -->
            <div>
                <label for="nama_program" class="block text-sm font-semibold text-gray-700 mb-1.5">
                    Nama Program <span class="text-red-500">*</span>
                </label>
                <input
                    type="text"
                    name="nama_program"
                    id="nama_program"
                    value="{{ old('nama_program', $program->nama_program) }}"
                    required
                    class="w-full px-4 py-2.5 bg-white border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-[#10B981]"
                >
            </div>

            <!-- Jenis Bantuan & Wilayah -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="id_jenis_bantuan" class="block text-sm font-semibold text-gray-700 mb-1.5">
                        Jenis Bantuan <span class="text-red-500">*</span>
                    </label>
                    <select name="id_jenis_bantuan" id="id_jenis_bantuan" required class="w-full px-4 py-2.5 bg-white border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-[#10B981]">
                        <option value="">-- Pilih Jenis Bantuan --</option>
                        @foreach ($jenisBantuan as $jb)
                            <option value="{{ $jb->id_jenis_bantuan }}" @selected(old('id_jenis_bantuan', $program->id_jenis_bantuan) == $jb->id_jenis_bantuan)>
                                {{ $jb->nama_bantuan }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="id_wilayah" class="block text-sm font-semibold text-gray-700 mb-1.5">
                        Wilayah Sasaran <span class="text-red-500">*</span>
                    </label>
                    <select name="id_wilayah" id="id_wilayah" required class="w-full px-4 py-2.5 bg-white border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-[#10B981]">
                        <option value="">-- Pilih Wilayah --</option>
                        @foreach ($wilayahList as $wil)
                            <option value="{{ $wil->id_wilayah }}" @selected(old('id_wilayah', $program->id_wilayah) == $wil->id_wilayah)>
                                {{ $wil->nama_wilayah ?? $wil->kabupaten_kota ?? $wil->provinsi }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Kelompok Sasaran & Target Jumlah (PBI-030) -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="id_kelompok" class="block text-sm font-semibold text-gray-700 mb-1.5">
                        Kelompok Sasaran
                    </label>
                    <select name="id_kelompok" id="id_kelompok" class="w-full px-4 py-2.5 bg-white border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-[#10B981]">
                        <option value="">-- Pilih Kelompok Sasaran --</option>
                        @foreach ($kelompokList as $kel)
                            <option
                                value="{{ $kel->id_kelompok_sasaran }}"
                                data-wilayah="{{ $kel->id_wilayah }}"
                                data-jumlah="{{ $kel->jumlah ?? 0 }}"
                                @selected(old('id_kelompok', $selectedSasaran?->id_kelompok) == $kel->id_kelompok_sasaran)
                            >
                                {{ $kel->jenisKelompok->nama_jenis ?? 'Kelompok' }} - {{ $kel->wilayah->nama_wilayah ?? $kel->wilayah->kabupaten_kota ?? $kel->wilayah->provinsi ?? '' }} ({{ $kel->tahun ?? '-' }})
                            </option>
                        @endforeach
                    </select>
                    <p id="kelompok-info" class="text-xs text-gray-400 mt-1">Pilih wilayah terlebih dahulu untuk memfilter kelompok sasaran.</p>
                </div>

                <div>
                    <label for="target_jumlah" class="block text-sm font-semibold text-gray-700 mb-1.5">
                        Target Jumlah Penerima
                    </label>
                    <input
                        type="number"
                        name="target_jumlah"
                        id="target_jumlah"
                        min="1"
                        value="{{ old('target_jumlah', $selectedSasaran?->target_jumlah) }}"
                        placeholder="Contoh: 500"
                        class="w-full px-4 py-2.5 bg-white border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-[#10B981]"
                    >
                    <p id="target-helper" class="text-xs text-gray-400 mt-1">Isi jumlah target penerima manfaat dari kelompok sasaran.</p>
                </div>
            </div>

            <!-- Tanggal & Status -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                @php
                    $tglMulai = old('tanggal_mulai', $program->tanggal_mulai?->format('Y-m-d') ?? $program->tanggal_pelaksanaan?->format('Y-m-d'));
                    $tglSelesai = old('tanggal_selesai', $program->tanggal_selesai?->format('Y-m-d'));
                @endphp
                <div>
                    <label for="tanggal_mulai" class="block text-sm font-semibold text-gray-700 mb-1.5">
                        Tanggal Mulai <span class="text-red-500">*</span>
                    </label>
                    <input
                        type="date"
                        name="tanggal_mulai"
                        id="tanggal_mulai"
                        value="{{ $tglMulai }}"
                        required
                        class="w-full px-4 py-2.5 bg-white border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-[#10B981]"
                    >
                </div>

                <div>
                    <label for="tanggal_selesai" class="block text-sm font-semibold text-gray-700 mb-1.5">
                        Tanggal Selesai
                    </label>
                    <input
                        type="date"
                        name="tanggal_selesai"
                        id="tanggal_selesai"
                        value="{{ $tglSelesai }}"
                        class="w-full px-4 py-2.5 bg-white border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-[#10B981]"
                    >
                </div>

                <div>
                    <label for="status" class="block text-sm font-semibold text-gray-700 mb-1.5">
                        Status Perencanaan <span class="text-red-500">*</span>
                    </label>
                    <select name="status" id="status" required class="w-full px-4 py-2.5 bg-white border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-[#10B981]">
                        <option value="Draft" @selected(old('status', $program->status) == 'Draft')>Draft</option>
                        <option value="Aktif" @selected(old('status', $program->status) == 'Aktif')>Aktif</option>
                    </select>
                </div>
            </div>

            <!-- Rencana Kegiatan / Deskripsi -->
            <div>
                <label for="deskripsi" class="block text-sm font-semibold text-gray-700 mb-1.5">
                    Rencana Kegiatan / Deskripsi
                </label>
                <textarea
                    name="deskripsi"
                    id="deskripsi"
                    rows="4"
                    class="w-full px-4 py-2.5 bg-white border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-[#10B981]"
                >{{ old('deskripsi', $program->deskripsi) }}</textarea>
            </div>

            <!-- Actions -->
            <div class="pt-4 border-t border-gray-100 flex items-center justify-end gap-3">
                <a href="{{ route('perencanaan-program.index') }}" class="px-5 py-2.5 rounded-lg border border-gray-300 text-gray-700 bg-white hover:bg-gray-50 text-sm font-medium">
                    Batal
                </a>
                <button type="submit" class="px-6 py-2.5 rounded-lg bg-[#10B981] hover:bg-[#059669] text-white text-sm font-semibold shadow-sm">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>

</div>

<script>
    (function () {
        const wilayahSelect = document.getElementById('id_wilayah');
        const kelompokSelect = document.getElementById('id_kelompok');
        const targetHelper = document.getElementById('target-helper');
        const kelompokInfo = document.getElementById('kelompok-info');
        const allOptions = Array.from(kelompokSelect.querySelectorAll('option[data-wilayah]'));

        function filterKelompok() {
            const selectedWilayah = wilayahSelect.value;
            const currentVal = kelompokSelect.value;
            let visibleCount = 0;

            allOptions.forEach(opt => {
                const match = !selectedWilayah || opt.dataset.wilayah === selectedWilayah;
                opt.hidden = !match;
                if (match) visibleCount++;
            });

            if (selectedWilayah && currentVal) {
                const activeOpt = kelompokSelect.querySelector(`option[value="${currentVal}"]`);
                if (activeOpt && activeOpt.hidden) {
                    kelompokSelect.value = '';
                }
            }

            if (selectedWilayah) {
                kelompokInfo.textContent = visibleCount > 0
                    ? `Menampilkan ${visibleCount} kelompok sasaran sesuai wilayah yang dipilih.`
                    : 'Belum ada kelompok sasaran terdaftar untuk wilayah ini.';
            } else {
                kelompokInfo.textContent = 'Pilih wilayah terlebih dahulu untuk memfilter kelompok sasaran.';
            }
            updateTargetHelper();
        }

        function updateTargetHelper() {
            const selectedOpt = kelompokSelect.options[kelompokSelect.selectedIndex];
            const jml = selectedOpt?.dataset?.jumlah;
            if (jml && Number(jml) > 0) {
                targetHelper.textContent = `Total data kelompok sasaran ini: ${Number(jml).toLocaleString('id-ID')} jiwa/KK.`;
            } else {
                targetHelper.textContent = 'Isi jumlah target penerima manfaat dari kelompok sasaran.';
            }
        }

        wilayahSelect.addEventListener('change', filterKelompok);
        kelompokSelect.addEventListener('change', updateTargetHelper);
        filterKelompok();
    })();
</script>
@endsection