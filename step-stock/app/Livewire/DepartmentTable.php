<?php

namespace App\Livewire;

use App\Models\Department;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class DepartmentTable extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public $search = '';
    public $perPage = 10;

    // Form modal (tambah / edit)
    public $departmentId = null;
    public $kode = '';
    public $nama_departemen = '';
    public $name = '';    // nama pejabat penanda tangan approval PO
    public $jabatan = '';

    protected function rules()
    {
        return [
            'kode'            => ['required', Rule::unique('departments', 'kode')->ignore($this->departmentId)],
            'nama_departemen' => 'required',
            'name'            => 'nullable|string|max:255',
            'jabatan'         => 'nullable|string|max:255',
        ];
    }

    protected function messages()
    {
        return [
            'nama_departemen.required' => 'Form Nama Departemen Wajib Diisi!',
            'kode.required'            => 'Form Kode Departemen Wajib Diisi!',
            'kode.unique'              => 'Kode Departemen Sudah Digunakan!',
            'name.string'              => 'Nama Harus Berupa Teks!',
            'name.max'                 => 'Nama Tidak Boleh Melebihi 255 Karakter!',
            'jabatan.string'           => 'Jabatan Harus Berupa Teks!',
            'jabatan.max'              => 'Jabatan Tidak Boleh Melebihi 255 Karakter!',
        ];
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingPerPage()
    {
        $this->resetPage();
    }

    public function create()
    {
        $this->resetForm();
        $this->dispatch('department-modal', action: 'show');
    }

    public function edit($id)
    {
        $this->resetForm();

        $department = Department::findOrFail($id);
        $this->departmentId    = $department->id;
        $this->kode            = $department->kode;
        $this->nama_departemen = $department->nama_departemen;
        $this->name            = $department->name ?? '';
        $this->jabatan         = $department->jabatan ?? '';

        $this->dispatch('department-modal', action: 'show');
    }

    public function save()
    {
        $this->validate();

        Department::updateOrCreate(
            ['id' => $this->departmentId],
            [
                'kode'            => $this->kode,
                'nama_departemen' => $this->nama_departemen,
                'name'            => $this->name !== '' ? $this->name : null,
                'jabatan'         => $this->jabatan !== '' ? $this->jabatan : null,
            ]
        );

        $message = $this->departmentId ? 'Data Berhasil Terupdate' : 'Data Berhasil Disimpan!';

        $this->resetForm();
        $this->dispatch('department-modal', action: 'hide');
        $this->dispatch('department-notify', message: $message);
    }

    public function delete($id)
    {
        Department::findOrFail($id)->delete();

        $this->dispatch('department-notify', message: 'Data Berhasil Dihapus!');
    }

    private function resetForm()
    {
        $this->reset(['departmentId', 'kode', 'nama_departemen', 'name', 'jabatan']);
        $this->resetValidation();
    }

    public function render()
    {
        $departments = Department::query()
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('kode', 'like', '%' . $this->search . '%')
                      ->orWhere('nama_departemen', 'like', '%' . $this->search . '%')
                      ->orWhere('name', 'like', '%' . $this->search . '%')
                      ->orWhere('jabatan', 'like', '%' . $this->search . '%');
                });
            })
            ->orderBy('id')
            ->paginate($this->perPage);

        return view('livewire.department-table', [
            'departments' => $departments,
        ]);
    }
}
