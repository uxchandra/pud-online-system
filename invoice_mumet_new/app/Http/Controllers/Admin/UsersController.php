<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

class UsersController extends Controller
{
    public function index()
    {
        // Daftar, pencarian, tambah/edit (modal) & hapus ditangani komponen Livewire App\Livewire\Admin\UserList.
        return view('admin.users.index');
    }
}
