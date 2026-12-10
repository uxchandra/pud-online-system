<?php

namespace App\Http\Controllers;

use App\Models\BarangKeluar;

class BarangKeluarController extends Controller
{
    public function index()
    {
        // Tabel, pencarian & detail ditangani komponen Livewire BarangKeluarTable
        return view('barang-keluar.index');
    }

    // Barang keluar manual (tanpa permintaan): komponen Livewire BarangKeluarForm
    public function create()
    {
        return view('barang-keluar.create', ['order' => null]);
    }

    // Edit item/qty/tanggal: komponen Livewire BarangKeluarEdit
    public function edit(BarangKeluar $barangKeluar)
    {
        return view('barang-keluar.edit', compact('barangKeluar'));
    }
}
