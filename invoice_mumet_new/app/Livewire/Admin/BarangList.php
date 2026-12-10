<?php

namespace App\Livewire\Admin;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Models\BarangHargaHistory;
use App\Models\Kategori;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Master barang (menu Data Master > Item List). Tambah & edit lewat modal.
 */
class BarangList extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(as: 'kategori', except: '')]
    public string $filterKategori = '';

    #[Url(as: 'per_page', except: '20')]
    public string $perPage = '20';

    public bool $formTerbuka = false;
    public ?int $editId = null;
    public string $kode_barang = '';
    public string $nama_barang = '';
    public ?string $kategori_id = '';
    public ?string $satuan = '';
    public ?string $harga = '';
    public ?string $keterangan = '';
    public bool $is_active = true;

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'filterKategori', 'perPage'], true)) {
            $this->resetPage();
        }
    }

    public function tambah(): void
    {
        $this->reset('editId', 'kode_barang', 'nama_barang', 'kategori_id', 'satuan', 'harga', 'keterangan', 'is_active');
        $this->resetValidation();
        $this->formTerbuka = true;
    }

    public function edit(int $id): void
    {
        $b = Barang::findOrFail($id);
        $this->resetValidation();
        $this->editId = $b->id;
        $this->kode_barang = $b->kode_barang;
        $this->nama_barang = $b->nama_barang;
        $this->kategori_id = $b->kategori_id ? (string) $b->kategori_id : '';
        $this->satuan = $b->satuan;
        $this->harga = $b->harga !== null ? rtrim(rtrim((string) $b->harga, '0'), '.') : '';
        $this->keterangan = $b->keterangan;
        $this->is_active = $b->is_active;
        $this->formTerbuka = true;
    }

    public function tutup(): void
    {
        $this->formTerbuka = false;
        $this->resetValidation();
    }

    /** Barang yang riwayat harganya sedang dibuka (modal Price History). */
    public ?int $riwayatId = null;

    public function riwayat(int $id): void
    {
        $this->riwayatId = Barang::findOrFail($id)->id;
    }

    public function tutupRiwayat(): void
    {
        $this->riwayatId = null;
    }

    public function simpan(): void
    {
        $this->kode_barang = strtoupper(trim($this->kode_barang));
        $this->nama_barang = trim($this->nama_barang);

        $data = $this->validate([
            'kode_barang' => ['required', 'string', 'max:50', Rule::unique('barang', 'kode_barang')->ignore($this->editId)],
            'nama_barang' => 'required|string|max:255',
            'kategori_id' => 'nullable|exists:kategori,id',
            'satuan'      => 'nullable|string|max:50',
            'harga'       => 'nullable|numeric|min:0|max:999999999999',
            'keterangan'  => 'nullable|string|max:500',
            'is_active'   => 'boolean',
        ], [
            'kode_barang.unique' => 'This item code is already used by another item.',
        ], [
            'kode_barang' => 'item code', 'nama_barang' => 'item name', 'kategori_id' => 'category',
            'satuan' => 'unit', 'harga' => 'price', 'keterangan' => 'note',
        ]);

        $data['kategori_id'] = $data['kategori_id'] ?: null;
        $data['harga'] = $data['harga'] === '' || $data['harga'] === null ? null : $data['harga'];

        if ($this->editId) {
            Barang::findOrFail($this->editId)->update($data);
        } else {
            Barang::create($data);
        }

        $this->formTerbuka = false;
        $this->notif('success', 'Item saved.');
    }

    public function hapus(int $id): void
    {
        Barang::findOrFail($id)->delete();
        $this->notif('success', 'Item deleted.');
    }

    private function notif(string $type, string $message): void
    {
        $this->dispatch('barang-notif', type: $type, message: $message);
    }

    private function perPageValue(): int
    {
        if ($this->perPage === 'all') {
            return PHP_INT_MAX;
        }

        $perPage = (int) $this->perPage;

        return in_array($perPage, Controller::PER_PAGE_OPTIONS, true) ? $perPage : 20;
    }

    public function render()
    {
        $search = trim($this->search);

        return view('livewire.admin.barang-list', [
            'barang' => Barang::with('kategori', 'hargaTerakhir')
                ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                    ->where('kode_barang', 'like', "%{$search}%")
                    ->orWhere('nama_barang', 'like', "%{$search}%")
                    ->orWhere('keterangan', 'like', "%{$search}%")))
                ->when($this->filterKategori !== '', fn ($q) => $this->filterKategori === 'none'
                    ? $q->whereNull('kategori_id')
                    : $q->where('kategori_id', (int) $this->filterKategori))
                ->orderBy('nama_barang')
                ->paginate($this->perPageValue()),
            'daftarKategori' => Kategori::orderBy('nama')->get(['id', 'nama', 'kode_po']),
            'barangRiwayat'  => $this->riwayatId ? Barang::find($this->riwayatId) : null,
            'riwayatHarga'   => $this->riwayatId
                ? BarangHargaHistory::with('user:id,name')->where('barang_id', $this->riwayatId)->latest('id')->get()
                : collect(),
        ]);
    }
}
