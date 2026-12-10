<?php

namespace App\Livewire\Admin;

use App\Models\GuestRegistration;
use App\Models\Karyawan;
use Livewire\Component;

class GuestEdit extends Component
{
    public GuestRegistration $guest;

    public $register = '';
    public string $date = '';
    public string $time = '';
    public string $company = '';
    public $total_person = 1;
    public string $purpose = '';
    public string $genba = 'no';

    public function mount(GuestRegistration $guestRegistration): void
    {
        $this->guest = $guestRegistration;

        $this->register = (string) $guestRegistration->register;
        $this->date = $guestRegistration->date->format('Y-m-d');
        $this->time = (string) $guestRegistration->time;
        $this->company = (string) $guestRegistration->company;
        $this->total_person = $guestRegistration->total_person;
        $this->purpose = (string) $guestRegistration->purpose;
        $this->genba = $guestRegistration->genba === 'yes' ? 'yes' : 'no';
    }

    public function update(): void
    {
        $validated = $this->validate([
            'register' => 'required|exists:karyawans,id',
            'date' => 'required|date',
            'time' => 'required',
            'company' => 'required|string|max:255',
            'total_person' => 'required|integer|min:1',
            'purpose' => 'required|string',
            // Kolom genba di database enum('yes','no')
            'genba' => 'required|in:yes,no',
        ], attributes: [
            'register' => 'karyawan',
            'total_person' => 'total person',
        ]);

        $this->guest->update($validated);

        session()->flash('success', 'Guest registration berhasil diupdate.');
        $this->redirectRoute('admin.guests.index', navigate: true);
    }

    public function render()
    {
        return view('livewire.admin.guest-edit', [
            'karyawanOptions' => Karyawan::where('status', 'active')
                ->orderBy('nama')
                ->get()
                ->map(fn ($k) => ['id' => $k->id, 'label' => "{$k->nama} ({$k->nik})"])
                ->all(),
        ]);
    }
}
