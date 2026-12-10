<?php

namespace App\Livewire;

use App\Models\Jenis;
use App\Models\PoSequence;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class JenisBarangTable extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public $search = '';
    public $perPage = 10;

    // Form modal (tambah / edit)
    public $jenisId = null;
    public $jenis_barang = '';
    public $kode_po = '';
    public $po_seq_terakhir = 0;

    protected function rules()
    {
        return [
            'jenis_barang'    => 'required|string|max:255',
            'kode_po'         => ['nullable', 'string', 'max:5', Rule::unique('jenis', 'kode_po')->ignore($this->jenisId)],
            'po_seq_terakhir' => 'nullable|integer|min:0',
        ];
    }

    protected function messages()
    {
        return [
            'jenis_barang.required'   => 'Form Jenis Barang Wajib Di Isi !',
            'kode_po.unique'          => 'Kode PO sudah dipakai jenis lain !',
            'kode_po.max'             => 'Kode PO maksimal 5 karakter !',
            'po_seq_terakhir.integer' => 'No. urut PO harus berupa angka',
            'po_seq_terakhir.min'     => 'No. urut PO tidak boleh minus',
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
        $this->dispatch('jenis-modal', action: 'show');
    }

    public function edit($id)
    {
        $this->resetForm();

        $jenis = Jenis::with('poSequenceTahunIni')->findOrFail($id);
        $this->jenisId         = $jenis->id;
        $this->jenis_barang    = $jenis->jenis_barang;
        $this->kode_po         = $jenis->kode_po ?? '';
        $this->po_seq_terakhir = $jenis->poSequenceTahunIni->seq_terakhir ?? 0;

        $this->dispatch('jenis-modal', action: 'show');
    }

    public function save()
    {
        $this->kode_po = strtoupper(trim($this->kode_po));
        $this->validate();

        DB::transaction(function () {
            $jenis = Jenis::updateOrCreate(
                ['id' => $this->jenisId],
                [
                    'jenis_barang' => $this->jenis_barang,
                    'kode_po'      => $this->kode_po !== '' ? $this->kode_po : null,
                ]
            );

            // No. urut hanya bisa diatur saat edit, jenis baru mulai dari 0
            if ($this->jenisId && $this->po_seq_terakhir !== '' && $this->po_seq_terakhir !== null) {
                PoSequence::updateOrCreate(
                    ['jenis_id' => $jenis->id, 'tahun' => now()->year],
                    ['seq_terakhir' => (int) $this->po_seq_terakhir]
                );
            }
        });

        $message = $this->jenisId ? 'Data Berhasil Terupdate' : 'Data Berhasil Disimpan !';

        $this->resetForm();
        $this->dispatch('jenis-modal', action: 'hide');
        $this->dispatch('jenis-notify', message: $message);
    }

    public function delete($id)
    {
        Jenis::findOrFail($id)->delete();

        $this->dispatch('jenis-notify', message: 'Data Berhasil Dihapus!');
    }

    private function resetForm()
    {
        $this->reset(['jenisId', 'jenis_barang', 'kode_po', 'po_seq_terakhir']);
        $this->resetValidation();
    }

    public function render()
    {
        $jenisBarangs = Jenis::with('poSequenceTahunIni')
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('jenis_barang', 'like', '%' . $this->search . '%')
                      ->orWhere('kode_po', 'like', '%' . $this->search . '%');
                });
            })
            ->orderBy('id')
            ->paginate($this->perPage);

        return view('livewire.jenis-barang-table', [
            'jenisBarangs' => $jenisBarangs,
            'tahun'        => now()->year,
        ]);
    }
}
