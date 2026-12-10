<?php

namespace App\Livewire;

use App\Models\Role;
use App\Models\User;
use Illuminate\Validation\Rule;
use Livewire\Component;

class RoleTable extends Component
{
    // Nama role ini dipakai langsung di kode (hak akses, menu); tidak boleh diganti nama / dihapus
    public const ROLE_BAWAAN = [
        'superadmin', 'admin gudang', 'kepala gudang', 'admin divisi', 'kepala divisi',
        'admin scanner', 'manager', 'supplier', 'staff',
    ];

    public $search = '';

    public $roleId = null;
    public $role = '';
    public $deskripsi = '';

    // Hanya untuk superadmin (menu juga hanya tampil untuk superadmin)
    public function boot()
    {
        abort_unless(auth()->user()?->role?->role === 'superadmin', 403);
    }

    public function create()
    {
        $this->resetForm();
    }

    public function edit($id)
    {
        $this->resetForm();
        $r = Role::findOrFail($id);
        $this->roleId = $r->id;
        $this->role = $r->role;
        $this->deskripsi = (string) $r->deskripsi;
    }

    public function simpan()
    {
        $lama = $this->roleId ? Role::findOrFail($this->roleId) : null;
        $bawaan = $lama && in_array($lama->role, self::ROLE_BAWAAN, true);

        $this->validate([
            'role'      => ['required', Rule::unique('roles', 'role')->ignore($this->roleId)],
            'deskripsi' => 'required',
        ], [
            'role.required'      => 'Nama role wajib diisi!',
            'role.unique'        => 'Nama role sudah ada!',
            'deskripsi.required' => 'Deskripsi wajib diisi!',
        ]);

        if ($bawaan && $this->role !== $lama->role) {
            $this->addError('role', 'Nama role bawaan tidak bisa diganti karena dipakai sistem.');
            return;
        }

        $data = ['role' => $this->role, 'deskripsi' => $this->deskripsi];
        $lama ? $lama->update($data) : Role::create($data);

        $pesan = $lama ? 'Role berhasil diperbarui.' : 'Role berhasil ditambahkan.';
        $this->resetForm();
        $this->dispatch('role-tersimpan', pesan: $pesan);
    }

    public function hapus($id)
    {
        $r = Role::findOrFail($id);

        if (in_array($r->role, self::ROLE_BAWAAN, true)) {
            $this->dispatch('role-notify', icon: 'error', pesan: 'Role bawaan tidak bisa dihapus.');
            return;
        }
        if (User::where('role_id', $r->id)->exists()) {
            $this->dispatch('role-notify', icon: 'error', pesan: 'Role masih dipakai user, pindahkan user ke role lain dulu.');
            return;
        }

        $r->delete();
        $this->dispatch('role-notify', icon: 'success', pesan: 'Role berhasil dihapus.');
    }

    public function resetForm()
    {
        $this->reset('roleId', 'role', 'deskripsi');
        $this->resetErrorBag();
    }

    public function render()
    {
        $query = Role::query()->orderBy('id');

        $search = trim($this->search);
        if ($search !== '') {
            $query->where(fn ($q) => $q->where('role', 'like', "%{$search}%")->orWhere('deskripsi', 'like', "%{$search}%"));
        }

        return view('livewire.role-table', [
            'roles'       => $query->get(),
            'jumlahUser'  => User::selectRaw('role_id, COUNT(*) as n')->groupBy('role_id')->pluck('n', 'role_id'),
            'roleEdit'    => $this->roleId ? Role::find($this->roleId) : null,
        ]);
    }
}
