<?php

namespace App\Exports;

use App\Http\Controllers\Admin\LaporanDepartmentController;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Export menu Rekap Department: per barang PB, diminta → dipesan → diterima.
 */
class LaporanDepartmentExport implements FromCollection, WithHeadings, WithMapping, WithStyles, ShouldAutoSize, WithStrictNullComparison
{
    private int $no = 0;

    public function __construct(protected Collection $baris)
    {
    }

    public function collection(): Collection
    {
        return $this->baris;
    }

    public function headings(): array
    {
        return ['No', 'No PB', 'Tanggal PB', 'Department', 'Kode Barang', 'Nama Barang', 'Satuan',
            'Qty Diminta', 'Qty Dipesan (PO)', 'Qty Diterima', 'Sisa', 'No PO', 'Supplier', 'Status'];
    }

    public function map($row): array
    {
        return [
            ++$this->no, $row->pb_nomor, $row->pb_tanggal?->format('d/m/Y'), $row->department, $row->kode_barang, $row->nama_barang,
            $row->satuan, $row->diminta, $row->dipesan, $row->diterima, $row->sisa, $row->po ?: '-', $row->supplier ?: '-',
            LaporanDepartmentController::STATUS_BARIS[$row->status] ?? $row->status,
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [1 => ['font' => ['bold' => true]]];
    }
}
