<?php

namespace App\Http\Controllers;

class ScanSJController extends Controller
{
    // Daftar barang masuk hasil scan surat jalan (komponen Livewire ScanSjTable)
    public function index()
    {
        return view('scan-sj.index');
    }

    // Scan nomor surat jalan & simpan sebagai barang masuk (komponen Livewire ScanSjForm)
    public function scanForm()
    {
        return view('scan-sj.scan');
    }
}
