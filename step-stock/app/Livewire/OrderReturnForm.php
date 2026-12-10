<?php

namespace App\Livewire;

use App\Models\Barang;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;
use Livewire\Component;
use RuntimeException;

/**
 * Return barang dari permintaan yang sudah keluar (Ready/Completed), opsional ditukar barang lain.
 */
class OrderReturnForm extends Component
{
    public const ALASAN = ['Salah ukuran', 'Tidak sesuai', 'Rusak/cacat'];

    #[Locked]
    public $orderId;

    #[Locked]
    public $dari = null;

    // [order_item_id => ['pilih' => bool, 'qty' => int, 'alasan' => '', 'alasanLain' => '', 'tukarId' => null, 'tukarNama' => '', 'tukarQty' => 1]]
    public $baris = [];

    // Modal tukar barang
    public $tukarUntuk = null;
    public $tukarQty = 1;

    public function mount(Order $order, $dari = null)
    {
        abort_unless(in_array(Auth::user()->role->role, ['admin gudang', 'kepala gudang', 'superadmin']), 403);
        $this->orderId = $order->id;
        $this->dari = $dari;

        foreach (OrderService::itemBisaReturn($order) as $item) {
            $this->baris[$item->id] = ['pilih' => false, 'qty' => (int) $item->quantity, 'alasan' => '', 'alasanLain' => '', 'tukarId' => null, 'tukarNama' => '', 'tukarQty' => 1];
        }
    }

    #[Renderless]
    public function cariBarang($q = '')
    {
        $q = trim((string) $q);

        return Barang::where('stok', '>', 0)
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('nama_barang', 'like', "%{$q}%")->orWhere('kode', 'like', "%{$q}%")))
            ->orderBy('nama_barang')->limit(30)
            ->get(['id', 'kode', 'nama_barang', 'stok'])
            ->map(fn ($b) => ['id' => $b->id, 'text' => "{$b->nama_barang} - {$b->kode} (Stok: {$b->stok})"])
            ->all();
    }

    public function bukaTukar($itemId)
    {
        $this->tukarUntuk = $itemId;
        $this->tukarQty = $this->baris[$itemId]['tukarQty'] ?? 1;
    }

    public function pilihTukar($barangId)
    {
        $barang = Barang::find($barangId);
        if (!$barang || !isset($this->baris[$this->tukarUntuk])) {
            return;
        }
        $this->baris[$this->tukarUntuk]['tukarId'] = $barang->id;
        $this->baris[$this->tukarUntuk]['tukarNama'] = $barang->nama_barang;
        $this->baris[$this->tukarUntuk]['tukarQty'] = max(1, (int) $this->tukarQty);
        $this->baris[$this->tukarUntuk]['pilih'] = true;
        $this->tukarUntuk = null;
        $this->dispatch('return-tukar-dipilih');
    }

    public function hapusTukar($itemId)
    {
        $this->baris[$itemId]['tukarId'] = null;
        $this->baris[$itemId]['tukarNama'] = '';
    }

    public function simpan(OrderService $service)
    {
        $data = [];
        foreach ($this->baris as $id => $b) {
            if (!$b['pilih']) {
                continue;
            }
            $data[] = [
                'order_item_id'   => $id,
                'qty'             => (int) $b['qty'],
                'alasan'          => $b['alasan'] === 'Lainnya' ? $b['alasanLain'] : $b['alasan'],
                'tukar_barang_id' => $b['tukarId'],
                'tukar_qty'       => (int) $b['tukarQty'],
            ];
        }

        if (!$data) {
            $this->dispatch('return-notify', icon: 'warning', pesan: 'Pilih minimal satu barang yang di-return.');
            return;
        }

        try {
            $pesan = $service->prosesReturn(Order::findOrFail($this->orderId), $data, Auth::user());
        } catch (RuntimeException $e) {
            $this->dispatch('return-notify', icon: 'error', pesan: $e->getMessage());
            return;
        }

        session()->flash('success', $pesan);
        $this->redirectRoute($this->dari === 'history' ? 'history-orders.index' : 'orders.index', navigate: true);
    }

    public function render()
    {
        $order = Order::with(['department', 'requester'])->findOrFail($this->orderId);

        return view('livewire.order-return-form', [
            'order' => $order,
            'items' => OrderService::itemBisaReturn($order),
        ]);
    }
}
