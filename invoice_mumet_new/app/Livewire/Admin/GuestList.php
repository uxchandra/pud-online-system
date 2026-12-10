<?php

namespace App\Livewire\Admin;

use App\Http\Controllers\Controller;
use App\Models\GuestRegistration;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class GuestList extends Component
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
        GuestRegistration::where('type', 'general')->findOrFail($id)->delete();

        $this->dispatch('toast', type: 'success', message: 'Guest registration berhasil dihapus');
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

        // Hanya tamu tipe 'general' (input manual); tamu dari tiket dikelola lewat menu Tickets.
        $guests = GuestRegistration::with('karyawan')
            ->where('type', 'general')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('company', 'like', "%{$search}%")
                        ->orWhere('purpose', 'like', "%{$search}%")
                        ->orWhere('genba', 'like', "%{$search}%")
                        ->orWhereHas('karyawan', fn ($q) => $q->where('nama', 'like', "%{$search}%"));
                });
            })
            ->latest()
            ->paginate($this->perPageValue());

        return view('livewire.admin.guest-list', compact('guests'));
    }
}
