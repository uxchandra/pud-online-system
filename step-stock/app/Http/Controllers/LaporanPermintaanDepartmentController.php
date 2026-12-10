<?php

namespace App\Http\Controllers;

use App\Models\Department;

class LaporanPermintaanDepartmentController extends Controller
{
    public function index()
    {
        $departments = Department::withCount('orders')->get();
        return view('laporan-permintaan-department.index', compact('departments'));
    }

    public function show($id)
    {
        // Tabel, pencarian & detail permintaan ditangani komponen Livewire LaporanPermintaanDepartmentTable
        return view('laporan-permintaan-department.show', [
            'department' => Department::findOrFail($id),
        ]);
    }
}
