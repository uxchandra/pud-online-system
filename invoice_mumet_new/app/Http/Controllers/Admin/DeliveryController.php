<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\DeliveryController as SupplierDeliveryController;
use App\Models\Delivery;

/**
 * Menu Delivery (pemantauan admin/manager). Daftar ditangani komponen Livewire
 * Admin\OutstandingPoList dan Admin\DeliveryList; SJ dibuat supplier (App\Http\Controllers\DeliveryController).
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
}
