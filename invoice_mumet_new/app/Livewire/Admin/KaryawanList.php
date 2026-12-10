<?php

namespace App\Livewire\Admin;

use App\Http\Controllers\Controller;
use App\Models\Karyawan;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class KaryawanList extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $status = '';

    #[Url(as: 'per_page', except: '10')]
    public string $perPage = '10';

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'status', 'perPage'], true)) {
            $this->resetPage();
        }
    }

    public function delete(int $id): void
    {
        Karyawan::findOrFail($id)->delete();
        $this->dispatch('toast', type: 'success', message: 'Karyawan berhasil dihapus.');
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

        // guest_registrations_count: dipakai di konfirmasi hapus (FK guest_registrations.register ON DELETE CASCADE)
        $karyawans = Karyawan::with('department')->withCount('guestRegistrations')
            ->when($this->status !== '', fn ($query) => $query->where('status', $this->status))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('nik', 'like', "%{$search}%")
                        ->orWhere('nama', 'like', "%{$search}%")
                        ->orWhere('jabatan', 'like', "%{$search}%")
                        ->orWhereHas('department', fn ($q) => $q->where('name', 'like', "%{$search}%"));
                });
            })
            ->latest()
            ->paginate($this->perPageValue());

        return view('livewire.admin.karyawan-list', compact('karyawans'));
    }
}
