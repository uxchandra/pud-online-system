<?php

namespace App\Http\Controllers;

class BarangNGController extends Controller
{
    public function index()
    {
        // Tabel, pencarian & detail ditangani komponen Livewire BarangNgTable
        return view('barang-ng.index');
    }

    public function create()
    {
        // Scan/pilih barang NG & simpan (stok berkurang) ditangani komponen Livewire BarangNgForm
        return view('barang-ng.create');
    }
}
