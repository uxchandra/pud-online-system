<?php

namespace App\Livewire;

use App\Livewire\Concerns\FilterLaporanTransaksi;
use App\Models\Department;
use App\Models\Jenis;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class LaporanBarangKeluarTable extends Component
{
    use FilterLaporanTransaksi;

    protected $paginationTheme = 'bootstrap';

    public $sortField = 'tanggal';

    protected const SORTABLE = [
        'tanggal'    => 'bk.tanggal_keluar',
        'department' => 'd.kode',
        'nama'       => 'b.nama_barang',
    ];

    protected const TIEBREAK = 'bki.id';

    public function render()
    {
        $jenisList = Jenis::orderBy('jenis_barang')->get(['id', 'jenis_barang']);
        $departmentId = $this->filter['department_id'];

        $query = DB::table('barang_keluars as bk')
            ->join('barang_keluar_items as bki', 'bk.id', '=', 'bki.barang_keluar_id')
            ->join('barangs as b', 'bki.barang_id', '=', 'b.id')
            ->leftJoin('orders as o', 'bk.order_id', '=', 'o.id')
            ->leftJoin('departments as d', 'o.department_id', '=', 'd.id')
            ->select('bki.id', 'bk.order_id', 'bki.barang_id', 'bk.tanggal_keluar', 'b.nama_barang', 'b.uom', 'bki.quantity as jumlah_keluar', 'd.kode as department_kode')
            ->when($this->rentangTanggal(), fn ($q, $r) => $q->whereBetween('bk.tanggal_keluar', $r))
            // "null" = barang keluar tanpa department (bukan dari permintaan)
            ->when($departmentId === 'null', fn ($q) => $q->whereNull('d.id'))
            ->when($departmentId && $departmentId !== 'null', fn ($q) => $q->where('d.id', $departmentId))
            ->when($this->filter['jenis_id'], fn ($q, $id) => $q->where('b.jenis_id', $id));

        if (trim($this->search) !== '') {
            $search = trim($this->search);
            $query->where(fn ($q) => $q->where('b.nama_barang', 'like', "%{$search}%")
                ->orWhere('d.kode', 'like', "%{$search}%")
                ->orWhere('bk.tanggal_keluar', 'like', "%{$search}%"));
        }

        $rows = $this->paginateLaporan($query);

        // Kolom keterangan item permintaan hanya untuk kategori APD; diambil untuk baris halaman ini saja
        // (join order_items di query utama lambat & menggandakan baris kalau barang sama muncul dua kali)
        $jenisDipilih = $jenisList->firstWhere('id', (int) $this->filter['jenis_id']);
        $isApd = $jenisDipilih && strtolower($jenisDipilih->jenis_barang) === 'apd';
        $keterangan = collect();
        if ($isApd && $rows->isNotEmpty()) {
            $keterangan = DB::table('order_items')
                ->whereIn('order_id', $rows->pluck('order_id')->filter()->unique())
                ->whereNotNull('keterangan')
                ->get(['order_id', 'barang_id', 'keterangan'])
                ->groupBy(fn ($oi) => $oi->order_id . '-' . $oi->barang_id)
                ->map(fn ($items) => $items->pluck('keterangan')->unique()->implode(', '));
        }

        return view('livewire.laporan-barang-keluar-table', [
            'rows'        => $rows,
            'jenisList'   => $jenisList,
            'departments' => Department::orderBy('nama_departemen')->get(['id', 'kode']),
            'isApd'       => $isApd,
            'keterangan'  => $keterangan,
            'queryFilter' => $this->queryFilter(),
        ]);
    }
}
