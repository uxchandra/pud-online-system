<?php

namespace App\Exports;

use App\Models\PbIn;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class PbInExport implements FromCollection, WithHeadings, WithMapping, WithColumnFormatting, WithStyles, WithColumnWidths, WithTitle
{
    protected $pbInId;
    protected $data;

    public function __construct($pbInId)
    {
        $this->pbInId = $pbInId;
    }

    public function collection()
    {
        $pbIn = PbIn::find($this->pbInId);
        if ($pbIn->status !== 'approved') {
            return collect([]); // Kembalikan koleksi kosong jika status bukan approved
        }
        // Hanya ambil detail item yang statusnya 'approved'
        $this->data = $pbIn->details()
            ->with('barang.supplier:id,nama')
            ->where('status', 'approved')
            ->get();
            
        return $this->data;
    }

    public function headings(): array
    {
        return [
            'No',
            'Kode Barang',
            'Nama Barang',
            'Stok Min',
            'Stok Max',
            'Stok',
            'Jumlah Permintaan',
            'Satuan',
            'Supplier',
        ];
    }

    public function map($detail): array
    {
        static $counter = 0;
        $counter++;
        
        return [
            $counter,
            $detail->barang->kode ?? 'N/A',
            $detail->barang->nama_barang ?? 'N/A',
            (string) ($detail->barang->stok_minimum ?? 'N/A'),
            (string) ($detail->barang->stok_maximum ?? 'N/A'),
            (string) ($detail->barang->stok ?? 'N/A'),
            (string) ($detail->jumlah ?? 'N/A'),
            $detail->barang->uom ?? 'N/A',
            $detail->barang->supplier->nama ?? '-',
        ];
    }

    public function columnFormats(): array
    {
        return [
            'D' => NumberFormat::FORMAT_TEXT, // Kolom D (Stok Min)
            'E' => NumberFormat::FORMAT_TEXT, // Kolom E (Stok Max)
            'F' => NumberFormat::FORMAT_TEXT, // Kolom F (Stok Saat Ini)
            'G' => NumberFormat::FORMAT_TEXT, // Kolom G (Jumlah Permintaan)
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
            "A1:I{$lastRow}" => [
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
            // Center alignment untuk kolom No
            "A2:A{$lastRow}" => [
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                ],
            ],
            // Center alignment untuk kolom Kode Barang
            "B2:B{$lastRow}" => [
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                ],
            ],
            // Center alignment untuk kolom Stok Min, Max, Saat Ini, Jumlah Permintaan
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
            "F2:F{$lastRow}" => [
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                ],
            ],
            "G2:G{$lastRow}" => [
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                ],
            ],
            // Center alignment untuk kolom Satuan
            "H2:H{$lastRow}" => [
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                ],
            ],
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 5,   // No
            'B' => 15,  // Kode Barang
            'C' => 30,  // Nama Barang
            'D' => 12,  // Stok Min
            'E' => 12,  // Stok Max
            'F' => 15,  // Stok Saat Ini
            'G' => 18,  // Jumlah Permintaan
            'H' => 10,  // Satuan
            'I' => 35,  // Supplier
        ];
    }

    public function title(): string
    {
        $pbIn = PbIn::find($this->pbInId);
        $title = 'Permintaan Barang';
        
        if ($pbIn) {
            $title .= ' - ' . $pbIn->nomor_pb;
        }
        
        return $title;
    }
}