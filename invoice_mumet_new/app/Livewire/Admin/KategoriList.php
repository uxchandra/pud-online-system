<?php

namespace App\Livewire\Admin;

use App\Models\Kategori;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * Master kategori / kode PO (menu Purchase Order > Category). Tambah & edit lewat modal.
 */
class KategoriList extends Component
{
    public string $search = '';

    public bool $formTerbuka = false;
    public ?int $editId = null;
    public string $nama = '';
    public string $kode_po = '';
    public ?string $deskripsi = '';

    public function tambah(): void
    {
        $this->reset('editId', 'nama', 'kode_po', 'deskripsi');
        $this->resetValidation();
        $this->formTerbuka = true;
    }

    public function edit(int $id): void
    {
        $k = Kategori::findOrFail($id);
        $this->resetValidation();
        $this->editId = $k->id;
        $this->nama = $k->nama;
        $this->kode_po = $k->kode_po;
        $this->deskripsi = $k->deskripsi;
        $this->formTerbuka = true;
    }

    public function tutup(): void
    {
        $this->formTerbuka = false;
        $this->resetValidation();
    }

    public function simpan(): void
    {
        $this->kode_po = strtoupper(trim($this->kode_po));

        $data = $this->validate([
            'nama'      => 'required|string|max:100',
            'kode_po'   => ['required', 'string', 'max:20', 'regex:/^[A-Z0-9]+$/', Rule::unique('kategori', 'kode_po')->ignore($this->editId)],
            'deskripsi' => 'nullable|string|max:500',
        ], [
            'kode_po.regex'  => 'PO code may only contain letters and numbers (no spaces or symbols).',
            'kode_po.unique' => 'This PO code is already used by another category.',
        ], ['kode_po' => 'PO code', 'nama' => 'name']);

        if ($this->editId) {
            $k = Kategori::findOrFail($this->editId);
            if ($k->kode_po !== $data['kode_po'] && $k->sudahDipakai()) {
                $this->addError('kode_po', 'This PO code is already used in a PO and cannot be changed.');
                return;
            }
            $k->update($data);
        } else {
            Kategori::create($data);
        }

        $this->formTerbuka = false;
        $this->notif('success', 'Category saved.');
    }

    public function hapus(int $id): void
    {
        $k = Kategori::findOrFail($id);
        if ($k->sudahDipakai()) {
            $this->notif('error', "Category {$k->nama} is already used in a PO and cannot be deleted.");
            return;
        }
        if ($k->barang()->exists()) {
            $this->notif('error', "Category {$k->nama} is still used by items in Item List and cannot be deleted.");
            return;
        }

        $k->delete();
        $this->notif('success', 'Category deleted.');
    }

    private function notif(string $type, string $message): void
    {
        $this->dispatch('kategori-notif', type: $type, message: $message);
    }

    public function render()
    {
        $search = trim($this->search);

        return view('livewire.admin.kategori-list', [
            'kategori' => Kategori::query()
                ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->where('nama', 'like', "%{$search}%")->orWhere('kode_po', 'like', "%{$search}%")))
                ->orderBy('nama')
                ->get(),
            // Jumlah PO & nomor terakhir per kode (tahun ini)
            'jumlahPo' => DB::table('po_warehouse')->select('kode_po', DB::raw('count(*) as total'))->groupBy('kode_po')->pluck('total', 'kode_po'),
            'seqTahunIni' => DB::table('po_sequences')->where('tahun', now()->year)->pluck('seq_terakhir', 'kode_po'),
        ]);
    }
}
