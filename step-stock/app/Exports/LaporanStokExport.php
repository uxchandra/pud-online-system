<?php

namespace App\Exports;

use App\Models\Barang;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class LaporanStokExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    public function __construct(
        private readonly string $selectedOption = 'semua',
        private readonly string $selectedSupplier = 'semua',
        private readonly string $selectedJenis = 'semua'
    ) {
    }

    private function getActivePbBarangIds(): array
    {
        return DB::table('pb_detail')
            ->join('pb_in', 'pb_detail.pb_in_id', '=', 'pb_in.id')
            ->where('pb_in.status', 'approved')
            ->whereIn('pb_in.status_control', ['open', 'partial'])
            ->where('pb_detail.status', 'approved')
            ->whereRaw('COALESCE(pb_detail.qty_diterima, 0) < pb_detail.jumlah')
            ->pluck('pb_detail.barang_id')
            ->unique()
            ->toArray();
    }

    public function collection(): Collection
    {
        $activePbBarangIds = $this->getActivePbBarangIds();

        $query = Barang::query()
            ->with('supplier')
            ->select('id', 'kode', 'nama_barang', 'uom', 'stok', 'address', 'stok_minimum', 'stok_maximum', 'supplier_id', 'jenis_id');

        if ($this->selectedOption === 'minimum') {
            $query->whereRaw('stok <= stok_minimum');
        } elseif ($this->selectedOption === 'stok-habis') {
            $query->where('stok', 0);
        } elseif ($this->selectedOption === 'sudah-pb') {
            $query->whereIn('id', $activePbBarangIds);
        }

        if ($this->selectedSupplier !== 'semua') {
            $query->where('supplier_id', $this->selectedSupplier);
        }

        if ($this->selectedJenis !== 'semua') {
            $query->where('jenis_id', $this->selectedJenis);
        }

        return $query->orderBy('nama_barang')->get();
    }

    public function headings(): array
    {
        return [
            'No',
            'Kode Barang',
            'Nama Barang',
            'Satuan',
            'Stok Min.',
            'Stok Max.',
            'Stok',
            'Address',
            'Supplier',
        ];
    }

    public function map($row): array
    {
        static $number = 0;
        $number++;

        return [
            $number,
            $row->kode,
            $row->nama_barang,
            $row->uom,
            $row->stok_minimum,
            $row->stok_maximum,
            $row->stok,
            $row->address,
            $row->supplier->nama ?? '-',
        ];
    }
}
