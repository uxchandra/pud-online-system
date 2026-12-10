<?php

namespace App\Http\Controllers;

class ProfileController extends Controller
{
    // Ubah nama & password ditangani komponen Livewire ProfilForm
    public function edit()
    {
        return view('profile.edit');
    }
}
