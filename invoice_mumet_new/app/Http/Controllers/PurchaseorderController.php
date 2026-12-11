<?php

namespace App\Http\Controllers;

use App\Models\PbGeneral;
use App\Models\PurchaseOrder;
use App\Models\Role;
use App\Models\User;
use Illuminate\Validation\Rule;

class PurchaseOrderController extends Controller
{
    public function index()
    {
        // Daftar, edit, close & hapus PO ditangani komponen Livewire App\Livewire\Admin\PurchaseOrderList.
        return view('admin.po-index');
    }

    public function create()
    {
        // Form tambah PO (banyak supplier & nomor PO) ditangani komponen Livewire App\Livewire\Admin\PurchaseOrderCreate.
        return view('admin.po-create');
    }

    public function show(PurchaseOrder $purchaseOrder)
    {
        // User department hanya boleh membuka PO dari PB department-nya
        abort_unless(PurchaseOrder::terlihatOleh(auth()->user())->whereKey($purchaseOrder->id)->exists(), 404);
        $purchaseOrder->load('supplier.company', 'invoices.ticket');
        return view('admin.po-show', compact('purchaseOrder'));
    }

    /**
     * Aturan validasi edit PO (dipakai komponen Livewire PurchaseOrderList).
     */
    public static function rules(?PurchaseOrder $purchaseOrder = null): array
    {
        return [
            'supplier_id' => [
                'required',
                Rule::exists('users', 'id')->where(function ($query) {
                    $query->whereIn('role_id', Role::where('name', 'supplier')->pluck('id'));
                }),
            ],
            'po_number' => [
                'required', 'string', 'max:255',
                Rule::unique('purchase_orders', 'po_number')->ignore($purchaseOrder?->id),
            ],
            'po_date' => 'required|date',
            'pb_general_id' => ['nullable', self::pbGeneralRule()],
            'notes' => 'nullable|string',
        ];
    }

    /** PB General yang boleh dikaitkan ke PO: hanya yang sudah Approved. */
    public static function pbGeneralRule()
    {
        return Rule::exists('pb_general', 'id')->where('status', PbGeneral::STATUS_APPROVED);
    }

    /** Pilihan PB General (Approved) untuk form PO: [['id', 'label'], ...], label memuat department. */
    public static function pbGeneralOptions(): array
    {
        return PbGeneral::with('department:id,name')
            ->where('status', PbGeneral::STATUS_APPROVED)
            ->orderByDesc('approved_at')->orderByDesc('id')
            ->get(['id', 'nomor', 'department_id'])
            ->map(fn ($pb) => ['id' => $pb->id, 'label' => $pb->nomor . ' — ' . ($pb->department?->name ?? '-')])
            ->all();
    }

    public static function supplierOptions()
    {
        return User::whereHas('role', fn($q) => $q->where('name', 'supplier'))
            ->with('company')
            ->orderBy('name')
            ->get();
    }
}
