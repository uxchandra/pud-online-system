<?php

namespace App\Livewire\Admin;

use App\Http\Controllers\Controller;
use App\Models\Delivery;
use App\Models\GeneralDelivery;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Menu Delivery > Surat Jalan: pemantauan semua SJ supplier.
 *  - tab PO Warehouse: diterima gudang lewat Scan SJ
 *  - tab PO General  : dikonfirmasi admin department penerima (menu Penerimaan Barang); di sini hanya dipantau
 */
class DeliveryList extends Component
{
    use WithPagination;

    /** warehouse | general */
    #[Url(except: 'warehouse')]
    public string $jenis = 'warehouse';

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $status = '';

    #[Url(as: 'per_page', except: '20')]
    public string $perPage = '20';

    public ?int $detailId = null;

    public function updated($property): void
    {
        if (in_array($property, ['search', 'status', 'perPage'], true)) {
            $this->resetPage();
        }
    }

    public function pilihJenis(string $jenis): void
    {
        $this->jenis = $jenis === 'general' ? 'general' : 'warehouse';
        $this->reset('status', 'detailId');
        $this->resetPage();
    }

    public function lihat(int $id): void
    {
        $this->detailId = $id;
    }

    public function tutup(): void
    {
        $this->detailId = null;
    }

    public function render()
    {
        $search = trim($this->search);
        $perPage = (int) $this->perPage;
        $perPage = in_array($perPage, Controller::PER_PAGE_OPTIONS, true) ? $perPage : 20;
        $general = $this->jenis === 'general';
        $cariSupplier = fn ($q) => $q->orWhereHas('supplier', fn ($q) => $q->where('name', 'like', "%{$search}%")
            ->orWhereHas('company', fn ($q) => $q->where('name', 'like', "%{$search}%")));

        if ($general) {
            $deliveries = GeneralDelivery::with('supplier.company', 'penerima:id,name',
                    'purchaseOrder:id,po_number,pb_general_id', 'purchaseOrder.pbGeneral:id,nomor,department_id', 'purchaseOrder.pbGeneral.department:id,name')
                ->withSum('items', 'qty_kirim')
                ->withSum('items', 'qty_terima')
                ->when($search !== '', fn ($q) => $q->where(fn ($q) => $cariSupplier($q
                    ->where('nomor_sj', 'like', "%{$search}%")
                    ->orWhereHas('purchaseOrder', fn ($q) => $q->where('po_number', 'like', "%{$search}%"))
                    ->orWhereHas('purchaseOrder.pbGeneral.department', fn ($q) => $q->where('name', 'like', "%{$search}%")))))
                ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
                // Yang belum dikonfirmasi tampil paling atas, terlama dulu
                ->orderByRaw("status = 'shipped' desc")
                ->orderByRaw("case when status = 'shipped' then tanggal_kirim end asc")
                ->orderByDesc('id')
                ->paginate($perPage);
        } else {
            $deliveries = Delivery::with('po:id,nomor_po', 'supplier.company')
                ->withSum('items', 'qty_kirim')
                ->withSum('items', 'qty_terima')
                ->when($search !== '', fn ($q) => $q->where(fn ($q) => $cariSupplier($q
                    ->where('nomor_sj', 'like', "%{$search}%")
                    ->orWhereHas('po', fn ($q) => $q->where('nomor_po', 'like', "%{$search}%")))))
                ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
                ->orderByRaw("status = 'shipped' desc")
                ->orderByDesc('id')
                ->paginate($perPage);
        }

        $detail = null;
        if ($this->detailId) {
            $detail = $general
                ? GeneralDelivery::with('items', 'supplier.company', 'penerima:id,name', 'purchaseOrder.pbGeneral.department')->find($this->detailId)
                : Delivery::with('items', 'po', 'supplier.company')->find($this->detailId);
        }

        return view('livewire.admin.delivery-list', [
            'deliveries'      => $deliveries,
            'detail'          => $detail,
            'general'         => $general,
            'menunggu'        => [
                'warehouse' => Delivery::where('status', Delivery::STATUS_SHIPPED)->count(),
                'general'   => GeneralDelivery::where('status', GeneralDelivery::STATUS_SHIPPED)->count(),
            ],
            // Admin (cadangan) / role dengan menu Penerimaan Barang bisa langsung menuju halaman konfirmasi
            'bisaKonfirmasi'  => auth()->user()->role?->hasMenuAccess('admin_penerimaan') && auth()->user()->can('penerimaan.confirm'),
        ]);
    }
}
