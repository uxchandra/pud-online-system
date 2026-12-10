<?php

namespace App\Http\Controllers;

use Spatie\Permission\Models\Role;

class PermissionController extends Controller
{
    public function index()
    {
        // Daftar role & pengaturan permission ditangani komponen Livewire PermissionManager
        return view('permissions.index');
    }

    // Link lama: buka halaman daftar dengan modal role tersebut
    public function edit(Role $role)
    {
        return redirect()->route('permissions.index', ['role' => $role->id]);
    }
}
