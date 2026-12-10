<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

class CompanyController extends Controller
{
    /**
     * Halaman Supplier. Daftar, filter, tambah/edit, aksi massal, export & kelola kategori
     * ditangani komponen Livewire App\Livewire\Admin\SupplierList.
     */
    public function index()
    {
        return view('admin.companies.index');
    }
}
