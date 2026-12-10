<?php

namespace App\Livewire;

use App\Livewire\Concerns\KeranjangBarang;
use App\Services\BarangMasukService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class BarangMasukForm extends Component
{
    use KeranjangBarang;

    public $tanggal_masuk;

    public function mount()
    {
        $this->tanggal_masuk = now()->toDateString();
    }

    public function simpan(BarangMasukService $service)
    {
        $this->validate([
            'tanggal_masuk' => 'required|date|before_or_equal:today',
            'items'         => 'required|array|min:1',
            'items.*.qty'   => 'required|integer|min:1',
        ], [
            'tanggal_masuk.required'        => 'Tanggal masuk wajib diisi!',
            'tanggal_masuk.before_or_equal' => 'Tanggal masuk tidak boleh melebihi hari ini!',
            'items.required'                => 'Tambahkan minimal satu barang!',
            'items.min'                     => 'Tambahkan minimal satu barang!',
            'items.*.qty.required'          => 'Jumlah wajib diisi.',
            'items.*.qty.min'               => 'Jumlah minimal 1.',
        ]);

        $service->simpan(
            $this->tanggal_masuk,
            array_map(fn ($it) => ['barang_id' => $it['id'], 'qty' => $it['qty']], $this->items),
            Auth::id(),
        );

        session()->flash('success', 'Barang masuk berhasil ditambahkan.');
        // Handheld scanner tetap di menu Barang Masuk miliknya; lainnya ke Barang Masuk (gabungan penerimaan PB)
        $this->redirectRoute(Auth::user()->hasAnyRole('admin scanner') ? 'barang-masuk.index' : 'penerimaan-pb.index', navigate: true);
    }

    public function render()
    {
        return view('livewire.barang-masuk-form');
    }
}
