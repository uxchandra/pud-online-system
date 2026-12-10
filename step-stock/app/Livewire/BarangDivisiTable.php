<?php

namespace App\Livewire;

use App\Models\Barang;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Data Barang versi terbatas untuk admin divisi & kepala divisi (gambar, nama, UOM, stok).
 */
class BarangDivisiTable extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public $search = '';
    public $perPage = 10;

    public function updated($property)
    {
        if (in_array($property, ['search', 'perPage'])) {
            $this->resetPage();
        }
    }

    public function render()
    {
        $query = Barang::select('id', 'gambar', 'nama_barang', 'uom', 'stok', 'price');

        $search = trim($this->search);
        if ($search !== '') {
            $query->where(fn ($q) => $q->where('nama_barang', 'like', "%{$search}%")->orWhere('uom', 'like', "%{$search}%"));
        }

        // Barang bersatuan non-Pcs dulu, lalu harga tertinggi (sama dengan urutan lama)
        $query->orderByRaw("CASE WHEN uom IS NULL OR LOWER(uom) = 'pcs' THEN 1 ELSE 0 END")
            ->orderByRaw('CAST(price AS UNSIGNED) DESC')
            ->orderBy('id');

        $perPage = (int) $this->perPage === -1 ? max($query->count(), 1) : (int) $this->perPage;

        return view('livewire.barang-divisi-table', ['barangs' => $query->paginate($perPage)]);
    }
}
