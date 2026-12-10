<?php

namespace App\Livewire\Admin;

use App\Http\Controllers\Controller;
use App\Models\PbWarehouse;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Daftar PB yang dikirim sistem gudang (step-stock). Persetujuan & edit di PermintaanWarehouseDetail.
 */
class PermintaanWarehouseList extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $status = '';

    #[Url(as: 'per_page', except: '20')]
    public string $perPage = '20';

    public function updated($property): void
    {
        if (in_array($property, ['search', 'status', 'perPage'], true)) {
            $this->resetPage();
        }
    }

    public function render()
    {
        $search = trim($this->search);
        $perPage = (int) $this->perPage;

        $pbs = PbWarehouse::withCount('items')
            ->with('approvedBy:id,name')
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('nomor_pb', 'like', "%{$search}%")
                ->orWhere('dibuat_oleh', 'like', "%{$search}%")
                ->orWhereHas('items', fn ($q) => $q->where('nama_barang', 'like', "%{$search}%")->orWhere('kode_barang', 'like', "%{$search}%"))))
            ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
            // Yang menunggu persetujuan selalu di atas
            ->orderByRaw("status = 'menunggu' desc")
            ->orderByDesc('tanggal_pengajuan')
            ->paginate(in_array($perPage, Controller::PER_PAGE_OPTIONS, true) ? $perPage : 20);

        return view('livewire.admin.permintaan-warehouse-list', [
            'pbs'             => $pbs,
            'jumlahMenunggu'  => PbWarehouse::where('status', PbWarehouse::STATUS_MENUNGGU)->count(),
        ]);
    }
}
