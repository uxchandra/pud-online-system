<?php

namespace App\Livewire;

use Livewire\Attributes\Url;
use Livewire\Component;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermissionManager extends Component
{
    // Role yang sedang diedit (?role= dipakai link lama /permissions/{role}/edit)
    #[Url(as: 'role', except: null)]
    public $roleId = null;

    public $dipilih = [];

    // Pengaturan permission hanya untuk superadmin (menu juga hanya tampil untuk superadmin)
    public function boot()
    {
        abort_unless(auth()->user()?->role?->role === 'superadmin', 403);
    }

    public function mount()
    {
        if ($this->roleId) {
            $this->edit($this->roleId);
        }
    }

    public function edit($roleId)
    {
        $role = Role::findOrFail($roleId);
        $this->roleId = $role->id;
        $this->dipilih = $role->permissions->pluck('name')->all();
    }

    public function simpan()
    {
        $role = Role::findOrFail($this->roleId);
        // Hanya nama permission yang memang ada
        $valid = Permission::whereIn('name', $this->dipilih)->pluck('name')->all();
        $role->syncPermissions($valid);

        $this->roleId = null;
        $this->dipilih = [];
        $this->dispatch('permission-tersimpan', pesan: "Permission role {$role->role} berhasil diperbarui.");
    }

    public function tutup()
    {
        $this->roleId = null;
        $this->dipilih = [];
    }

    // Kelompok permission per menu (sama dengan pengelompokan lama)
    public static function kelompokkan($permissions): array
    {
        $kategori = [
            'Dashboard' => [], 'Data Master' => [], 'Manajemen Barang' => [],
            'Laporan' => [], 'STO' => [], 'Manajemen User' => [], 'Lainnya' => [],
        ];

        foreach ($permissions as $p) {
            $n = $p->name;
            $k = match (true) {
                str_starts_with($n, 'view_dashboard') => 'Dashboard',
                str_starts_with($n, 'view_') => 'Data Master',
                str_starts_with($n, 'manage_') => 'Manajemen User',
                str_starts_with($n, 'laporan_') => 'Laporan',
                str_contains($n, 'master_event') || str_contains($n, 'scan_label') || str_contains($n, 'sto_items') => 'STO',
                str_starts_with($n, 'barang_') || str_starts_with($n, 'orders') => 'Manajemen Barang',
                default => 'Lainnya',
            };
            $kategori[$k][] = $p;
        }

        return array_filter($kategori);
    }

    public function render()
    {
        return view('livewire.permission-manager', [
            'roles'    => Role::withCount('permissions')->orderBy('id')->get(),
            'kategori' => self::kelompokkan(Permission::orderBy('name')->get()),
            'roleEdit' => $this->roleId ? Role::find($this->roleId) : null,
        ]);
    }
}
