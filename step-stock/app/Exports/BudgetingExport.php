<?php

namespace App\Exports;

use Illuminate\Support\Facades\DB;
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

class BudgetingExport implements FromCollection, WithHeadings, WithMapping, WithStyles, WithColumnWidths, WithTitle
{
    protected $departmentId;
    protected $periode;
    protected $tanggalMulai;
    protected $tanggalSelesai;

    public function __construct($departmentId, $periode, $tanggalMulai = null, $tanggalSelesai = null)
    {
        $this->departmentId = $departmentId;
        $this->periode = $periode;
        $this->tanggalMulai = $tanggalMulai;
        $this->tanggalSelesai = $tanggalSelesai;
    }

    public function collection()
    {
        $query = DB::table('orders as o')
            ->join('order_items as oi', 'o.id', '=', 'oi.order_id')
            ->join('barangs as b', 'oi.barang_id', '=', 'b.id')
            ->join('departments as d', 'o.department_id', '=', 'd.id')
            ->leftJoin('users as u', 'o.requester_id', '=', 'u.id')
            ->select([
                'o.created_at as tanggal_order',
                DB::raw("CONCAT('ORD-', LPAD(o.id, 5, '0')) as nomor_order"),
                'd.kode as department',
                'b.nama_barang',
                'oi.quantity',
                'oi.price',
                DB::raw('CAST(oi.quantity * CAST(REPLACE(REPLACE(oi.price, ".", ""), ",", ".") AS DECIMAL(15,2)) AS DECIMAL(15,2)) as total_harga'),
                'o.status',
                'u.name as requester'
            ])
            ->where('o.status', '!=', 'Rejected')
            ->where(fn ($q) => $q->whereNull('oi.is_approved')->orWhere('oi.is_approved', true))
            ->orderBy('o.created_at', 'asc');

        // Filter by department
        if ($this->departmentId) {
            $query->where('o.department_id', $this->departmentId);
        }

        // Filter by periode (year)
        if ($this->periode) {
            $query->whereYear('o.created_at', $this->periode);
        }

        // Filter by date range
        if ($this->tanggalMulai && $this->tanggalSelesai) {
            $query->whereBetween(DB::raw('DATE(o.created_at)'), [$this->tanggalMulai, $this->tanggalSelesai]);
        }

        return $query->get();
    }

    public function headings(): array
    {
        return [
            'No',
            'Tanggal',
            'No Order',
            'Department',
            'Nama Barang',
            'Qty',
            'Harga Satuan',
            'Total Harga',
            'Status',
            'Requester'
        ];
    }

    public function map($row): array
    {
        static $no = 0;
        $no++;

        // Parse harga
        $price = floatval(str_replace(['.', ','], ['', '.'], $row->price ?? '0'));
        $totalHarga = $row->quantity * $price;

        return [
            $no,
            date('d-m-Y', strtotime($row->tanggal_order)),
            $row->nomor_order,
            $row->department,
            $row->nama_barang,
            $row->quantity,
            $price,
            $totalHarga,
            $row->status,
            $row->requester ?? '-'
        ];
    }

    public function styles(Worksheet $sheet)
    {
        // Style header row
        $sheet->getStyle('A1:J1')->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
                'size' => 11
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '4472C4']
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '000000']
                ]
            ]
        ]);

        // Auto-size columns will be handled by columnWidths()
        // Apply borders to all data
        $highestRow = $sheet->getHighestRow();
        $sheet->getStyle('A1:J' . $highestRow)->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'CCCCCC']
                ]
            ]
        ]);

        // Center align specific columns
        $sheet->getStyle('A2:A' . $highestRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('B2:B' . $highestRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('F2:F' . $highestRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // Right align price columns
        $sheet->getStyle('G2:H' . $highestRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        // Format currency columns
        $sheet->getStyle('G2:H' . $highestRow)->getNumberFormat()->setFormatCode('#,##0');

        return [];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 6,   // No
            'B' => 12,  // Tanggal
            'C' => 12,  // No Order
            'D' => 12,  // Department
            'E' => 35,  // Nama Barang
            'F' => 8,   // Qty
            'G' => 15,  // Harga Satuan
            'H' => 15,  // Total Harga
            'I' => 18,  // Status
            'J' => 15   // Requester
        ];
    }

    public function title(): string
    {
        return 'Laporan Budgeting';
    }
}
