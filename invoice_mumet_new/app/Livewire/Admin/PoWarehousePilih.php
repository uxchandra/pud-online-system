<?php

namespace App\Livewire\Admin;

use App\Models\PbWarehouse;
use App\Models\PbWarehouseItem;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Langkah 1 buat PO warehouse, dua tahap:
 *  a. pilih PB yang masih punya item siap PO (disetujui manager, belum ada PO);
 *  b. pilih item dari PB tersebut, dikelompokkan per supplier (supplier barang menurut gudang).
 * Item terpilih diteruskan ke PoWarehouseForm.
 */
class PoWarehousePilih extends Component
{
    use WithPagination;

    /** PB yang sedang dibuka; null = tampilkan daftar PB */
    #[Url(except: null)]
    public ?int $pb = null;

    #[Url(except: '')]
    public string $search = '';

    /** @var array<int, string> id item terpilih */
    public array $dipilih = [];

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function bukaPb(int $id): void
    {
        $this->pb = $id;
        $this->search = '';
        $this->dipilih = [];
    }

    public function kembaliKeDaftar(): void
    {
        $this->pb = null;
        $this->search = '';
        $this->dipilih = [];
    }

    public function lanjut(): void
    {
        $ids = PbWarehouseItem::siapPo()
            ->where('pb_warehouse_id', $this->pb)
            ->whereIn('id', array_map('intval', $this->dipilih))
            ->pluck('id');

        if ($ids->isEmpty()) {
            $this->dispatch('po-notif', type: 'warning', message: 'Pilih minimal satu item untuk dibuatkan PO.');
            return;
        }

        $this->redirectRoute('admin.po-warehouse.create', ['items' => $ids->implode(',')], navigate: true);
    }

    public function render()
    {
        $search = trim($this->search);

        $pbTerpilih = $this->pb
            ? PbWarehouse::whereHas('items', fn ($q) => $q->siapPo())->find($this->pb)
            : null;

        // PB tidak ada / sudah tidak punya item siap PO -> kembali ke daftar
        if ($this->pb && ! $pbTerpilih) {
            $this->pb = null;
        }

        if ($pbTerpilih) {
            $grup = $pbTerpilih->items()
                ->siapPo()
                ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                    ->where('nama_barang', 'like', "%{$search}%")
                    ->orWhere('kode_barang', 'like', "%{$search}%")
                    ->orWhere('supplier_gudang', 'like', "%{$search}%")))
                ->orderBy('supplier_gudang')
                ->orderBy('id')
                ->get()
                ->groupBy(fn ($item) => $item->supplier_gudang ?: 'Tanpa Supplier');

            return view('livewire.admin.po-warehouse-pilih', ['pbTerpilih' => $pbTerpilih, 'grup' => $grup]);
        }

        $pbs = PbWarehouse::whereHas('items', fn ($q) => $q->siapPo())
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('nomor_pb', 'like', "%{$search}%")
                ->orWhere('dibuat_oleh', 'like', "%{$search}%")
                ->orWhereHas('items', fn ($q) => $q->siapPo()->where(fn ($q) => $q
                    ->where('nama_barang', 'like', "%{$search}%")
                    ->orWhere('kode_barang', 'like', "%{$search}%")
                    ->orWhere('supplier_gudang', 'like', "%{$search}%")))))
            ->orderByDesc('tanggal_pengajuan')
            ->paginate(20);

        return view('livewire.admin.po-warehouse-pilih', [
            'pbTerpilih' => null,
            'pbs'        => $pbs,
        ]);
    }
}
