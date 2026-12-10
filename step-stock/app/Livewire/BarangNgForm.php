<?php

namespace App\Livewire;

use App\Livewire\Concerns\KeranjangBarang;
use App\Models\Barang;
use App\Models\BarangNg;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

/**
 * Catat barang NG (tidak layak): stok barang berkurang sesuai qty NG.
 */
class BarangNgForm extends Component
{
    use KeranjangBarang;

    protected function itemBaru(Barang $b): array
    {
        return [
            'id'         => $b->id,
            'kode'       => $b->kode,
            'nama'       => $b->nama_barang,
            'stok'       => (int) $b->stok,
            'uom'        => $b->uom,
            'qty'        => 1,
            'keterangan' => '',
        ];
    }

    public function simpan()
    {
        $this->validate([
            'items'              => 'required|array|min:1',
            'items.*.qty'        => 'required|integer|min:1',
            'items.*.keterangan' => 'required|string|max:1000',
        ], [
            'items.required'               => 'Tambahkan minimal satu barang!',
            'items.min'                    => 'Tambahkan minimal satu barang!',
            'items.*.qty.required'         => 'Quantity wajib diisi.',
            'items.*.qty.min'              => 'Quantity minimal 1.',
            'items.*.keterangan.required'  => 'Keterangan wajib diisi.',
            'items.*.keterangan.max'       => 'Keterangan maksimal 1000 karakter.',
        ]);

        try {
            DB::transaction(function () {
                foreach ($this->items as $i => $it) {
                    $barang = Barang::lockForUpdate()->findOrFail($it['id']);
                    $qty = (int) $it['qty'];

                    if ($barang->stok < $qty) {
                        $this->addError("items.$i.qty", "Stok tidak mencukupi (tersedia {$barang->stok}).");
                        throw new \RuntimeException("Stok {$barang->nama_barang} tidak mencukupi. Stok tersedia: {$barang->stok}, diminta: {$qty}");
                    }

                    BarangNg::create([
                        'waktu_scan' => now(),
                        'barang_id'  => $barang->id,
                        'qty'        => $qty,
                        'keterangan' => trim($it['keterangan']),
                        'user_id'    => Auth::id(),
                    ]);
                    $barang->decrement('stok', $qty);
                }
            });
        } catch (\RuntimeException $e) {
            $this->dispatch('keranjang-notify', icon: 'error', pesan: $e->getMessage());
            return;
        }

        session()->flash('success', 'Data barang NG berhasil ditambahkan dan stok telah dikurangi.');
        $this->redirectRoute('barang-ng.index', navigate: true);
    }

    public function render()
    {
        return view('livewire.barang-ng-form');
    }
}
