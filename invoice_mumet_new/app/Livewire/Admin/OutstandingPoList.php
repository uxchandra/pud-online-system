<?php

namespace App\Livewire\Admin;

use App\Http\Controllers\Controller;
use App\Models\PoWarehouse;
use App\Models\PoWarehouseItem;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Menu Delivery > Outstanding PO: PO warehouse (Signed) yang barangnya belum diterima semua.
 * Rekap dihitung dari surat jalan (lihat PoWarehouseItem::sisaKirim), jadi difilter di PHP.
 */
class OutstandingPoList extends Component
{
    use WithPagination;

    public const KONDISI_LABEL = [
        'not_shipped' => 'Not Shipped',
        'in_transit'  => 'Awaiting Receipt',
        'partial'     => 'Partially Received',
    ];

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $kondisi = '';

    #[Url(except: false)]
    public bool $overdue = false;

    #[Url(as: 'per_page', except: '20')]
    public string $perPage = '20';

    public ?int $detailId = null;

    public function updated($property): void
    {
        if (in_array($property, ['search', 'kondisi', 'overdue', 'perPage'], true)) {
            $this->resetPage();
        }
    }

    public function lihat(int $id): void
    {
        $this->detailId = $id;
    }

    public function tutup(): void
    {
        $this->detailId = null;
    }

    /**
     * Rekap qty satu PO: dipesan, dalam pengiriman, diterima, belum dikirim, dan kondisinya.
     */
    public static function rekap(PoWarehouse $po): array
    {
        $order = (int) $po->items->sum('qty');
        $transit = $po->items->sum(fn (PoWarehouseItem $item) => $item->qtyDalamPengiriman());
        $diterima = $po->items->sum(fn (PoWarehouseItem $item) => $item->qtyDiterima());
        $sisa = $po->items->sum(fn (PoWarehouseItem $item) => $item->sisaKirim());

        return [
            'order'    => $order,
            'transit'  => $transit,
            'diterima' => $diterima,
            'sisa'     => $sisa,
            'kondisi'  => match (true) {
                $transit > 0              => 'in_transit',
                $transit + $diterima > 0  => 'partial',
                default                   => 'not_shipped',
            },
            // Jadwal kirim = 5 hari kerja setelah tanggal PO (sama dengan dokumen PO)
            'terlambat' => $sisa > 0 && $po->tanggalKirim()->endOfDay()->isPast(),
        ];
    }

    public function render()
    {
        $search = trim($this->search);
        $perPage = (int) $this->perPage;
        $perPage = in_array($perPage, Controller::PER_PAGE_OPTIONS, true) ? $perPage : 20;

        $baris = PoWarehouse::with('items.deliveryItems.delivery', 'supplier.company')
            ->where('status', PoWarehouse::STATUS_SENT)
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('nomor_po', 'like', "%{$search}%")
                ->orWhereHas('supplier', fn ($q) => $q->where('name', 'like', "%{$search}%")
                    ->orWhereHas('company', fn ($q) => $q->where('name', 'like', "%{$search}%")))))
            ->orderBy('tanggal_po')
            ->orderBy('id')
            ->get()
            ->map(fn (PoWarehouse $po) => ['po' => $po] + self::rekap($po))
            ->filter(fn ($row) => $row['sisa'] + $row['transit'] > 0)
            ->when($this->kondisi !== '', fn ($rows) => $rows->where('kondisi', $this->kondisi))
            ->when($this->overdue, fn ($rows) => $rows->where('terlambat', true))
            ->values();

        $halaman = new LengthAwarePaginator($baris->forPage($this->getPage(), $perPage)->values(), $baris->count(), $perPage, $this->getPage());

        $detail = $this->detailId ? $baris->firstWhere('po.id', $this->detailId) : null;

        return view('livewire.admin.outstanding-po-list', [
            'rows'   => $halaman,
            'detail' => $detail,
        ]);
    }
}
