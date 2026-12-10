<?php

namespace App\Livewire\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\PurchaseOrderController;
use App\Models\Department;
use App\Models\PurchaseOrder;
use App\Models\User;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * PO List: PO general (bukan dari PO Warehouse). Tampilan mengikuti PO Warehouse:
 * tab tahap (Draft → Open → Delivery → Invoice → Completed, Cancelled),
 * filter department (dari PB General asal PO) & supplier.
 */
class PurchaseOrderList extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    /** Tab tahap PO: all | draft | open | delivery | invoice | completed | cancelled */
    #[Url(except: 'all')]
    public string $tab = 'all';

    /** id department, 'none' = PO tanpa PB General / department */
    #[Url(as: 'dept', except: '')]
    public string $filterDept = '';

    #[Url(as: 'supplier', except: '')]
    public string $filterSupplier = '';

    #[Url(as: 'per_page', except: '20')]
    public string $perPage = '20';

    public ?int $detailId = null;

    // Form edit PO (modal)
    public ?int $editingId = null;
    public $supplier_id = '';
    public $pb_general_id = '';
    public string $po_number = '';
    public string $po_date = '';
    public ?string $notes = '';

    public function updated($property): void
    {
        if (in_array($property, ['search', 'perPage', 'filterDept', 'filterSupplier'], true)) {
            $this->resetPage();
        }
    }

    public function pilihTab(string $tab): void
    {
        $this->tab = array_key_exists($tab, PurchaseOrder::TAHAP) ? $tab : 'all';
        $this->resetPage();
    }

    public function resetFilter(): void
    {
        $this->reset('search', 'filterDept', 'filterSupplier');
        $this->resetPage();
    }

    public function lihat(int $id): void
    {
        $this->detailId = $id;
    }

    public function tutupDetail(): void
    {
        $this->reset('detailId');
    }

    /* ---------- Release / cancel PO ---------- */

    /** Draft → Open: PO terlihat di akun supplier dan bisa ditagih. */
    public function release(int $id): void
    {
        $po = PurchaseOrder::general()->findOrFail($id);

        if (! $po->isDraft()) {
            $this->toast('error', 'Only draft POs can be released.');
            return;
        }

        $po->update(['status' => PurchaseOrder::STATUS_OPEN]);
        $this->toast('success', "PO {$po->po_number} released. It is now visible to the supplier.");
    }

    /** Batalkan PO yang belum ditagih (draft atau open tanpa invoice). */
    public function batalkan(int $id): void
    {
        $po = PurchaseOrder::general()->withCount('invoices')->findOrFail($id);

        if (! in_array($po->status, [PurchaseOrder::STATUS_DRAFT, PurchaseOrder::STATUS_OPEN], true) || $po->invoices_count > 0) {
            $this->toast('error', 'Only draft/open POs without an invoice can be cancelled.');
            return;
        }

        $po->update(['status' => PurchaseOrder::STATUS_CANCELLED]);
        $this->toast('success', "PO {$po->po_number} cancelled.");
    }

    /* ---------- Edit / close / hapus PO ---------- */

    public function edit(int $id): void
    {
        $po = PurchaseOrder::general()->findOrFail($id);

        if ($po->isCancelled()) {
            $this->toast('error', 'A cancelled PO cannot be edited.');
            return;
        }

        $this->resetValidation();
        $this->editingId = $po->id;
        $this->supplier_id = $po->supplier_id;
        $this->pb_general_id = $po->pb_general_id ? (string) $po->pb_general_id : '';
        $this->po_number = $po->po_number;
        $this->po_date = $po->po_date->format('Y-m-d');
        $this->notes = $po->notes;
    }

    public function cancelEdit(): void
    {
        $this->reset('editingId', 'supplier_id', 'pb_general_id', 'po_number', 'po_date', 'notes');
        $this->resetValidation();
    }

    public function update(): void
    {
        $po = PurchaseOrder::general()->findOrFail($this->editingId);

        $validated = $this->validate(PurchaseOrderController::rules($po), [], ['pb_general_id' => 'PB General']);
        $validated['pb_general_id'] = $validated['pb_general_id'] ?: null;
        $po->update($validated);

        $this->cancelEdit();
        $this->toast('success', 'PO updated.');
    }

    public function close(int $id): void
    {
        $po = PurchaseOrder::general()->findOrFail($id);

        if (! $po->bisaDitagih()) {
            $this->toast('error', 'Only open/invoiced POs can be closed.');
            return;
        }

        $po->update(['status' => PurchaseOrder::STATUS_CLOSED]);
        $this->toast('success', "PO {$po->po_number} closed.");
    }

    public function delete(int $id): void
    {
        $po = PurchaseOrder::general()->findOrFail($id);

        if ($po->invoices()->exists()) {
            $this->toast('error', 'This PO already has an invoice and cannot be deleted.');
            return;
        }

        $po->delete();
        $this->toast('success', "PO {$po->po_number} deleted.");
    }

    private function toast(string $type, string $message): void
    {
        $this->dispatch('toast', type: $type, message: $message);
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
        $search = trim($this->search);
        $tab = array_key_exists($this->tab, PurchaseOrder::TAHAP) ? $this->tab : 'all';

        // Query dasar (pencarian & filter) dipakai untuk daftar maupun angka di setiap tab
        $dasar = fn () => PurchaseOrder::general()
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('po_number', 'like', "%{$search}%")
                ->orWhereHas('pbGeneral', fn ($q) => $q->where('nomor', 'like', "%{$search}%"))
                ->orWhereHas('supplier', fn ($q) => $q->where('name', 'like', "%{$search}%")
                    ->orWhereHas('company', fn ($q) => $q->where('name', 'like', "%{$search}%")))))
            ->when($this->filterDept !== '', fn ($q) => $this->filterDept === 'none'
                ? $q->whereNull('pb_general_id')
                : $q->whereHas('pbGeneral', fn ($q) => $q->where('department_id', (int) $this->filterDept)))
            ->when($this->filterSupplier !== '', fn ($q) => $q->where('supplier_id', (int) $this->filterSupplier));

        $jumlah = collect(PurchaseOrder::TAHAP)->map(fn ($label, $tahap) => $dasar()->tahap($tahap)->count());
        $jumlah['all'] = $dasar()->count();

        $pos = $dasar()
            ->with([
                'supplier.company',
                'pbGeneral:id,nomor,department_id',
                'pbGeneral.department:id,name',
                // Invoice & tiket untuk kolom pengiriman dan tagihan
                'invoices.ticket',
            ])
            ->withCount('invoices')
            ->when($tab !== 'all', fn ($q) => $q->tahap($tab))
            ->orderByRaw("status = 'draft' desc")
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($this->perPageValue());

        // Tahap tiap PO di halaman ini (stepper di tab All & badge aksi)
        $tahapPo = [];
        if ($pos->isNotEmpty()) {
            if ($tab !== 'all') {
                $tahapPo = $pos->pluck('id')->mapWithKeys(fn ($id) => [$id => $tab])->all();
            } else {
                foreach (array_keys(PurchaseOrder::TAHAP) as $tahap) {
                    foreach (PurchaseOrder::tahap($tahap)->whereIn('id', $pos->pluck('id'))->pluck('id') as $id) {
                        $tahapPo[$id] = $tahap;
                    }
                }
            }
        }

        // Pilihan filter supplier: hanya supplier yang punya PO general
        $supplierFilter = User::with('company:id,name')
            ->whereIn('id', PurchaseOrder::general()->select('supplier_id'))
            ->get(['id', 'name', 'company_id'])
            ->map(fn ($s) => ['id' => $s->id, 'label' => $s->company->name ?? $s->name])
            ->sortBy('label', SORT_NATURAL | SORT_FLAG_CASE)->values()->all();

        $detail = $this->detailId ? PurchaseOrder::general()
            ->with(['supplier.company', 'pbGeneral.department:id,name', 'invoices.ticket'])
            ->find($this->detailId) : null;

        return view('livewire.admin.purchase-order-list', [
            'pos'              => $pos,
            'tabAktif'         => $tab,
            'jumlah'           => $jumlah,
            'tahapPo'          => $tahapPo,
            'departments'      => Department::orderBy('name')->get(['id', 'name']),
            'supplierFilter'   => $supplierFilter,
            'detail'           => $detail,
            'detailTahap'      => $detail?->tahapSekarang(),
            'suppliers'        => $this->editingId ? PurchaseOrderController::supplierOptions() : collect(),
            'pbGeneralOptions' => $this->editingId ? PurchaseOrderController::pbGeneralOptions() : [],
        ]);
    }
}
