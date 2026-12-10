<?php

namespace App\Livewire;

use App\Livewire\Concerns\KeranjangBarang;
use App\Models\Barang;
use App\Models\BarangKeluar;
use App\Services\BarangKeluarService;
use Livewire\Attributes\Locked;
use Livewire\Component;
use RuntimeException;

/**
 * Edit transaksi barang keluar: ubah tanggal/catatan, qty, hapus item, tambah barang baru.
 */
class BarangKeluarEdit extends Component
{
    use KeranjangBarang;

    #[Locked]
    public $barangKeluarId;

    public $tanggal_keluar;
    public $catatan = '';

    public function mount(BarangKeluar $barangKeluar)
    {
        $barangKeluar->load('items.barang');
        $this->barangKeluarId = $barangKeluar->id;
        $this->tanggal_keluar = \Carbon\Carbon::parse($barangKeluar->tanggal_keluar)->toDateString();
        $this->catatan = (string) $barangKeluar->catatan;

        // Item lama membawa item_id supaya service tahu mana yang diubah / dihapus
        $this->items = $barangKeluar->items->filter(fn ($i) => $i->barang)
            ->map(fn ($i) => array_merge($this->itemBaru($i->barang), ['item_id' => $i->id, 'qty' => (int) $i->quantity]))
            ->values()->all();
    }

    protected function itemBaru(Barang $b): array
    {
        return [
            'id'      => $b->id,
            'item_id' => null,
            'kode'    => $b->kode,
            'nama'    => $b->nama_barang,
            'stok'    => (int) $b->stok,
            'uom'     => $b->uom,
            'qty'     => 1,
        ];
    }

    public function simpan(BarangKeluarService $service)
    {
        $this->validate([
            'tanggal_keluar' => 'required|date',
            'catatan'        => 'nullable|string|max:255',
            'items.*.qty'    => 'required|integer|min:1',
        ], [
            'items.*.qty.required' => 'Jumlah wajib diisi.',
            'items.*.qty.min'      => 'Jumlah minimal 1.',
        ]);

        try {
            $pesan = $service->perbarui(
                BarangKeluar::findOrFail($this->barangKeluarId),
                $this->tanggal_keluar,
                $this->catatan !== '' ? $this->catatan : null,
                array_map(fn ($it) => ['item_id' => $it['item_id'], 'barang_id' => $it['id'], 'qty' => $it['qty']], $this->items),
            );
        } catch (RuntimeException $e) {
            $this->dispatch('keranjang-notify', icon: 'error', pesan: $e->getMessage());
            return;
        }

        session()->flash('success', $pesan);
        $this->redirectRoute('barang-keluar.index', navigate: true);
    }

    public function render()
    {
        $bk = BarangKeluar::with('order.department')->findOrFail($this->barangKeluarId);

        return view('livewire.barang-keluar-edit', ['bk' => $bk]);
    }
}
