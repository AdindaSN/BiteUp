<?php

namespace App\Exports;

use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Shuchkin\SimpleXLSXGen;

class LaporanMonitoringExport
{
    public function __construct(
        private Collection $rekapProgram,
        private string $labelPeriode,
        private int $totalTarget,
        private int $totalRealisasi,
        private float $persentaseCapaian
    ) {}

    public function download(string $fileName): Response
    {
        $rows = [
            ['<style font-size="13"><b>LAPORAN HASIL MONITORING PROGRAM - BITEUP</b></style>'],
            ['<i>Periode: ' . $this->labelPeriode . ' | Dicetak: ' . now('Asia/Jakarta')->format('d/m/Y H:i') . ' WIB</i>'],
            [],
            [
                '<style bgcolor="#527653" color="#FFFFFF"><center><b>No</b></center></style>',
                '<style bgcolor="#527653" color="#FFFFFF"><b>Nama Program</b></style>',
                '<style bgcolor="#527653" color="#FFFFFF"><b>Jenis Bantuan</b></style>',
                '<style bgcolor="#527653" color="#FFFFFF"><b>Kabupaten/Kota</b></style>',
                '<style bgcolor="#527653" color="#FFFFFF"><b>Provinsi</b></style>',
                '<style bgcolor="#527653" color="#FFFFFF"><b>Jadwal Pelaksanaan</b></style>',
                '<style bgcolor="#527653" color="#FFFFFF"><right><b>Target Sasaran</b></right></style>',
                '<style bgcolor="#527653" color="#FFFFFF"><right><b>Realisasi</b></right></style>',
                '<style bgcolor="#527653" color="#FFFFFF"><center><b>Capaian (%)</b></center></style>',
                '<style bgcolor="#527653" color="#FFFFFF"><center><b>Status</b></center></style>',
            ],
        ];

        foreach ($this->rekapProgram as $index => $row) {
            $rows[] = [
                $index + 1,
                $row['nama_program'],
                $row['jenis_bantuan'],
                $row['wilayah'],
                $row['provinsi'],
                $row['jadwal'],
                (int) $row['target'],
                (int) $row['realisasi'],
                number_format($row['capaian'], 1, ',', '.') . '%',
                $row['status'],
            ];
        }

        $totalRowIndex = 4 + $this->rekapProgram->count() + 1;

        $rows[] = [
            '<style bgcolor="#E8F1E8"><right><b>TOTAL KESELURUHAN</b></right></style>',
            '<style bgcolor="#E8F1E8"></style>',
            '<style bgcolor="#E8F1E8"></style>',
            '<style bgcolor="#E8F1E8"></style>',
            '<style bgcolor="#E8F1E8"></style>',
            '<style bgcolor="#E8F1E8"></style>',
            '<style bgcolor="#E8F1E8"><right><b>' . number_format($this->totalTarget, 0, ',', '.') . '</b></right></style>',
            '<style bgcolor="#E8F1E8"><right><b>' . number_format($this->totalRealisasi, 0, ',', '.') . '</b></right></style>',
            '<style bgcolor="#E8F1E8"><center><b>' . number_format($this->persentaseCapaian, 1, ',', '.') . '%</b></center></style>',
            '<style bgcolor="#E8F1E8"></style>',
        ];

        $xlsx = SimpleXLSXGen::fromArray($rows, 'Rekap Monitoring')
            ->setDefaultFont('Calibri')
            ->setDefaultFontSize(11)
            ->mergeCells('A1:J1')
            ->mergeCells('A2:J2')
            ->mergeCells('A' . $totalRowIndex . ':F' . $totalRowIndex)
            ->setColWidth(1, 6);

        return response((string) $xlsx, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
            'Cache-Control' => 'max-age=0',
        ]);
    }
}