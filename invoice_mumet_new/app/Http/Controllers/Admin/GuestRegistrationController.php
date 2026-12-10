<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GuestRegistration;

class GuestRegistrationController extends Controller
{
    public function index()
    {
        // Daftar, pencarian, pagination & hapus ditangani komponen Livewire App\Livewire\Admin\GuestList.
        return view('admin.guests.index');
    }

    public function edit(GuestRegistration $guestRegistration)
    {
        // Form & simpan ditangani komponen Livewire App\Livewire\Admin\GuestEdit.
        return view('admin.guests.edit', compact('guestRegistration'));
    }
}
