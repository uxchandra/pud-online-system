<?php

namespace App\Livewire\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class DepartmentList extends Component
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
        $department = Department::withCount('karyawans')->findOrFail($id);

        if ($department->karyawans_count > 0) {
            $this->dispatch('toast', type: 'error', message: 'Department tidak dapat dihapus karena masih memiliki karyawan.');
            return;
        }

        $department->delete();
        $this->dispatch('toast', type: 'success', message: 'Department berhasil dihapus.');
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

        $departments = Department::withCount('karyawans')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhere('nama_pejabat', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate($this->perPageValue());

        return view('livewire.admin.department-list', compact('departments'));
    }
}
