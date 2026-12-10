<?php

namespace App\Exports;

use App\Models\BarangKeluar;
use App\Models\Jenis;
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

class BarangKeluarExport implements FromCollection, WithHeadings, WithMapping, WithStyles, WithColumnWidths, WithTitle
{
    protected $tanggalMulai;
    protected $tanggalSelesai;
    protected $departmentId;
    protected $jenisId;
    protected $isApd;
    protected $data;

    public function __construct($tanggalMulai = null, $tanggalSelesai = null, $departmentId = null, $jenisId = null)
    {
        $this->tanggalMulai = $tanggalMulai;
        $this->tanggalSelesai = $tanggalSelesai;
        $this->departmentId = $departmentId;
        $this->jenisId = $jenisId;

        // Cek apakah kategori yang dipilih adalah APD
        $this->isApd = false;
        if ($jenisId) {
            $j = Jenis::find($jenisId);
            $this->isApd = $j && strtolower($j->jenis_barang) === 'apd';
        }
    }

    public function collection()
    {
        $query = DB::table('barang_keluars as bk')
            ->join('barang_keluar_items as bki', 'bk.id', '=', 'bki.barang_keluar_id')
            ->join('barangs as b', 'bki.barang_id', '=', 'b.id')
            ->leftJoin('jenis as j', 'b.jenis_id', '=', 'j.id')
            ->leftJoin('orders as o', 'bk.order_id', '=', 'o.id')
            ->leftJoin('departments as d', 'o.department_id', '=', 'd.id')
            ->leftJoin('order_items as oi', function ($join) {
            $join->on('oi.order_id', '=', 'bk.order_id')
                ->on('oi.barang_id', '=', 'bki.barang_id');
        })
            ->select([
            'bk.tanggal_keluar',
            'd.kode as department',
            'b.nama_barang',
            'bki.quantity as jumlah_keluar',
            'b.uom',
            'oi.keterangan as keterangan',
        ])
            ->orderBy('bk.tanggal_keluar', 'asc');

        if ($this->tanggalMulai && $this->tanggalSelesai) {
            $query->whereBetween('bk.tanggal_keluar', [$this->tanggalMulai, $this->tanggalSelesai]);
        }

        if ($this->departmentId) {
            if ($this->departmentId === 'null') {
                $query->whereNull('d.id');
            }
            else {
                $query->where('d.id', $this->departmentId);
            }
        }

        if ($this->jenisId) {
            $query->where('b.jenis_id', $this->jenisId);
        }

        $this->data = collect($query->get());
        return $this->data;
    }

    public function headings(): array
    {
        $heads = [
            'No',
            'Tanggal Keluar',
            'Department',
            'Nama Barang',
            'Jumlah Keluar',
            'UOM',
        ];
        if ($this->isApd) {
            $heads[] = 'Keterangan';
        }
        return $heads;
    }

    public function map($row): array
    {
        static $counter = 0;
        $counter++;

        $cols = [
            $counter,
            \Carbon\Carbon::parse($row->tanggal_keluar)->format('d-m-Y'),
            $row->department ?? '-',
            $row->nama_barang,
            $row->jumlah_keluar,
            $row->uom ?? '-',
        ];

        if ($this->isApd) {
            $cols[] = $row->keterangan ?? '-';
        }

        return $cols;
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
            "A1:F{$lastRow}" => [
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
            // Center alignment untuk kolom No dan Jumlah Keluar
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
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 5, // No
            'B' => 15, // Tanggal Keluar
            'C' => 15, // Department
            'D' => 25, // Nama Barang (dikurangi dari 30)
            'E' => 15, // Jumlah Keluar
            'F' => 10, // UOM
            'G' => 35, // Keterangan
        ];
    }

    public function title(): string
    {
        $title = 'Laporan Barang Keluar';

        if ($this->tanggalMulai && $this->tanggalSelesai) {
            $title .= ' (' . \Carbon\Carbon::parse($this->tanggalMulai)->format('d-m-Y') . ' - ' . \Carbon\Carbon::parse($this->tanggalSelesai)->format('d-m-Y') . ')';
        }

        return $title;
    }
}