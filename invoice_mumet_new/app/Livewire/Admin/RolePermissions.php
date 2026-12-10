<?php

namespace App\Livewire\Admin;

use App\Models\Menu;
use App\Models\Role;
use Livewire\Component;

/**
 * Kelola menu apa saja yang tampil di sidebar untuk sebuah role.
 */
class RolePermissions extends Component
{
    public Role $role;

    /** @var array<int, string> id menu yang dicentang */
    public array $selected = [];

    public function mount(Role $role): void
    {
        $this->role = $role;
        $this->selected = $role->menus()->pluck('menus.id')->map(fn ($id) => (string) $id)->all();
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

        session()->flash('success', "Permission untuk role \"{$this->role->name}\" berhasil diperbarui.");
        $this->redirectRoute('admin.roles.index', navigate: true);
    }

    public function render()
    {
        return view('livewire.admin.role-permissions', [
            'menus' => Menu::active()->get()->groupBy('group'),
        ]);
    }
}
