<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Karyawan;

/**
 * Halaman Karyawan. Daftar & hapus: Livewire KaryawanList; tambah/edit: Livewire KaryawanForm.
 */
class KaryawanController extends Controller
{
    public function index()
    {
        return view('admin.karyawan.index');
    }

    public function create()
    {
        return view('admin.karyawan.create');
    }

    public function edit(Karyawan $karyawan)
    {
        return view('admin.karyawan.edit', compact('karyawan'));
    }
}
