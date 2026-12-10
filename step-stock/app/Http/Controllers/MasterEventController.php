<?php

namespace App\Http\Controllers;

class MasterEventController extends Controller
{
    public function index()
    {
        // Daftar, tambah/edit/hapus, blocking mode & reset stok ditangani komponen Livewire StoEventTable
        return view('sto.event.index');
    }
}
