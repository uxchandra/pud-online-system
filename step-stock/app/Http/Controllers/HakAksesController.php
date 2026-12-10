<?php

namespace App\Http\Controllers;

class HakAksesController extends Controller
{
    public function index()
    {
        // Daftar, tambah/edit & hapus role ditangani komponen Livewire RoleTable
        return view('hak-akses.index');
    }
}
