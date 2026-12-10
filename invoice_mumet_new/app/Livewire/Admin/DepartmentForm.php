<?php

namespace App\Livewire\Admin;

use App\Models\Department;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * Form tambah / edit department (dipakai halaman create & edit).
 */
class DepartmentForm extends Component
{
    public ?Department $department = null;

    public string $name = '';
    public string $code = '';
    public ?string $description = '';
    // Pejabat department (tanda tangan "Checked by" di dokumen PO warehouse)
    public ?string $nama_pejabat = '';
    public ?string $jabatan = '';
    public bool $is_active = true;

    public function mount(?Department $department = null): void
    {
        if ($department?->exists) {
            $this->department = $department;
            $this->name = (string) $department->name;
            $this->code = (string) $department->code;
            $this->description = $department->description;
            $this->nama_pejabat = $department->nama_pejabat;
            $this->jabatan = $department->jabatan;
            $this->is_active = (bool) $department->is_active;
        }
    }

    public function save(): void
    {
        $validated = $this->validate([
            'name' => 'required|string|max:255',
            'code' => ['required', 'string', 'max:50', Rule::unique('departments', 'code')->ignore($this->department?->id)],
            'description' => 'nullable|string',
            'nama_pejabat' => 'nullable|string|max:255',
            'jabatan' => 'nullable|string|max:100|required_with:nama_pejabat',
            'is_active' => 'boolean',
        ], attributes: ['name' => 'nama department', 'code' => 'kode', 'nama_pejabat' => 'nama pejabat']);

        foreach (['description', 'nama_pejabat', 'jabatan'] as $kolom) {
            $validated[$kolom] = filled($validated[$kolom]) ? trim($validated[$kolom]) : null;
        }

        if ($this->department) {
            $this->department->update($validated);
            session()->flash('success', 'Department berhasil diupdate.');
        } else {
            Department::create($validated);
            session()->flash('success', 'Department berhasil ditambahkan.');
        }

        $this->redirectRoute('admin.departments.index', navigate: true);
    }

    public function render()
    {
        return view('livewire.admin.department-form');
    }
}
