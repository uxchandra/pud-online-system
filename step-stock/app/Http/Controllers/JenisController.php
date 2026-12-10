<?php

namespace App\Http\Controllers;

class JenisController extends Controller
{
    /**
     * Halaman Jenis Barang. CRUD-nya ditangani komponen Livewire JenisBarangTable.
     */
    public function index()
    {
        return view('jenis-barang.index');
    }
}
