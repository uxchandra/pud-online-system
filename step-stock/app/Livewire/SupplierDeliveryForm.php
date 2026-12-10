<?php

namespace App\Livewire;

use App\Models\PurchaseOrder;
use App\Services\PoDeliveryService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;
use RuntimeException;

/**
 * Supplier menginput pengiriman barang untuk PO miliknya.
 */
class SupplierDeliveryForm extends Component
{
    #[Locked]
    public $poId;

    public $tanggal;

    // [po_detail_id => ['pilih' => bool, 'qty' => int]]
    public $kirim = [];

    public function mount(PurchaseOrder $purchaseOrder)
    {
        $this->poId = $purchaseOrder->id;
        $this->tanggal = now()->toDateString();
        foreach ($purchaseOrder->details as $d) {
            $sisa = $d->jumlah - $d->jumlah_dikirim;
            if ($sisa > 0) {
                $this->kirim[$d->id] = ['pilih' => false, 'qty' => $sisa];
            }
        }
    }

    private function po(): PurchaseOrder
    {
        return PurchaseOrder::with(['supplier', 'details.barang'])
            ->where('supplier_id', Auth::user()->supplier_id)
            ->findOrFail($this->poId);
    }

    public function pilihSemua($nilai)
    {
        foreach ($this->kirim as $id => $k) {
            $this->kirim[$id]['pilih'] = (bool) $nilai;
        }
    }

    public function simpan(PoDeliveryService $service)
    {
        $this->validate(['tanggal' => 'required|date'], ['tanggal.required' => 'Tanggal pengiriman wajib diisi.']);

        $data = [];
        foreach ($this->kirim as $id => $k) {
            if ($k['pilih']) {
                $data[$id] = (int) $k['qty'];
            }
        }
        if (!$data) {
            $this->dispatch('kirim-notify', icon: 'warning', pesan: 'Pilih minimal satu barang yang dikirim.');
            return;
        }

        try {
            $nomor = $service->kirim($this->po(), $this->tanggal, $data);
        } catch (RuntimeException $e) {
            $this->dispatch('kirim-notify', icon: 'error', pesan: $e->getMessage());
            return;
        }

        session()->flash('success', "Pengiriman berhasil disubmit. Nomor surat jalan: {$nomor}");
        $this->redirectRoute('purchase-order.deliveries', ['id' => $this->poId], navigate: true);
    }

    public function render()
    {
        return view('livewire.supplier-delivery-form', ['po' => $this->po()]);
    }
}
