<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Hasil Monitoring - {{ $labelPeriode }}</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            color: #1e293b;
            margin: 0;
            padding: 16px;
        }
        .header {
            border-bottom: 2px solid #527653;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .header h1 {
            margin: 0;
            font-size: 16px;
            color: #1e3a24;
        }
        .header p {
            margin: 3px 0 0 0;
            font-size: 10px;
            color: #475569;
        }
        .summary-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 8px 0;
            margin: 0 -8px 14px -8px;
        }
        .summary-box {
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 8px 10px;
            background: #f8fafc;
            width: 25%;
        }
        .summary-label {
            font-size: 8px;
            text-transform: uppercase;
            color: #64748b;
            font-weight: bold;
        }
        .summary-value {
            font-size: 15px;
            font-weight: bold;
            color: #0f172a;
            margin-top: 4px;
        }
        .summary-green { color: #527653; }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
        }
        .data-table th {
            background-color: #527653;
            color: #ffffff;
            text-align: left;
            padding: 7px 6px;
            font-size: 9px;
            border: 1px solid #527653;
        }
        .data-table td {
            padding: 6px;
            border: 1px solid #cbd5e1;
            vertical-align: top;
        }
        .data-table tr:nth-child(even) td {
            background-color: #f8fafc;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .tfoot-row td {
            background-color: #e8f1e8 !important;
            font-weight: bold;
            border-top: 2px solid #527653;
        }
        .empty-box {
            border: 1px dashed #94a3b8;
            padding: 20px;
            text-align: center;
            color: #64748b;
            margin-top: 10px;
        }
        .footer {
            margin-top: 16px;
            font-size: 8.5px;
            color: #64748b;
            text-align: right;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>LAPORAN HASIL MONITORING PROGRAM KETAHANAN PANGAN</h1>
        <p>Sistem Informasi BiteUp — Badan Pangan Nasional | <strong>Periode: {{ $labelPeriode }}</strong></p>
        <p>Tanggal Cetak: {{ $tanggalCetak }}</p>
    </div>

    <table class="summary-table">
        <tr>
            <td class="summary-box">
                <div class="summary-label">Total Program</div>
                <div class="summary-value">{{ number_format($totalProgram, 0, ',', '.') }}</div>
            </td>
            <td class="summary-box">
                <div class="summary-label">Total Target Sasaran</div>
                <div class="summary-value">{{ number_format($totalTarget, 0, ',', '.') }}</div>
            </td>
            <td class="summary-box">
                <div class="summary-label">Total Realisasi</div>
                <div class="summary-value summary-green">{{ number_format($totalRealisasi, 0, ',', '.') }}</div>
            </td>
            <td class="summary-box">
                <div class="summary-label">Capaian Realisasi</div>
                <div class="summary-value summary-green">{{ number_format($persentaseCapaian, 1, ',', '.') }}%</div>
            </td>
        </tr>
    </table>

    @if($rekapProgram->isEmpty())
        <div class="empty-box">
            Tidak terdapat data monitoring program pada periode {{ $labelPeriode }}.
        </div>
    @else
        <table class="data-table">
            <thead>
                <tr>
                    <th class="text-center" style="width: 4%;">No</th>
                    <th style="width: 22%;">Nama Program</th>
                    <th style="width: 14%;">Jenis Bantuan</th>
                    <th style="width: 17%;">Wilayah</th>
                    <th style="width: 14%;">Jadwal</th>
                    <th class="text-right" style="width: 8%;">Target</th>
                    <th class="text-right" style="width: 8%;">Realisasi</th>
                    <th class="text-right" style="width: 6%;">Capaian</th>
                    <th class="text-center" style="width: 7%;">Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($rekapProgram as $index => $row)
                    <tr>
                        <td class="text-center">{{ $index + 1 }}</td>
                        <td><strong>{{ $row['nama_program'] }}</strong></td>
                        <td>{{ $row['jenis_bantuan'] }}</td>
                        <td>
                            {{ $row['wilayah'] }}<br>
                            <span style="font-size: 8.5px; color: #64748b;">{{ $row['provinsi'] }}</span>
                        </td>
                        <td>{{ $row['jadwal'] }}</td>
                        <td class="text-right">{{ number_format($row['target'], 0, ',', '.') }}</td>
                        <td class="text-right">{{ number_format($row['realisasi'], 0, ',', '.') }}</td>
                        <td class="text-right">{{ number_format($row['capaian'], 1, ',', '.') }}%</td>
                        <td class="text-center">{{ $row['status'] }}</td>
                    </tr>
                @endforeach
                <tr class="tfoot-row">
                    <td colspan="5" class="text-right">TOTAL KESELURUHAN</td>
                    <td class="text-right">{{ number_format($totalTarget, 0, ',', '.') }}</td>
                    <td class="text-right">{{ number_format($totalRealisasi, 0, ',', '.') }}</td>
                    <td class="text-right">{{ number_format($persentaseCapaian, 1, ',', '.') }}%</td>
                    <td></td>
                </tr>
            </tbody>
        </table>
    @endif

    <div class="footer">
        Dokumen ini dihasilkan otomatis oleh sistem BiteUp pada {{ $tanggalCetak }}.
    </div>
</body>
</html>