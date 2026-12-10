<?php

namespace App\Livewire\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class RoleList extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(as: 'per_page', except: '10')]
    public string $perPage = '10';

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'perPage'], true)) {
            $this->resetPage();
        }
    }

    public function delete(int $id): void
    {
        $role = Role::findOrFail($id);

        if ($role->users()->exists()) {
            $this->dispatch('toast', type: 'error', message: 'Role tidak dapat dihapus karena masih dipakai user. Pindahkan user ke role lain dulu.');
            return;
        }

        $role->delete();
        $this->dispatch('toast', type: 'success', message: 'Role berhasil dihapus.');
    }

    private function perPageValue(): int
    {
        if ($this->perPage === 'all') {
            return PHP_INT_MAX;
        }

        $perPage = (int) $this->perPage;

        return in_array($perPage, Controller::PER_PAGE_OPTIONS, true) ? $perPage : 10;
    }

    public function render()
    {
        $search = trim($this->search);

        $roles = Role::withCount(['users', 'menus'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate($this->perPageValue());

        return view('livewire.admin.role-list', compact('roles'));
    }
}
