<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PoWarehouse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Menu Purchase Order > Warehouse. Daftar, pilih item, form & upload ditangani komponen Livewire
 * Admin\PoWarehouseList, PoWarehousePilih, PoWarehouseForm.
 */
class PoWarehouseController extends Controller
{
    public function index()
    {
        return view('admin.po-warehouse.index');
    }

    public function select()
    {
        return view('admin.po-warehouse.select');
    }

    // ?items=1,2,3 : id item PB terpilih dari halaman select
    public function create(Request $request)
    {
        return view('admin.po-warehouse.create', ['items' => (string) $request->query('items', '')]);
    }

    // Dokumen PO untuk dicetak & ditandatangani (format sama dengan step-stock)
    public function print(PoWarehouse $po)
    {
        $po->load('items', 'supplier.company', 'department', 'createdBy');

        return view('admin.po-warehouse.print', [
            'purchaseOrder' => $po,
            'company'       => $po->supplier?->company,
        ]);
    }

    // File PO bertanda tangan disimpan di disk privat, dibuka lewat route ini
    public function signed(PoWarehouse $po)
    {
        abort_if(! $po->file_signed || ! Storage::disk('local')->exists($po->file_signed), 404);

        return Storage::disk('local')->response($po->file_signed);
    }
}
