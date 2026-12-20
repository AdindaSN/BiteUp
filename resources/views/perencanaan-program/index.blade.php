@extends('layouts.app')

@section('title', 'Perencanaan Program - BiteUp')
@section('breadcrumb', 'Perencanaan Program')
@section('page_title', 'Perencanaan Program')

@section('content')
    <style>
        .pp-top-header {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }
        .pp-breadcrumb {
            font-size: 12px;
            color: #6b7280;
            margin-bottom: 4px;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .pp-heading {
            font-size: 24px;
            font-weight: 700;
            color: #1f2937;
            line-height: 1.25;
            margin: 0;
        }
        .pp-card {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            padding: 20px;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
        }
        .pp-toolbar-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
            margin-bottom: 18px;
        }
        .pp-search-form {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
            flex: 1 1 auto;
            min-width: 0;
        }
        .pp-select {
            height: 38px;
            padding: 0 12px;
            font-size: 13px;
            color: #1f2937;
            border: 1px solid #d1d5db;
            border-radius: 10px;
            background-color: #fff;
            cursor: pointer;
            min-width: 140px;
            max-width: 185px;
        }
        .pp-select:focus {
            outline: none;
            border-color: #315B46;
            box-shadow: 0 0 0 3px rgba(49, 91, 70, 0.12);
        }
        .pp-search {
            flex: 1 1 180px;
            min-width: 160px;
            max-width: 240px;
        }
        .pp-search input {
            width: 100%;
            height: 38px;
            padding: 0 12px 0 36px;
            font-size: 13px;
            color: #1f2937;
            border: 1px solid #d1d5db;
            border-radius: 10px;
            background-color: #fff;
            background-image: url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='15' height='15' fill='none' stroke='%239ca3af' stroke-width='2' viewBox='0 0 24 24'><circle cx='11' cy='11' r='7'/><path d='m20 20-3.5-3.5'/></svg>");
            background-repeat: no-repeat;
            background-position: 11px center;
        }
        .pp-search input:focus {
            outline: none;
            border-color: #315B46;
            box-shadow: 0 0 0 3px rgba(49, 91, 70, 0.12);
        }
        .pp-btn-filter {
            height: 38px;
            padding: 0 18px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            color: #ffffff;
            background: #133123;
            border: none;
            cursor: pointer;
            white-space: nowrap;
            transition: background 0.15s ease;
        }
        .pp-btn-filter:hover { background: #1d4633; }
        .pp-btn-reset {
            display: inline-flex;
            align-items: center;
            height: 38px;
            padding: 0 14px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 500;
            color: #4b5563;
            background: #f3f4f6;
            border: 1px solid #e5e7eb;
            text-decoration: none;
            white-space: nowrap;
        }
        .pp-btn-reset:hover { background: #e5e7eb; }
        .pp-total-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            height: 38px;
            padding: 0 14px;
            border-radius: 10px;
            background: #f8fafc;
            border: 1px solid #e5e7eb;
            font-size: 12.5px;
            color: #6b7280;
            white-space: nowrap;
            flex-shrink: 0;
        }
        .pp-total-badge strong {
            color: #111827;
            font-weight: 700;
        }

        .pp-wrap { width: 100%; overflow-x: auto; }
        .pp-table {
            width: 100%;
            table-layout: fixed;
            border-collapse: separate;
            border-spacing: 0;
            font-size: 13px;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
        }
        .pp-table th {
            text-align: left;
            background: #f8fafc;
            color: #475569;
            font-size: 11.5px;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            font-weight: 700;
            padding: 12px 8px;
            border-bottom: 1px solid #e2e8f0;
            white-space: nowrap;
        }
        .pp-table td {
            padding: 12px 8px;
            border-top: 1px solid #f1f5f9;
            color: #1f2937;
            vertical-align: middle;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        .pp-table tbody tr:first-child td { border-top: 0; }
        .pp-table tbody tr:hover td { background: #f8fafc; }
        .pp-center { text-align: center !important; }
        .pp-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 11.5px;
            font-weight: 600;
            white-space: nowrap;
            border: 1px solid transparent;
        }
        .pp-badge-draft { background: #fef3c7; color: #92400e; border-color: #fde68a; }
        .pp-badge-proses { background: #dbeafe; color: #1e40af; border-color: #bfdbfe; }
        .pp-badge-disetujui { background: #dcfce7; color: #166534; border-color: #bbf7d0; }
        .pp-badge-default { background: #f3f4f6; color: #374151; border-color: #e5e7eb; }
        .pp-empty { text-align: center; padding: 36px 14px !important; color: #6b7280; }
        .pp-actions {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            white-space: nowrap;
        }
        .pp-btn-detail, .pp-btn-edit, .pp-btn-delete {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            flex-shrink: 0;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.15s ease;
            text-decoration: none;
        }
        .pp-btn-detail { background: #f0fdf4; color: #15803d; border: 1px solid #dcfce7; }
        .pp-btn-detail:hover { background: #dcfce7; color: #166534; }
        .pp-btn-edit { background: #eff6ff; color: #2563eb; border: 1px solid #dbeafe; }
        .pp-btn-edit:hover { background: #dbeafe; color: #1d4ed8; }
        .pp-btn-delete { background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; }
        .pp-btn-delete:hover { background: #fee2e2; color: #b91c1c; }

        @media (min-width: 1100px) {
            .pp-toolbar-row { flex-wrap: nowrap; }
            .pp-search-form { flex-wrap: nowrap; }
        }
    </style>

    <!-- HEADER HALAMAN -->
    <div class="pp-top-header">
        <div>
            <div class="pp-breadcrumb">
                <span>Beranda</span>
                <span>&rsaquo;</span>
                <span>Program</span>
                <span>&rsaquo;</span>
                <span style="color: #374151; font-weight: 500;">Perencanaan Program</span>
            </div>
            <h1 class="pp-heading">Perencanaan Program</h1>
        </div>

        <a href="{{ route('perencanaan-program.create') }}"
           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-semibold text-white bg-[#5D8A66] hover:bg-[#4b7253] shadow-sm transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
            </svg>
            <span>Buat Rencana Program</span>
        </a>
    </div>

    <!-- FLASH SUCCESS -->
    @if(session('success'))
        <div class="pp-flash-alert mb-4 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs sm:text-sm font-medium flex items-center justify-between gap-3 shadow-sm transition-all duration-300">
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-emerald-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.closest('.pp-flash-alert').remove()" class="text-emerald-600 hover:text-emerald-900 font-bold text-base leading-none cursor-pointer" title="Tutup">&times;</button>
        </div>
    @endif

    <!-- MAIN CARD -->
    <div class="pp-card">
        <div class="pp-toolbar-row">
            <form action="{{ route('perencanaan-program.index') }}" method="GET" class="pp-search-form">
                <select name="id_wilayah" class="pp-select">
                    <option value="">Semua Wilayah</option>
                    @foreach ($wilayahList as $wil)
                        <option value="{{ $wil->id_wilayah }}" @selected(($selectedWilayah ?? '') == $wil->id_wilayah)>
                            {{ $wil->nama_wilayah ?? $wil->kabupaten_kota ?? $wil->provinsi }}
                        </option>
                    @endforeach
                </select>

                <select name="status" class="pp-select">
                    <option value="">Semua Status</option>
                    <option value="Draft" @selected(($status ?? '') == 'Draft')>Draft</option>
                    <option value="Dalam Proses" @selected(($status ?? '') == 'Dalam Proses')>Dalam Proses</option>
                    <option value="Disetujui" @selected(($status ?? '') == 'Disetujui')>Disetujui</option>
                </select>

                <div class="pp-search">
                    <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="Cari rencana program...">
                </div>

                <button type="submit" class="pp-btn-filter">Filter</button>

                @if(!empty($search) || !empty($status) || !empty($selectedWilayah))
                    <a href="{{ route('perencanaan-program.index') }}" class="pp-btn-reset">Reset</a>
                @endif
            </form>

            <div class="pp-total-badge">
                Total: <strong>{{ $programs->total() }}</strong> Rencana Program
            </div>
        </div>

        <div class="pp-wrap">
            <table class="pp-table">
                <thead>
                    <tr>
                        <th style="width: 48px;" class="pp-center">No</th>
                        <th style="width: 24%;">Program</th>
                        <th style="width: 15%;">Wilayah</th>
                        <th style="width: 18%;">Kelompok Sasaran</th>
                        <th style="width: 18%;">Rencana Kegiatan</th>
                        <th style="width: 118px;" class="pp-center">Status</th>
                        <th style="width: 126px;" class="pp-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($programs as $index => $program)
                        @php
                            $sasaranUtama = $program->programSasaran->first();
                            $namaKelompok = $sasaranUtama?->kelompokSasaran?->jenisKelompok?->nama_jenis ?? '-';
                            $badgeClass = match($program->status) {
                                'Draft' => 'pp-badge-draft',
                                'Dalam Proses' => 'pp-badge-proses',
                                'Disetujui' => 'pp-badge-disetujui',
                                default => 'pp-badge-default',
                            };
                        @endphp
                        <tr>
                            <td class="pp-center" style="color: #6b7280; font-weight: 500;">{{ $programs->firstItem() + $index }}</td>
                            <td>
                                <div style="font-weight: 600; color: #1f2937; line-height: 1.35;">{{ $program->nama_program }}</div>
                                <div style="font-size: 11.5px; color: #6b7280; margin-top: 2px;">{{ $program->jenisBantuan->nama_bantuan ?? '-' }}</div>
                            </td>
                            <td>
                                {{ $program->wilayah->nama_wilayah ?? $program->wilayah->kabupaten_kota ?? $program->wilayah->provinsi ?? '-' }}
                            </td>
                            <td>
                                <div style="color: #1f2937; line-height: 1.35;">{{ $namaKelompok }}</div>
                                @if($sasaranUtama && $sasaranUtama->target_jumlah > 0)
                                    <div style="font-size: 11.5px; color: #6b7280; margin-top: 2px;">
                                        Target: {{ number_format($sasaranUtama->target_jumlah, 0, ',', '.') }}
                                    </div>
                                @endif
                            </td>
                            <td style="color: #4b5563; line-height: 1.35;">
                                {{ $program->deskripsi ?? '-' }}
                            </td>
                            <td class="pp-center">
                                <span class="pp-badge {{ $badgeClass }}">
                                    {{ $program->status ?? 'Draft' }}
                                </span>
                            </td>
                            <td class="pp-center">
                                <div class="pp-actions">
                                    <!-- Lihat Detail -->
                                    <a href="{{ route('perencanaan-program.show', $program->id_program) }}"
                                       title="Lihat Detail"
                                       class="pp-btn-detail">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                    </a>

                                    <!-- Edit -->
                                    <a href="{{ route('perencanaan-program.edit', $program->id_program) }}"
                                       title="Edit Data"
                                       class="pp-btn-edit">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                        </svg>
                                    </a>

                                    <!-- Hapus -->
                                    <button type="button"
                                            title="Hapus Data"
                                            onclick="openDeleteModal('{{ route('perencanaan-program.destroy', $program->id_program) }}', '{{ addslashes($program->nama_program) }}')"
                                            class="pp-btn-delete">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                        </svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="pp-empty">
                                Belum ada data perencanaan program. Klik <strong>Buat Rencana Program</strong> untuk menambahkan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div style="margin-top: 16px;">
            {{ $programs->links('vendor.pagination.biteup') }}
        </div>
    </div>

    <!-- MODAL KONFIRMASI HAPUS -->
    <div id="deleteModal" onclick="if(event.target === this) closeDeleteModal()" style="display: none; position: fixed; inset: 0; z-index: 9999; align-items: center; justify-content: center; background: rgba(0,0,0,0.45); padding: 16px;">
        <div style="background: #fff; border-radius: 16px; max-width: 440px; width: 100%; padding: 24px; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1); border: 1px solid #f3f4f6;">
            <div style="display: flex; align-items: flex-start; gap: 14px;">
                <div style="width: 40px; height: 40px; border-radius: 12px; background: #fef2f2; border: 1px solid #fee2e2; display: flex; align-items: center; justify-content: center; flex-shrink: 0; color: #dc2626;">
                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
                <div style="flex: 1;">
                    <h3 style="font-size: 16px; font-weight: 700; color: #29352E; margin: 0;">Konfirmasi Hapus Data</h3>
                    <p style="font-size: 13px; color: #6b7280; margin-top: 6px; line-height: 1.5;">
                        Apakah Anda yakin ingin menghapus rencana program <strong id="deleteTargetName" style="color: #1f2937;"></strong>? Tindakan ini tidak dapat dibatalkan.
                    </p>
                </div>
            </div>

            <form id="deleteForm" method="POST" action="" style="margin-top: 22px; display: flex; align-items: center; justify-content: flex-end; gap: 10px;">
                @csrf
                @method('DELETE')

                <button type="button"
                        onclick="closeDeleteModal()"
                        style="padding: 8px 16px; border-radius: 10px; font-size: 13px; font-weight: 500; color: #374151; background: #f3f4f6; border: 1px solid #e5e7eb; cursor: pointer;">
                    Batal
                </button>
                <button type="submit"
                        style="padding: 8px 16px; border-radius: 10px; font-size: 13px; font-weight: 600; color: #fff; background: #dc2626; border: none; cursor: pointer;">
                    Ya, Hapus
                </button>
            </form>
        </div>
    </div>

    <script>
        function openDeleteModal(actionUrl, nama) {
            document.getElementById('deleteForm').action = actionUrl;
            document.getElementById('deleteTargetName').textContent = nama;
            document.getElementById('deleteModal').style.display = 'flex';
        }

        function closeDeleteModal() {
            document.getElementById('deleteModal').style.display = 'none';
        }

        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('.pp-flash-alert').forEach(function (alert) {
                setTimeout(function () {
                    alert.style.opacity = '0';
                    alert.style.transform = 'translateY(-6px)';
                    setTimeout(function () {
                        alert.remove();
                    }, 300);
                }, 2500);
            });
        });
    </script>
@endsection