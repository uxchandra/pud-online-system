<?php

namespace App\Exports;

use App\Models\Barang;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class BarangExport implements FromQuery, WithHeadings, WithMapping, WithColumnFormatting, WithStyles, ShouldAutoSize, WithChunkReading
{
    protected $selectedIds;

    public function __construct($selectedIds = null)
    {
        $this->selectedIds = $selectedIds;
    }

    /**
     * @return \Illuminate\Database\Query\Builder
     */
    public function query()
    {
        $query = Barang::query()->with(['jenis', 'supplier']);
        
        // Jika ada ID yang dipilih, filter berdasarkan ID tersebut
        if ($this->selectedIds && !empty($this->selectedIds)) {
            $query->whereIn('id', $this->selectedIds);
        }
        
        return $query;
    }

    /**
     * @return int
     */
    public function chunkSize(): int
    {
        return 100; // Process 100 records at a time
    }

    /**
     * @return array
     */
    public function headings(): array
    {
        return [
            'kode',
            'gambar',
            'nama_barang',
            'nama_barang_apb',
            'jenis',
            'subkategori',
            'stok_minimum',
            'stok_maximum',
            'uom',
            'stok',
            'supplier',
            'harga',
            'address',
            'kode_supplier',
            'alamat',
            'telp',
            'email',
            'sales',
            'tahun_bergabung',
            'status'
        ];
    }

    /**
     * @param mixed $barang
     */
    public function map($barang): array
    {
        return [
            $barang->kode,
            $barang->gambar, // Path gambar
            $barang->nama_barang,
            $barang->nama_barang_apb,
            $barang->jenis ? $barang->jenis->jenis_barang : '', // Nama jenis
            $barang->subkategori,
            $barang->stok_minimum,
            $barang->stok_maximum,
            $barang->uom,
            $barang->stok,
            $barang->supplier ? $barang->supplier->nama : '', // Nama supplier
            $barang->price,
            $barang->address,
            // Data supplier
            $barang->supplier ? $barang->supplier->kode_supplier : '',
            $barang->supplier ? $barang->supplier->alamat : '',
            $barang->supplier ? $barang->supplier->telp : '',
            $barang->supplier ? $barang->supplier->email : '',
            $barang->supplier ? $barang->supplier->nama_kontak : '', // sales
            $barang->supplier ? $barang->supplier->tahun_bergabung : '',
            $barang->supplier ? $barang->supplier->status : '',
        ];
    }

    /**
     * @return array
     */
    public function columnFormats(): array
    {
        return [
            'A' => NumberFormat::FORMAT_TEXT, // kode
            'B' => NumberFormat::FORMAT_TEXT, // gambar
            'C' => NumberFormat::FORMAT_TEXT, // nama_barang
            'D' => NumberFormat::FORMAT_TEXT, // nama_barang_apb
            'E' => NumberFormat::FORMAT_TEXT, // jenis
            'F' => NumberFormat::FORMAT_TEXT, // subkategori
            'G' => NumberFormat::FORMAT_NUMBER, // stok_minimum
            'H' => NumberFormat::FORMAT_NUMBER, // stok_maximum
            'I' => NumberFormat::FORMAT_TEXT, // uom
            'J' => NumberFormat::FORMAT_NUMBER, // stok
            'K' => NumberFormat::FORMAT_TEXT, // supplier
            'L' => NumberFormat::FORMAT_NUMBER, // harga
            'M' => NumberFormat::FORMAT_TEXT, // address
            'N' => NumberFormat::FORMAT_TEXT, // kode_supplier
            'O' => NumberFormat::FORMAT_TEXT, // alamat
            'P' => NumberFormat::FORMAT_TEXT, // telp
            'Q' => NumberFormat::FORMAT_TEXT, // email
            'R' => NumberFormat::FORMAT_TEXT, // sales
            'S' => NumberFormat::FORMAT_TEXT, // tahun_bergabung
            'T' => NumberFormat::FORMAT_TEXT, // status
        ];
    }

    /**
     * @param Worksheet $sheet
     * @return array
     */
    public function styles(Worksheet $sheet)
    {
        return [
            // Header styling
            1 => [
                'font' => [
                    'bold' => true,
                    'size' => 12,
                ],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'color' => ['rgb' => 'E2E8F0']
                ],
            ],
        ];
    }
}