<?php

namespace App\Livewire\Admin;

use App\Models\Menu;
use App\Models\Permission;
use App\Models\Role;
use Livewire\Component;

/**
 * Kelola akses role: menu yang tampil & bisa dibuka (dijaga middleware menu:<key>),
 * plus izin aksi di dalam menu (tabel permissions, dicek lewat Gate/@can).
 * Izin aksi hanya berlaku bila menunya dicentang.
 */
class RolePermissions extends Component
{
    public Role $role;

    /** @var array<int, string> id menu yang dicentang */
    public array $selected = [];

    /** @var array<int, string> id izin aksi yang dicentang */
    public array $selectedPermissions = [];

    public function mount(Role $role): void
    {
        $this->role = $role;
        $this->selected = $role->menus()->pluck('menus.id')->map(fn ($id) => (string) $id)->all();
        $this->selectedPermissions = $role->permissions()->pluck('permissions.id')->map(fn ($id) => (string) $id)->all();
    }

    /**
     * Centang semua menu di grup; kalau semuanya sudah tercentang, kosongkan grup itu.
     */
    public function toggleGroup(array $menuIds): void
    {
        $menuIds = array_map('strval', $menuIds);

        $this->selected = array_diff($menuIds, $this->selected)
            ? array_values(array_unique([...$this->selected, ...$menuIds]))
            : array_values(array_diff($this->selected, $menuIds));
    }

    public function save(): void
    {
        $menuIds = Menu::active()->whereIn('id', $this->selected)->pluck('id');
        $this->role->menus()->sync($menuIds);

        // Izin aksi untuk menu yang tidak dicentang ikut dilepas
        $permissionIds = Permission::whereIn('id', $this->selectedPermissions)->whereIn('menu_id', $menuIds)->pluck('id');
        $this->role->permissions()->sync($permissionIds);
        $this->role->flushAccessCache();

        session()->flash('success', "Permission untuk role \"{$this->role->name}\" berhasil diperbarui.");
        $this->redirectRoute('admin.roles.index', navigate: true);
    }

    public function render()
    {
        return view('livewire.admin.role-permissions', [
            'menus'       => Menu::active()->get()->groupBy('group'),
            'permissions' => Permission::orderBy('sort_order')->get()->groupBy('menu_id'),
        ]);
    }
}
