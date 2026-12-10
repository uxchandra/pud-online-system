<?php

namespace App\Livewire\Admin;

use App\Http\Controllers\Controller;
use App\Models\DocumentApproval;
use App\Models\PbGeneral;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Daftar PB General (menu Permintaan Barang > General).
 * Tab "Waiting My Approval" berisi PB yang tahap aktifnya menunggu user ini.
 */
class PbGeneralList extends Component
{
    use WithPagination;

    #[Url(except: 'all')]
    public string $scope = 'all';

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $status = '';

    #[Url(as: 'per_page', except: '20')]
    public string $perPage = '20';

    public function updated(string $property): void
    {
        if (in_array($property, ['scope', 'search', 'status', 'perPage'], true)) {
            $this->resetPage();
        }
    }

    public function pilihScope(string $scope): void
    {
        $this->scope = $scope === 'pending' ? 'pending' : 'all';
        $this->resetPage();
    }

    private function perPageValue(): int
    {
        if ($this->perPage === 'all') {
            return PHP_INT_MAX;
        }
        $perPage = (int) $this->perPage;

        return in_array($perPage, Controller::PER_PAGE_OPTIONS, true) ? $perPage : 20;
    }

    public function render()
    {
        $user = auth()->user();
        $search = trim($this->search);

        $pbs = PbGeneral::query()
            ->with('department:id,name', 'createdBy:id,name')
            ->withCount('items')
            ->when($this->scope === 'pending', fn ($q) => $q->menungguApprovalDari($user), fn ($q) => $q->terlihatOleh($user))
            ->when($this->status !== '' && $this->scope !== 'pending', fn ($q) => $q->where('status', $this->status))
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('nomor', 'like', "%{$search}%")
                ->orWhere('tehai_hyou_no', 'like', "%{$search}%")
                ->orWhereHas('items', fn ($q) => $q->where('nama_barang', 'like', "%{$search}%")->orWhere('kode_barang', 'like', "%{$search}%"))))
            ->latest('updated_at')
            ->paginate($this->perPageValue());

        // Tahap aktif PB yang sedang In Approval, untuk kolom "Waiting for"
        $tahapAktif = DocumentApproval::with('approver:id,name')
            ->where('document_type', PbGeneral::DOCUMENT_TYPE)
            ->where('status', DocumentApproval::STATUS_PENDING)
            ->whereIn('document_id', $pbs->getCollection()->where('status', PbGeneral::STATUS_IN_APPROVAL)->pluck('id'))
            ->get()
            ->filter(fn ($a) => ($pb = $pbs->getCollection()->firstWhere('id', $a->document_id)) && $a->round === $pb->round && $a->step_order === $pb->current_step)
            ->keyBy('document_id');

        return view('livewire.admin.pb-general-list', [
            'pbs'             => $pbs,
            'tahapAktif'      => $tahapAktif,
            'jumlahMenunggu'  => PbGeneral::menungguApprovalDari($user)->count(),
            'bisaBuat'        => (bool) $user->department_id,
        ]);
    }
}
