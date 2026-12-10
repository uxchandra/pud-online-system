<?php

namespace App\Livewire;

use App\Livewire\Concerns\FilterLaporanTransaksi;
use App\Models\Jenis;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class LaporanBarangMasukTable extends Component
{
    use FilterLaporanTransaksi;

    protected $paginationTheme = 'bootstrap';

    public $sortField = 'tanggal';

    protected const SORTABLE = [
        'tanggal' => 'bm.tanggal_masuk',
        'nama'    => 'b.nama_barang',
        'jumlah'  => 'bmi.quantity',
    ];

    protected const TIEBREAK = 'bmi.id';

    public function render()
    {
        $query = DB::table('barang_masuk_items as bmi')
            ->join('barang_masuks as bm', 'bmi.barang_masuk_id', '=', 'bm.id')
            ->join('barangs as b', 'bmi.barang_id', '=', 'b.id')
            ->select('bmi.id', 'bm.tanggal_masuk', 'b.nama_barang', 'b.uom', 'bmi.quantity as jumlah_masuk')
            ->when($this->rentangTanggal(), fn ($q, $r) => $q->whereBetween('bm.tanggal_masuk', $r))
            ->when($this->filter['jenis_id'], fn ($q, $id) => $q->where('b.jenis_id', $id));

        if (trim($this->search) !== '') {
            $search = trim($this->search);
            $query->where(fn ($q) => $q->where('b.nama_barang', 'like', "%{$search}%")->orWhere('bm.tanggal_masuk', 'like', "%{$search}%"));
        }

        return view('livewire.laporan-barang-masuk-table', [
            'rows'        => $this->paginateLaporan($query),
            'jenisList'   => Jenis::orderBy('jenis_barang')->get(['id', 'jenis_barang']),
            'queryFilter' => $this->queryFilter(),
        ]);
    }
}
