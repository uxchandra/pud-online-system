<?php

namespace App\Livewire;

use App\Models\BarangMasuk;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Daftar barang masuk hasil scan surat jalan (barang_masuk yang punya nomor_surat_jalan).
 */
class ScanSjTable extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public $search = '';
    public $perPage = 10;
    public $detailId = null;

    public function updated($property)
    {
        if (in_array($property, ['search', 'perPage'])) {
            $this->resetPage();
        }
    }

    public function showDetail($id)
    {
        $this->detailId = $id;
    }

    public function render()
    {
        $query = BarangMasuk::with(['items.barang.supplier', 'poDelivery.poDetail.purchaseOrder', 'supplierDelivery'])
            ->withCount('items')
            ->whereNotNull('nomor_surat_jalan')
            ->where('nomor_surat_jalan', '!=', '');

        $search = trim($this->search);
        if ($search !== '') {
            $query->where(fn ($q) => $q->where('nomor_surat_jalan', 'like', "%{$search}%")
                ->orWhere('tanggal_masuk', 'like', "%{$search}%")
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"))
                ->orWhereHas('items.barang.supplier', fn ($s) => $s->where('nama', 'like', "%{$search}%")));
        }

        $detail = $this->detailId
            ? BarangMasuk::with(['items.barang.supplier', 'user', 'poDelivery.poDetail.purchaseOrder.supplier', 'supplierDelivery'])->find($this->detailId)
            : null;

        return view('livewire.scan-sj-table', [
            'rows'   => $query->orderByDesc('tanggal_masuk')->orderByDesc('id')->paginate($this->perPage),
            'detail' => $detail,
        ]);
    }
}
