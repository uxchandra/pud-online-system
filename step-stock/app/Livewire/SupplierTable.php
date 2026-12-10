<?php

namespace App\Livewire;

use App\Imports\SupplierImport;
use App\Models\Supplier;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Validators\ValidationException as ExcelValidationException;

class SupplierTable extends Component
{
    use WithPagination, WithFileUploads;

    protected $paginationTheme = 'bootstrap';

    public $search = '';
    public $perPage = 10;

    // Form modal (tambah / edit)
    public $supplierId = null;
    public $kode_supplier = '';
    public $badan_usaha = '';
    public $nama = '';
    public $tahun_bergabung = '';
    public $status = '';
    public $alamat = '';
    public $email = '';
    public $telp = '';
    public $fax = '';
    public $nama_kontak = '';
    public $no_kontak = '';
    public $klasifikasi = '';

    // Modal detail
    public $detail = null;

    // Modal import
    public $file;

    private const FORM_FIELDS = [
        'kode_supplier', 'badan_usaha', 'nama', 'tahun_bergabung', 'status', 'alamat',
        'email', 'telp', 'fax', 'nama_kontak', 'no_kontak', 'klasifikasi',
    ];

    protected function rules()
    {
        return [
            'kode_supplier'   => ['required', Rule::unique('suppliers', 'kode_supplier')->ignore($this->supplierId)],
            'badan_usaha'     => 'required',
            'nama'            => 'required',
            'tahun_bergabung' => 'nullable|string',
            'status'          => 'nullable',
            'alamat'          => 'nullable',
            // Sama seperti sebelumnya: format email hanya dicek saat tambah
            'email'           => $this->supplierId ? 'nullable' : 'nullable|email',
            'telp'            => 'nullable',
            'fax'             => 'nullable|string|max:20',
            'nama_kontak'     => 'nullable|string|max:100',
            'no_kontak'       => 'nullable|string|max:20',
            'klasifikasi'     => 'nullable',
        ];
    }

    protected function messages()
    {
        return [
            'kode_supplier.required' => 'Kode Supplier wajib diisi!',
            'kode_supplier.unique'   => 'Kode Supplier sudah terdaftar!',
            'badan_usaha.required'   => 'Badan Usaha wajib diisi!',
            'nama.required'          => 'Nama Supplier wajib diisi!',
            'tahun_bergabung.string' => 'Tahun bergabung harus berupa teks!',
            'email.email'            => 'Format email tidak valid!',
            'fax.max'                => 'Nomor Fax tidak boleh lebih dari 20 karakter!',
            'nama_kontak.max'        => 'Nama Kontak tidak boleh lebih dari 100 karakter!',
            'no_kontak.max'          => 'Nomor Kontak tidak boleh lebih dari 20 karakter!',
            'file.required'          => 'File Excel wajib dipilih!',
            'file.mimes'             => 'Format file harus .xlsx, .xls, atau .csv',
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
        $this->dispatch('supplier-modal', modal: 'form', action: 'show');
    }

    public function edit($id)
    {
        $this->resetForm();

        $supplier = Supplier::findOrFail($id);
        $this->supplierId = $supplier->id;
        foreach (self::FORM_FIELDS as $field) {
            $this->$field = $supplier->$field ?? '';
        }

        $this->dispatch('supplier-modal', modal: 'form', action: 'show');
    }

    public function save()
    {
        $this->validate();

        $data = [];
        foreach (self::FORM_FIELDS as $field) {
            $data[$field] = $this->$field !== '' ? $this->$field : null;
        }

        Supplier::updateOrCreate(['id' => $this->supplierId], $data);

        $message = $this->supplierId ? 'Data Supplier Berhasil Terupdate!' : 'Data Supplier Berhasil Disimpan!';

        $this->resetForm();
        $this->dispatch('supplier-modal', modal: 'form', action: 'hide');
        $this->dispatch('supplier-notify', icon: 'success', message: $message);
    }

    public function showDetail($id)
    {
        $this->detail = Supplier::findOrFail($id)->only(self::FORM_FIELDS);
        $this->dispatch('supplier-modal', modal: 'detail', action: 'show');
    }

    public function delete($id)
    {
        Supplier::findOrFail($id)->delete();

        $this->dispatch('supplier-notify', icon: 'success', message: 'Data Berhasil Dihapus!');
    }

    public function import()
    {
        $this->validate(['file' => 'required|file|mimes:xlsx,xls,csv']);

        try {
            Excel::import(new SupplierImport(), $this->file);
        } catch (ExcelValidationException $e) {
            $errors = collect($e->failures())
                ->map(fn ($failure) => 'Baris ' . $failure->row() . ': ' . implode(', ', $failure->errors()))
                ->implode("\n");

            $this->dispatch('supplier-notify', icon: 'error', message: $errors);
            return;
        } catch (\Throwable $e) {
            $this->dispatch('supplier-notify', icon: 'error', message: 'Error: ' . $e->getMessage());
            return;
        }

        $this->reset('file');
        $this->resetPage();
        $this->dispatch('supplier-modal', modal: 'import', action: 'hide');
        $this->dispatch('supplier-notify', icon: 'success', message: 'Data berhasil diimport! Total supplier: ' . Supplier::count());
    }

    private function resetForm()
    {
        $this->reset(array_merge(['supplierId'], self::FORM_FIELDS));
        $this->resetValidation();
    }

    public function render()
    {
        $suppliers = Supplier::query()
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    foreach (['kode_supplier', 'badan_usaha', 'nama', 'klasifikasi', 'email', 'nama_kontak', 'status'] as $column) {
                        $q->orWhere($column, 'like', '%' . $this->search . '%');
                    }
                });
            })
            ->orderBy('id')
            ->paginate($this->perPage);

        return view('livewire.supplier-table', [
            'suppliers' => $suppliers,
        ]);
    }
}
