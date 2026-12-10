<?php

namespace App\Livewire;

use App\Models\Barang;
use App\Models\Jenis;
use App\Models\Supplier;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class LaporanStokTable extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    // Dashboard menautkan ke /laporan-stok?filter=minimum dst.
    #[Url(as: 'filter', except: 'semua')]
    public $opsi = 'semua';
    public $supplier = 'semua';
    public $jenis = 'semua';
    public $search = '';
    public $perPage = 25;

    public function updating($property)
    {
        if (in_array($property, ['opsi', 'supplier', 'jenis', 'search', 'perPage'])) {
            $this->resetPage();
        }
        // Pilihan barang untuk PB direset tiap filter berubah
        if (in_array($property, ['opsi', 'supplier', 'jenis'])) {
            $this->dispatch('stok-filter-berubah');
        }
    }

    public function resetFilter()
    {
        $this->reset('opsi', 'supplier', 'jenis');
        $this->resetPage();
        $this->dispatch('stok-filter-berubah');
        $this->dispatch('stok-reset-select2');
    }

    /**
     * Info PB aktif per barang: tanggal PB paling lama & total sisa yang belum diterima.
     * [barang_id => ['tanggal_pb' => string, 'balance' => int]]
     */
    private function activePbInfo(): array
    {
        $rows = DB::table('pb_detail')
            ->join('pb_in', 'pb_detail.pb_in_id', '=', 'pb_in.id')
            ->where('pb_in.status', 'approved')
            ->whereIn('pb_in.status_control', ['open', 'partial'])
            ->where('pb_detail.status', 'approved')
            ->whereRaw('COALESCE(pb_detail.qty_diterima, 0) < pb_detail.jumlah')
            ->groupBy('pb_detail.barang_id')
            ->select('pb_detail.barang_id', DB::raw('MIN(pb_in.tanggal_pengajuan) as tanggal_pb'), DB::raw('SUM(pb_detail.jumlah - COALESCE(pb_detail.qty_diterima, 0)) as balance'))
            ->get();

        return $rows->mapWithKeys(fn ($r) => [$r->barang_id => ['tanggal_pb' => $r->tanggal_pb, 'balance' => (int) $r->balance]])->all();
    }

    public function render()
    {
        $pbInfo = $this->activePbInfo();

        $query = Barang::query()
            ->select('id', 'kode', 'nama_barang', 'uom', 'stok', 'address', 'stok_minimum', 'stok_maximum', 'supplier_id', 'jenis_id')
            ->when($this->opsi === 'minimum', fn ($q) => $q->whereRaw('stok <= stok_minimum'))
            ->when($this->opsi === 'stok-habis', fn ($q) => $q->where('stok', 0))
            ->when($this->opsi === 'sudah-pb', fn ($q) => $q->whereIn('id', array_keys($pbInfo)))
            ->when($this->supplier !== 'semua' && $this->supplier !== '', fn ($q) => $q->where('supplier_id', $this->supplier))
            ->when($this->jenis !== 'semua' && $this->jenis !== '', fn ($q) => $q->where('jenis_id', $this->jenis));

        if (trim($this->search) !== '') {
            $search = trim($this->search);
            $query->where(fn ($q) => $q->where('kode', 'like', "%{$search}%")
                ->orWhere('nama_barang', 'like', "%{$search}%")
                ->orWhereHas('supplier', fn ($s) => $s->where('nama', 'like', "%{$search}%")));
        }

        // -1 = tampilkan semua
        $barangs = $query->paginate((int) $this->perPage === -1 ? max((clone $query)->count(), 1) : (int) $this->perPage);

        return view('livewire.laporan-stok-table', [
            'barangs'   => $barangs,
            'pbInfo'    => $pbInfo,
            'suppliers' => Supplier::orderBy('nama')->get(['id', 'nama']),
            'jenisList' => Jenis::orderBy('jenis_barang')->get(['id', 'jenis_barang']),
        ]);
    }
}
