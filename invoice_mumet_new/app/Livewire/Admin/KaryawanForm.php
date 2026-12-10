<?php

namespace App\Livewire\Admin;

use App\Models\Department;
use App\Models\Karyawan;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * Form tambah / edit karyawan (dipakai halaman create & edit).
 */
class KaryawanForm extends Component
{
    public ?Karyawan $karyawan = null;

    public string $nik = '';
    public string $nama = '';
    public $dept = '';
    public ?string $jabatan = '';
    public string $status = 'active';
    public ?string $nopol = '';
    public ?string $sim = '';
    public ?string $stnk = '';

    public function mount(?Karyawan $karyawan = null): void
    {
        if ($karyawan?->exists) {
            $this->karyawan = $karyawan;
            $this->fill([
                'nik' => (string) $karyawan->nik,
                'nama' => (string) $karyawan->nama,
                'dept' => (string) $karyawan->dept,
                'jabatan' => $karyawan->jabatan,
                'status' => $karyawan->status ?: 'active',
                'nopol' => $karyawan->nopol,
                'sim' => $karyawan->sim,
                'stnk' => $karyawan->stnk,
            ]);
        }
    }

    public function save(): void
    {
        $validated = $this->validate([
            'nik' => ['required', 'string', 'max:50', Rule::unique('karyawans', 'nik')->ignore($this->karyawan?->id)],
            'nama' => 'required|string|max:255',
            'dept' => 'required|exists:departments,id',
            'jabatan' => 'nullable|string|max:255',
            'status' => 'required|in:active,inactive',
            'nopol' => 'nullable|string|max:50',
            'sim' => 'nullable|string|max:50',
            'stnk' => 'nullable|string|max:50',
        ], attributes: ['dept' => 'department', 'nopol' => 'no. polisi', 'sim' => 'no. SIM', 'stnk' => 'no. STNK']);

        // Field opsional yang kosong disimpan sebagai NULL
        foreach (['jabatan', 'nopol', 'sim', 'stnk'] as $field) {
            $validated[$field] = filled($validated[$field] ?? null) ? $validated[$field] : null;
        }

        if ($this->karyawan) {
            $this->karyawan->update($validated);
            session()->flash('success', 'Karyawan berhasil diupdate.');
        } else {
            Karyawan::create($validated);
            session()->flash('success', 'Karyawan berhasil ditambahkan.');
        }

        $this->redirectRoute('admin.karyawan.index', navigate: true);
    }

    public function render()
    {
        return view('livewire.admin.karyawan-form', [
            'departmentOptions' => Department::where('is_active', true)
                // Department karyawan yang sudah nonaktif tetap muncul supaya pilihan lama tidak hilang
                ->orWhere('id', $this->karyawan?->dept)
                ->orderBy('name')
                ->get()
                ->map(fn ($d) => ['id' => $d->id, 'label' => $d->name])
                ->all(),
        ]);
    }
}
