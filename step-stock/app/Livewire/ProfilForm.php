<?php

namespace App\Livewire;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Component;

/**
 * Profil user yang login: ubah nama & password.
 */
class ProfilForm extends Component
{
    public $name = '';
    public $password_lama = '';
    public $password = '';
    public $password_confirmation = '';

    public function mount()
    {
        $this->name = Auth::user()->name;
    }

    public function simpanNama()
    {
        $this->validate(['name' => 'required|string|max:255'], ['name.required' => 'Nama wajib diisi!']);
        Auth::user()->update(['name' => trim($this->name)]);
        $this->dispatch('profil-notify', icon: 'success', pesan: 'Nama berhasil diperbarui.');
    }

    public function simpanPassword()
    {
        $this->validate([
            'password_lama' => 'required|current_password',
            'password'      => 'required|min:4|confirmed|different:password_lama',
        ], [
            'password_lama.required'         => 'Password lama wajib diisi!',
            'password_lama.current_password' => 'Password lama salah!',
            'password.required'              => 'Password baru wajib diisi!',
            'password.min'                   => 'Password minimal 4 karakter!',
            'password.confirmed'             => 'Konfirmasi password tidak sama!',
            'password.different'             => 'Password baru harus berbeda dari password lama!',
        ]);

        Auth::user()->update(['password' => Hash::make($this->password)]);
        $this->reset('password_lama', 'password', 'password_confirmation');
        $this->dispatch('profil-notify', icon: 'success', pesan: 'Password berhasil diganti.');
    }

    public function render()
    {
        return view('livewire.profil-form', ['user' => Auth::user()->load('role', 'userDepartments.department', 'department')]);
    }
}
