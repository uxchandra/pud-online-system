<?php

namespace App\Livewire\Concerns;

use App\Models\Barang;
use Livewire\Attributes\Renderless;

/**
 * Daftar barang yang sedang diinput di form transaksi (barang masuk / keluar / NG).
 * Barang ditambah lewat scan kode atau pencarian (Select2); barang yang sama cukup menambah qty.
 * Komponen boleh menimpa itemBaru() untuk menambah kolom per item (mis. keterangan).
 */
trait KeranjangBarang
{
    public $kode = '';

    // List item [['id', 'kode', 'nama', 'stok', 'uom', 'qty', ...], ...], item terbaru di atas
    public $items = [];

    protected function itemBaru(Barang $b): array
    {
        return [
            'id'   => $b->id,
            'kode' => $b->kode,
            'nama' => $b->nama_barang,
            'stok' => (int) $b->stok,
            'uom'  => $b->uom,
            'qty'  => 1,
        ];
    }

    // Pesan penolakan bila barang tidak boleh masuk daftar (null = boleh)
    protected function tolakBarang(Barang $b): ?string
    {
        return null;
    }

    protected function masukkanBarang(?Barang $b): void
    {
        if (!$b) {
            $this->dispatch('keranjang-notify', icon: 'error', pesan: 'Barang tidak ditemukan.');
            return;
        }

        if ($alasan = $this->tolakBarang($b)) {
            $this->dispatch('keranjang-notify', icon: 'error', pesan: $alasan);
            return;
        }

        $i = $this->indexItem($b->id);
        if ($i !== null) {
            $this->items[$i]['qty'] = (int) $this->items[$i]['qty'] + 1;
        } else {
            array_unshift($this->items, $this->itemBaru($b));
        }
        $this->dispatch('keranjang-ditambah', id: $b->id);
    }

    // Scan / ketik kode lalu Enter
    public function tambahKode()
    {
        $kode = trim($this->kode);
        $this->kode = '';
        if ($kode === '') {
            $this->dispatch('keranjang-notify', icon: 'warning', pesan: 'Masukkan kode barang!');
            return;
        }
        $this->masukkanBarang(Barang::where('kode', $kode)->first());
    }

    // Dipilih dari pencarian Select2
    public function tambahBarang($id)
    {
        $this->masukkanBarang(Barang::find($id));
    }

    public function hapusItem($id)
    {
        $this->items = array_values(array_filter($this->items, fn ($it) => (int) $it['id'] !== (int) $id));
    }

    protected function indexItem($id): ?int
    {
        foreach ($this->items as $i => $it) {
            if ((int) $it['id'] === (int) $id) {
                return $i;
            }
        }
        return null;
    }

    // Sumber data Select2 (tanpa render ulang komponen)
    #[Renderless]
    public function cariBarang($q = '')
    {
        $q = trim((string) $q);

        return Barang::query()
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('nama_barang', 'like', "%{$q}%")->orWhere('kode', 'like', "%{$q}%")))
            ->orderBy('nama_barang')
            ->limit(30)
            ->get(['id', 'kode', 'nama_barang', 'stok', 'uom'])
            ->map(fn ($b) => ['id' => $b->id, 'text' => "{$b->nama_barang} - {$b->kode} (Stok: {$b->stok})"])
            ->all();
    }
}
