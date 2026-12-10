<?php

namespace App\Livewire;

use App\Models\Order;
use App\Services\OrderService;
use Livewire\Attributes\Locked;
use Livewire\Component;
use RuntimeException;

/**
 * Kelola item permintaan yang sudah disetujui kepala gudang sebelum discan: reject penuh / kurangi qty.
 */
class OrderRejectForm extends Component
{
    public const ALASAN = ['Stok tidak tersedia', 'Barang rekondisi'];

    #[Locked]
    public $orderId;

    // [order_item_id => ['reject' => bool, 'qty' => int, 'alasan' => '', 'alasanLain' => '']]
    public $baris = [];

    public function mount(Order $order)
    {
        $this->orderId = $order->id;
        foreach ($order->orderItems()->where('is_approved', true)->get() as $item) {
            $this->baris[$item->id] = ['reject' => false, 'qty' => (int) $item->quantity, 'alasan' => '', 'alasanLain' => ''];
        }
    }

    public function simpan(OrderService $service)
    {
        $ubah = [];
        foreach ($this->baris as $id => $b) {
            $ubah[$id] = [
                'reject' => (bool) $b['reject'],
                'qty'    => (int) $b['qty'],
                'alasan' => $b['alasan'] === 'Lainnya' ? $b['alasanLain'] : $b['alasan'],
            ];
        }

        try {
            $pesan = $service->kelolaReject(Order::findOrFail($this->orderId), $ubah);
        } catch (RuntimeException $e) {
            $this->dispatch('reject-notify', icon: 'error', pesan: $e->getMessage());
            return;
        }

        session()->flash('success', $pesan);
        $this->redirectRoute('orders.index', navigate: true);
    }

    public function render()
    {
        return view('livewire.order-reject-form', [
            'order' => Order::with(['department', 'requester', 'orderItems' => fn ($q) => $q->where('is_approved', true)->with('barang')])->findOrFail($this->orderId),
        ]);
    }
}
