<?php

namespace App\Http\Controllers;

class AccountSupplierController extends Controller
{
    public function index()
    {
        // Daftar, tambah/edit & hapus akun supplier ditangani komponen Livewire AkunSupplierTable
        return view('account-supplier.index');
    }
}
