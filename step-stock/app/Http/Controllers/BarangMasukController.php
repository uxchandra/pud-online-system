<?php

namespace App\Http\Controllers;

use App\Models\Barang;

class BarangMasukController extends Controller
{
    public function index()
    {
        // Daftar per tanggal, detail & edit transaksi ditangani komponen Livewire BarangMasukTable
        return view('barang-masuk.index');
    }

    public function create()
    {
        // Form scan/pilih barang & simpan ditangani komponen Livewire BarangMasukForm
        return view('barang-masuk.create');
    }

    // Cari barang berdasarkan kode (dipakai form yang belum memakai Livewire)
    public function getBarangByKode($kode)
    {
        $barang = Barang::where('kode', $kode)->first();

        return response()->json($barang ? ['success' => true, 'barang' => $barang] : ['success' => false]);
    }
}
