<?php

namespace App\Livewire;

use App\Models\PurchaseOrder;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Riwayat PO yang sudah selesai (completed) milik supplier yang login.
 */
class SupplierPoHistoryTable extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public $search = '';
    public $perPage = 10;
    public $detailId = null;

    public function boot()
    {
        abort_unless(Auth::user()?->role?->role === 'supplier', 403);
    }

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
        $supplierId = Auth::user()->supplier_id;

        $query = PurchaseOrder::where('supplier_id', $supplierId)
            ->where('status', 'completed')
            ->withCount('details')
            ->withSum('details', 'jumlah')
            ->with('details.pbDetail.pbIn:id,nomor_pb');

        $search = trim($this->search);
        if ($search !== '') {
            $query->where(fn ($q) => $q->where('nomor_po', 'like', "%{$search}%")->orWhere('tanggal_po', 'like', "%{$search}%"));
        }

        return view('livewire.supplier-po-history-table', [
            'pos'      => $query->orderByDesc('tanggal_po')->orderByDesc('id')->paginate($this->perPage),
            'detailPo' => $this->detailId
                ? PurchaseOrder::where('supplier_id', $supplierId)->with(['supplier', 'details.barang', 'details.pbDetail', 'createdBy'])->find($this->detailId)
                : null,
        ]);
    }
}
