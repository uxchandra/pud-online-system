<?php

namespace App\Http\Controllers;

class ManajemenUserController extends Controller
{
    public function index()
    {
        // Daftar, tambah/edit (multi department), hapus & import ditangani komponen Livewire PenggunaTable
        return view('data-pengguna.index');
    }
}
