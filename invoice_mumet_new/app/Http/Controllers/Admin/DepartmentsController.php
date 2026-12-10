<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;

/**
 * Halaman Departments. Daftar & hapus: Livewire DepartmentList; tambah/edit: Livewire DepartmentForm.
 */
class DepartmentsController extends Controller
{
    public function index()
    {
        return view('admin.departments.index');
    }

    public function create()
    {
        return view('admin.departments.create');
    }

    public function edit(Department $department)
    {
        return view('admin.departments.edit', compact('department'));
    }
}
