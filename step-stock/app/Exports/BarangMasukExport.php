<?php

namespace App\Exports;

use App\Models\BarangMasukItem;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class BarangMasukExport implements FromCollection, WithHeadings, WithMapping, WithStyles, WithColumnWidths, WithTitle
{
    protected $tanggalMulai;
    protected $tanggalSelesai;
    protected $jenisId;
    protected $data;

    public function __construct($tanggalMulai = null, $tanggalSelesai = null, $jenisId = null)
    {
        $this->tanggalMulai = $tanggalMulai;
        $this->tanggalSelesai = $tanggalSelesai;
        $this->jenisId = $jenisId;
    }

    public function collection()
    {
        $query = BarangMasukItem::query()
            ->join('barang_masuks', 'barang_masuk_items.barang_masuk_id', '=', 'barang_masuks.id')
            ->join('barangs', 'barang_masuk_items.barang_id', '=', 'barangs.id')
            ->leftJoin('jenis', 'barangs.jenis_id', '=', 'jenis.id')
            ->select([
            'barang_masuks.tanggal_masuk',
            'barangs.nama_barang',
            'barang_masuk_items.quantity as jumlah_masuk',
            'barangs.uom'
        ]);

        if ($this->tanggalMulai && $this->tanggalSelesai) {
            $query->whereBetween('barang_masuks.tanggal_masuk', [$this->tanggalMulai, $this->tanggalSelesai]);
        }

        if ($this->jenisId) {
            $query->where('barangs.jenis_id', $this->jenisId);
        }

        // Sorting berdasarkan tanggal masuk terlama (ascending) untuk Excel
        $this->data = $query->orderBy('barang_masuks.tanggal_masuk', 'asc')->get();

        return $this->data;
    }

    public function headings(): array
    {
        return [
            'No',
            'Tanggal Masuk',
            'Nama Barang',
            'Jumlah Masuk',
            'UOM'
        ];
    }

    public function map($row): array
    {
        static $counter = 0;
        $counter++;

        return [
            $counter,
            \Carbon\Carbon::parse($row->tanggal_masuk)->format('d-m-Y'),
            $row->nama_barang,
            $row->jumlah_masuk,
            $row->uom ?? '-'
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $lastRow = $this->data->count() + 1;

        return [
            // Style untuk header
            1 => [
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => 'FFFFFF']
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '4472C4']
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => '000000'],
                    ],
                ],
            ],
            // Style untuk semua data
            "A1:E{$lastRow}" => [
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => '000000'],
                    ],
                ],
                'alignment' => [
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ],
            // Center alignment untuk kolom No, Tanggal, Jumlah Masuk, dan UOM
            "A2:A{$lastRow}" => [
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                ],
            ],
            "B2:B{$lastRow}" => [
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                ],
            ],
            "D2:D{$lastRow}" => [
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                ],
            ],
            "E2:E{$lastRow}" => [
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                ],
            ],
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 5, // No
            'B' => 15, // Tanggal Masuk
            'C' => 30, // Nama Barang
            'D' => 15, // Jumlah Masuk
            'E' => 10, // UOM
        ];
    }

    public function title(): string
    {
        $title = 'Laporan Barang Masuk';

        if ($this->tanggalMulai && $this->tanggalSelesai) {
            $title .= ' (' . \Carbon\Carbon::parse($this->tanggalMulai)->format('d-m-Y') . ' - ' . \Carbon\Carbon::parse($this->tanggalSelesai)->format('d-m-Y') . ')';
        }

        return $title;
    }
}