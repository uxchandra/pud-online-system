<?php

namespace App\Livewire\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\PurchaseOrderController;
use App\Models\Department;
use App\Models\GeneralDelivery;
use App\Models\PbGeneral;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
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
    /** Qty barang PO di form edit: [purchase_order_item_id => qty] */
    public array $itemQty = [];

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
        $this->pastikanBolehKelola();
        $po = $this->poQuery()->withCount('items')->findOrFail($id);

        if (! $po->isDraft()) {
            $this->toast('error', 'Only draft POs can be released.');
            return;
        }

        if ($po->pb_general_id && $po->items_count === 0) {
            $this->toast('error', 'This PO has no items. Add items from the PB via Edit before releasing.');
            return;
        }

        $po->update(['status' => PurchaseOrder::STATUS_OPEN]);
        $this->toast('success', "PO {$po->po_number} released. It is now visible to the supplier.");
    }

    /** Batalkan PO yang belum ditagih (draft atau open tanpa invoice). */
    public function batalkan(int $id): void
    {
        $this->pastikanBolehKelola();
        $po = $this->poQuery()->withCount('invoices')->findOrFail($id);

        if (! in_array($po->status, [PurchaseOrder::STATUS_DRAFT, PurchaseOrder::STATUS_OPEN], true) || $po->invoices_count > 0) {
            $this->toast('error', 'Only draft/open POs without an invoice can be cancelled.');
            return;
        }

        if ($this->punyaSuratJalan($po)) {
            $this->toast('error', 'This PO already has a delivery note. It cannot be cancelled.');
            return;
        }

        $po->update(['status' => PurchaseOrder::STATUS_CANCELLED]);
        $this->toast('success', "PO {$po->po_number} cancelled.");
    }

    /* ---------- Edit / close / hapus PO ---------- */

    public function edit(int $id): void
    {
        $this->pastikanBolehKelola();
        $po = $this->poQuery()->findOrFail($id);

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
        $this->itemQty = $po->items()->pluck('qty', 'id')->map(fn ($qty) => (float) $qty)->all();
    }

    public function cancelEdit(): void
    {
        $this->reset('editingId', 'supplier_id', 'pb_general_id', 'po_number', 'po_date', 'notes', 'itemQty');
        $this->resetValidation();
    }

    public function update(): void
    {
        $this->pastikanBolehKelola();
        $po = $this->poQuery()->with('items.deliveryItems.delivery', 'items.pbItem')->findOrFail($this->editingId);

        $rules = PurchaseOrderController::rules($po);
        // PO yang sudah terhubung ke PB tidak boleh dilepas dari PB (PO lama tanpa PB tetap boleh kosong)
        if ($po->pb_general_id) {
            $rules['pb_general_id'][0] = 'required';
        }
        $validated = $this->validate($rules, [], ['pb_general_id' => 'PB General']);
        $validated['pb_general_id'] = $validated['pb_general_id'] ? (int) $validated['pb_general_id'] : null;
        $gantiPb = $validated['pb_general_id'] !== $po->pb_general_id;

        if ($gantiPb && $this->punyaSuratJalan($po)) {
            $this->addError('pb_general_id', 'PB cannot be changed: this PO already has a delivery note.');
            return;
        }

        // Qty barang: tidak boleh di bawah yang sudah dikirim/diterima, tidak boleh melebihi sisa PB
        $qtyBaru = [];
        if (! $gantiPb) {
            foreach ($po->items as $item) {
                $qty = round((float) ($this->itemQty[$item->id] ?? $item->qty), 2);
                $minimal = round($item->qtyDalamPengiriman() + $item->qtyDiterima(), 2);
                $maksimal = $item->pbItem ? PurchaseOrderItem::sisaPb($item->pbItem, $po->id) : $item->qty;

                if ($qty < $minimal) {
                    $this->addError("itemQty.{$item->id}", "Min. {$minimal} (already shipped).");
                } elseif ($qty > $maksimal) {
                    $this->addError("itemQty.{$item->id}", "Max. {$maksimal} (remaining PB qty).");
                }
                $qtyBaru[$item->id] = $qty;
            }
            if ($this->getErrorBag()->isNotEmpty()) {
                return;
            }
            if ($po->items->isNotEmpty() && array_sum($qtyBaru) <= 0) {
                $this->addError('itemQty', 'A PO must keep at least one item.');
                return;
            }
        }

        DB::transaction(function () use ($po, $validated, $gantiPb, $qtyBaru) {
            $po->update($validated);

            if ($gantiPb) {
                // PB diganti (belum ada surat jalan): barang diganti dengan barang PB baru
                $po->items()->delete();
                if ($po->pb_general_id) {
                    $po->salinItemDariPb(PbGeneral::lockForUpdate()->findOrFail($po->pb_general_id));
                }
                return;
            }

            foreach ($po->items as $item) {
                $qty = $qtyBaru[$item->id];
                if ($qty <= 0 && $item->deliveryItems->isEmpty()) {
                    $item->delete();
                } elseif ($qty !== (float) $item->qty) {
                    $item->update(['qty' => $qty]);
                }
            }
        });

        $this->cancelEdit();
        $this->toast('success', $gantiPb ? 'PO updated. Items were replaced with the new PB items.' : 'PO updated.');
    }

    /** Tambahkan lagi barang PB yang belum dibuatkan PO (mis. setelah item dihapus). */
    public function ambilSisaPb(): void
    {
        $this->pastikanBolehKelola();
        $po = $this->poQuery()->findOrFail($this->editingId);

        if (! $po->pb_general_id) {
            return;
        }

        // Baris yang sudah ada diperbarui lewat qty, jadi hanya barang PB yang belum ada di PO ini yang ditambahkan
        $sudahAda = $po->items()->pluck('pb_general_item_id')->filter()->all();
        $jumlah = DB::transaction(function () use ($po, $sudahAda) {
            $jumlah = 0;
            foreach (PbGeneral::lockForUpdate()->findOrFail($po->pb_general_id)->items()->orderBy('line_no')->get() as $pbItem) {
                $sisa = PurchaseOrderItem::sisaPb($pbItem, $po->id);
                if (in_array($pbItem->id, $sudahAda, true) || $sisa <= 0) {
                    continue;
                }
                $po->items()->create([
                    'pb_general_item_id' => $pbItem->id, 'kode_barang' => $pbItem->kode_barang,
                    'nama_barang' => $pbItem->nama_barang, 'satuan' => $pbItem->satuan, 'qty' => $sisa,
                ]);
                $jumlah++;
            }

            return $jumlah;
        });

        $this->itemQty = $po->items()->pluck('qty', 'id')->map(fn ($qty) => (float) $qty)->all();
        $this->toast($jumlah ? 'success' : 'error', $jumlah ? "{$jumlah} item added from the PB." : 'No remaining PB items to add.');
    }

    public function close(int $id): void
    {
        $this->pastikanBolehKelola();
        $po = $this->poQuery()->findOrFail($id);

        if (! $po->bisaDitagih()) {
            $this->toast('error', 'Only open/invoiced POs can be closed.');
            return;
        }

        $po->update(['status' => PurchaseOrder::STATUS_CLOSED]);
        $this->toast('success', "PO {$po->po_number} closed.");
    }

    public function delete(int $id): void
    {
        $this->pastikanBolehKelola();
        $po = $this->poQuery()->findOrFail($id);

        if ($po->invoices()->exists()) {
            $this->toast('error', 'This PO already has an invoice and cannot be deleted.');
            return;
        }

        if ($po->generalDeliveries()->exists()) {
            $this->toast('error', 'This PO already has a delivery note and cannot be deleted.');
            return;
        }

        $po->delete();
        $this->toast('success', "PO {$po->po_number} deleted.");
    }

    /** PO General yang boleh dilihat user ini (semua department atau department sendiri). */
    private function poQuery()
    {
        return PurchaseOrder::general()->terlihatOleh(auth()->user());
    }

    private function pastikanBolehKelola(): void
    {
        abort_unless(auth()->user()->can('po.manage'), 403);
    }

    /** Ada surat jalan yang masih berjalan / sudah diterima (bukan batal/ditolak). */
    private function punyaSuratJalan(PurchaseOrder $po): bool
    {
        return $po->generalDeliveries()
            ->whereNotIn('status', [GeneralDelivery::STATUS_CANCELLED, GeneralDelivery::STATUS_REJECTED])
            ->exists();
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
        $dasar = fn () => $this->poQuery()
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
            ->whereIn('id', $this->poQuery()->select('supplier_id'))
            ->get(['id', 'name', 'company_id'])
            ->map(fn ($s) => ['id' => $s->id, 'label' => $s->company->name ?? $s->name])
            ->sortBy('label', SORT_NATURAL | SORT_FLAG_CASE)->values()->all();

        $detail = $this->detailId ? $this->poQuery()
            ->with([
                'supplier.company', 'pbGeneral.department:id,name', 'invoices.ticket',
                'items.deliveryItems.delivery', 'generalDeliveries' => fn ($q) => $q->withSum('items', 'qty_kirim')->latest('id'),
            ])
            ->find($this->detailId) : null;

        $editItems = $this->editingId
            ? PurchaseOrderItem::with('deliveryItems.delivery', 'pbItem')->where('purchase_order_id', $this->editingId)->get()
            : collect();

        return view('livewire.admin.purchase-order-list', [
            'pos'              => $pos,
            'tabAktif'         => $tab,
            'jumlah'           => $jumlah,
            'tahapPo'          => $tahapPo,
            'departments'      => auth()->user()->can('po.view_all') ? Department::orderBy('name')->get(['id', 'name']) : collect(),
            'bolehKelola'      => auth()->user()->can('po.manage'),
            'bolehBuat'        => auth()->user()->can('po.create'),
            'editItems'        => $editItems,
            'supplierFilter'   => $supplierFilter,
            'detail'           => $detail,
            'detailTahap'      => $detail?->tahapSekarang(),
            'suppliers'        => $this->editingId ? PurchaseOrderController::supplierOptions() : collect(),
            'pbGeneralOptions' => $this->editingId ? PurchaseOrderController::pbGeneralOptions() : [],
        ]);
    }
}
