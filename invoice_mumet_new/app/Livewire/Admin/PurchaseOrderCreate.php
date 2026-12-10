<?php

namespace App\Livewire\Admin;

use App\Http\Controllers\PurchaseOrderController;
use App\Models\PurchaseOrder;
use App\Models\Role;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * Halaman Tambah PO: beberapa supplier sekaligus, tiap supplier bisa banyak nomor PO.
 */
class PurchaseOrderCreate extends Component
{
    public array $groups = [];

    public function mount(): void
    {
        $this->groups = [$this->blankGroup()];
    }

    public function addGroup(): void
    {
        $this->groups[] = $this->blankGroup();
    }

    public function removeGroup(int $index): void
    {
        if (count($this->groups) > 1) {
            array_splice($this->groups, $index, 1);
            $this->resetValidation();
        }
    }

    public function addRow(int $groupIndex): void
    {
        $this->groups[$groupIndex]['pos'][] = $this->blankRow();
    }

    public function removeRow(int $groupIndex, int $rowIndex): void
    {
        if (count($this->groups[$groupIndex]['pos']) > 1) {
            array_splice($this->groups[$groupIndex]['pos'], $rowIndex, 1);
            $this->resetValidation();
        }
    }

    public function store(): void
    {
        $validated = $this->validate([
            'groups' => 'required|array|min:1',
            'groups.*.supplier_id' => [
                'required',
                Rule::exists('users', 'id')->where(function ($query) {
                    $query->whereIn('role_id', Role::where('name', 'supplier')->pluck('id'));
                }),
            ],
            'groups.*.pos' => 'required|array|min:1',
            'groups.*.pos.*.po_number' => [
                'required', 'string', 'max:255', 'distinct',
                Rule::unique('purchase_orders', 'po_number'),
            ],
            'groups.*.pos.*.po_date' => 'required|date',
            'groups.*.pos.*.pb_general_id' => ['nullable', PurchaseOrderController::pbGeneralRule()],
        ], [
            'groups.*.supplier_id.required' => 'Supplier wajib dipilih.',
            'groups.*.pos.*.po_number.required' => 'Nomor PO wajib diisi.',
            'groups.*.pos.*.po_number.distinct' => 'Nomor PO ini diisi lebih dari sekali.',
            'groups.*.pos.*.po_number.unique' => 'Nomor PO sudah terdaftar.',
            'groups.*.pos.*.po_date.required' => 'Tanggal PO wajib diisi.',
        ], [
            'groups.*.supplier_id' => 'supplier',
            'groups.*.pos.*.po_number' => 'nomor PO',
            'groups.*.pos.*.po_date' => 'tanggal PO',
            'groups.*.pos.*.pb_general_id' => 'PB General',
        ]);

        $count = 0;
        DB::transaction(function () use ($validated, &$count) {
            foreach ($validated['groups'] as $group) {
                foreach ($group['pos'] as $po) {
                    PurchaseOrder::create([
                        'supplier_id' => $group['supplier_id'],
                        'po_number' => trim($po['po_number']),
                        'po_date' => $po['po_date'],
                        'pb_general_id' => ($po['pb_general_id'] ?? '') ?: null,
                        // PO baru masuk Draft; dirilis ke supplier lewat tombol Release di PO List
                        'status' => PurchaseOrder::STATUS_DRAFT,
                    ]);
                    $count++;
                }
            }
        });

        // Pesan sukses tampil di halaman daftar PO (flash di layout); pindah halaman tanpa reload.
        session()->flash('success', "{$count} PO berhasil dibuat sebagai Draft. Release PO supaya terlihat oleh supplier.");
        $this->redirectRoute('admin.purchase-orders.index', navigate: true);
    }

    private function blankGroup(): array
    {
        return ['supplier_id' => '', 'pos' => [$this->blankRow()]];
    }

    private function blankRow(): array
    {
        return ['po_number' => '', 'po_date' => '', 'pb_general_id' => ''];
    }

    public function render()
    {
        return view('livewire.admin.purchase-order-create', [
            'supplierOptions' => PurchaseOrderController::supplierOptions()
                ->map(fn ($s) => ['id' => $s->id, 'label' => $s->company->name ?? $s->name])
                ->values()
                ->all(),
            'pbGeneralOptions' => PurchaseOrderController::pbGeneralOptions(),
        ]);
    }
}
