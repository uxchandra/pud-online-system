<?php

namespace App\Http\Controllers;

class SupplierController extends Controller
{
    /**
     * Halaman Supplier. CRUD dan import ditangani komponen Livewire SupplierTable.
     */
    public function index()
    {
        return view('supplier.index');
    }
}
