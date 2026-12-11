<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\DeliveryController as SupplierDeliveryController;
use App\Http\Controllers\GeneralDeliveryController;
use App\Models\Delivery;
use App\Models\GeneralDelivery;
use Illuminate\Support\Facades\Storage;

/**
 * Menu Delivery (pemantauan admin/manager). Daftar ditangani komponen Livewire
 * Admin\OutstandingPoList dan Admin\DeliveryList (tab PO Warehouse & PO General);
 * SJ dibuat supplier (App\Http\Controllers\DeliveryController & GeneralDeliveryController).
 */
class DeliveryController extends Controller
{
    public function outstanding()
    {
        return view('admin.delivery.outstanding');
    }

    public function index()
    {
        return view('admin.delivery.index');
    }

    public function print(Delivery $delivery)
    {
        return SupplierDeliveryController::halamanCetak($delivery);
    }

    public function printGeneral(GeneralDelivery $generalDelivery)
    {
        return GeneralDeliveryController::halamanCetak($generalDelivery);
    }

    /** Foto SJ bertanda tangan yang diunggah department saat konfirmasi penerimaan. */
    public function fotoGeneral(GeneralDelivery $generalDelivery)
    {
        abort_unless($generalDelivery->foto_sj && Storage::disk('local')->exists($generalDelivery->foto_sj), 404);

        return Storage::disk('local')->response($generalDelivery->foto_sj);
    }
}
