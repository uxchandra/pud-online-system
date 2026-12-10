<?php

namespace App\Http\Controllers;

use App\Models\Department;

class DepartmentController extends Controller
{
    /**
     * Halaman Department. CRUD-nya ditangani komponen Livewire DepartmentTable.
     */
    public function index()
    {
        return view('department.index');
    }

    /**
     * Dipakai dropdown department di halaman Laporan Barang Keluar.
     */
    public function getDepartments()
    {
        $departments = Department::orderBy('nama_departemen', 'asc')->get();
        return response()->json($departments);
    }
}
