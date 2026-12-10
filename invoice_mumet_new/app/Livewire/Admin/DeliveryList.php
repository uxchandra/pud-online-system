<?php

namespace App\Livewire\Admin;

use App\Http\Controllers\Controller;
use App\Models\Delivery;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Menu Delivery > Surat Jalan: semua SJ supplier untuk PO warehouse beserta status penerimaan dari gudang.
 */
class DeliveryList extends Component
{
    use WithPagination;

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

        $deliveries = Delivery::with('po:id,nomor_po', 'supplier.company')
            ->withSum('items', 'qty_kirim')
            ->withSum('items', 'qty_terima')
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('nomor_sj', 'like', "%{$search}%")
                ->orWhereHas('po', fn ($q) => $q->where('nomor_po', 'like', "%{$search}%"))
                ->orWhereHas('supplier', fn ($q) => $q->where('name', 'like', "%{$search}%")
                    ->orWhereHas('company', fn ($q) => $q->where('name', 'like', "%{$search}%")))))
            ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
            ->orderByRaw("status = 'shipped' desc")
            ->orderByDesc('id')
            ->paginate(in_array($perPage, Controller::PER_PAGE_OPTIONS, true) ? $perPage : 20);

        return view('livewire.admin.delivery-list', [
            'deliveries' => $deliveries,
            'detail'     => $this->detailId ? Delivery::with('items', 'po', 'supplier.company')->find($this->detailId) : null,
        ]);
    }
}
