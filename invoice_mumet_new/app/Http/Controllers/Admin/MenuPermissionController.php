<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;

class MenuPermissionController extends Controller
{
    /**
     * Halaman kelola permission menu sebuah role (form & simpan: Livewire RolePermissions).
     */
    public function index(Role $role)
    {
        return view('admin.roles.permissions', compact('role'));
    }
}
