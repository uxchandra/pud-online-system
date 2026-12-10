<?php

namespace App\Livewire\Admin;

use App\Models\Role;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * Form tambah / edit role (dipakai halaman create & edit).
 */
class RoleForm extends Component
{
    public ?Role $role = null;

    public string $name = '';
    public ?string $description = '';

    public function mount(?Role $role = null): void
    {
        if ($role?->exists) {
            $this->role = $role;
            $this->name = (string) $role->name;
            $this->description = $role->description;
        }
    }

    public function save(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('roles', 'name')->ignore($this->role?->id)],
            'description' => 'nullable|string|max:500',
        ], attributes: ['name' => 'nama role', 'description' => 'deskripsi']);

        $validated['description'] = filled($validated['description']) ? $validated['description'] : null;

        if ($this->role) {
            $this->role->update($validated);
            session()->flash('success', 'Role berhasil diupdate.');
        } else {
            Role::create($validated);
            session()->flash('success', 'Role berhasil ditambahkan.');
        }

        $this->redirectRoute('admin.roles.index', navigate: true);
    }

    public function render()
    {
        return view('livewire.admin.role-form');
    }
}
