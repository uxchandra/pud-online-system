<?php

namespace App\Http\Controllers;

class ScanLabelController extends Controller
{
    public function index()
    {
        // Scan kode, input stok aktual (baru/tambah/ganti) & total scan ditangani komponen Livewire ScanLabelSto
        return view('sto.scan.index');
    }
}
