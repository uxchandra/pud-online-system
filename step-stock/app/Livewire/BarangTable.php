<?php

namespace App\Livewire;

use App\Imports\BarangImport;
use App\Models\Barang;
use App\Models\Jenis;
use App\Models\Supplier;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Validators\ValidationException as ExcelValidationException;
use Spatie\Activitylog\Models\Activity;

class BarangTable extends Component
{
    use WithPagination, WithFileUploads;

    protected $paginationTheme = 'bootstrap';

    // Tabel
    public $search = '';
    public $perPage = 10;
    public $statusFilter = '';
    public $jenisFilter = '';
    public $selected = []; // id barang yang dicentang (untuk Print Selected)

    // Form tambah / edit
    public $barangId = null;
    public $kode = '';
    public $nama_barang = '';
    public $nama_barang_apb = '';
    public $jenis_id = '';
    public $subkategori = '';
    public $size = '';
    public $supplier_id = '';
    public $address = '';
    public $uom = '';
    public $stok_minimum = '';
    public $stok_maximum = '';
    public $stok = '0';
    public $price = '';
    public $status = 'aktif';
    public $gambar;            // upload baru
    public $gambarLama = null; // path gambar yang tersimpan

    // Import
    public $file;

    private const TEXT_FIELDS = ['kode', 'nama_barang', 'nama_barang_apb', 'subkategori', 'size', 'address', 'uom'];

    protected $messages = [
        'kode.required'         => 'Form Kode Barang Wajib Di Isi !',
        'kode.unique'           => 'Kode Barang Sudah Terdaftar !',
        'kode.max'              => 'Kode Barang Maksimal 15 Karakter !',
        'gambar.image'          => 'Format File Tidak Sesuai !',
        'gambar.max'            => 'Ukuran File Maksimal 10MB !',
        'nama_barang.required'  => 'Form Nama Barang Wajib Di Isi !',
        'nama_barang_apb.max'   => 'Nama Barang APB Maksimal 255 Karakter !',
        'subkategori.max'       => 'Subkategori Maksimal 255 Karakter !',
        'size.max'              => 'Size Maksimal :max Karakter !',
        'stok_minimum.numeric'  => 'Stok Minimum Harus Berupa Angka !',
        'stok_minimum.min'      => 'Stok Minimum Tidak Boleh Negatif !',
        'stok_maximum.numeric'  => 'Stok Maksimum Harus Berupa Angka !',
        'stok_maximum.min'      => 'Stok Maksimum Tidak Boleh Negatif !',
        'stok.numeric'          => 'Stok Harus Berupa Angka !',
        'stok.min'              => 'Stok Tidak Boleh Negatif !',
        'supplier_id.exists'    => 'Supplier Tidak Valid !',
        'price.numeric'         => 'Harga Harus Berupa Angka !',
        'price.min'             => 'Harga Tidak Boleh Negatif !',
        'uom.max'               => 'UOM Maksimal 50 Karakter !',
        'address.max'           => 'Alamat Maksimal 255 Karakter !',
        'file.required'         => 'File Excel wajib dipilih!',
        'file.mimes'            => 'Format file harus .xlsx, .xls, atau .csv',
    ];

    public function updating($property)
    {
        if (in_array($property, ['search', 'perPage', 'statusFilter', 'jenisFilter'])) {
            $this->resetPage();
        }
    }

    private function isSuperadmin(): bool
    {
        return auth()->user()->role->role === 'superadmin';
    }

    /** "1.500.000,50" (format input Indonesia) -> "1500000.50"; kosong -> null */
    private function angka($value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        return str_replace(['.', ','], ['', '.'], $value);
    }

    /**
     * 1500000 -> "1.500.000", 1166.667 -> "1.166,667".
     * Jumlah desimal mengikuti data asli supaya tidak terpotong saat disimpan ulang.
     */
    private function formatHarga($price): string
    {
        if ($price === null || $price === '' || ! is_numeric($price)) {
            return (string) $price;
        }

        $desimal = str_contains((string) $price, '.') ? strlen(rtrim(substr(strrchr((string) $price, '.'), 1), '0')) : 0;

        return number_format((float) $price, $desimal, ',', '.');
    }

    // ---------- Tambah / Edit ----------

    public function create()
    {
        $this->resetForm();
        $this->dispatch('barang-modal', modal: 'form', action: 'show');
    }

    public function edit($id)
    {
        $this->resetForm();

        $barang = Barang::findOrFail($id);
        $this->barangId = $barang->id;
        foreach (self::TEXT_FIELDS as $field) {
            $this->$field = $barang->$field ?? '';
        }
        $this->jenis_id     = $barang->jenis_id ?? '';
        $this->supplier_id  = $barang->supplier_id ?? '';
        $this->stok_minimum = $barang->stok_minimum ?? '';
        $this->stok_maximum = $barang->stok_maximum ?? '';
        $this->stok         = $barang->stok ?? '0';
        $this->status       = $barang->status ?: 'aktif';
        $this->price        = $this->formatHarga($barang->price);
        $this->gambarLama   = $barang->gambar;

        $this->dispatch('barang-modal', modal: 'form', action: 'show');
    }

    public function save()
    {
        $data = [
            'kode'            => $this->kode,
            'nama_barang'     => $this->nama_barang,
            'nama_barang_apb' => $this->nama_barang_apb,
            'subkategori'     => $this->subkategori,
            'jenis_id'        => $this->jenis_id ?: null,
            'size'            => $this->size,
            'stok_minimum'    => $this->angka($this->stok_minimum),
            'stok_maximum'    => $this->angka($this->stok_maximum),
            'stok'            => $this->angka($this->stok),
            'supplier_id'     => $this->supplier_id ?: null,
            'price'           => $this->angka($this->price),
            'uom'             => $this->uom,
            'address'         => $this->address,
            'status'          => $this->status ?: 'aktif',
            'gambar'          => $this->gambar,
        ];

        // Aturan sama seperti controller lama (size: tambah maks 10, edit maks 255)
        $rules = [
            'kode'            => ['required', 'string', 'max:15', Rule::unique('barangs', 'kode')->ignore($this->barangId)],
            'gambar'          => 'nullable|image|max:10240',
            'nama_barang'     => 'required',
            'nama_barang_apb' => 'nullable|string|max:255',
            'subkategori'     => 'nullable|string|max:255',
            'jenis_id'        => 'nullable|integer',
            'size'            => 'nullable|string|max:' . ($this->barangId ? 255 : 10),
            'stok_minimum'    => 'nullable|numeric|min:0',
            'stok_maximum'    => 'nullable|numeric|min:0',
            'stok'            => 'nullable|numeric|min:0',
            'supplier_id'     => 'nullable|exists:suppliers,id',
            'price'           => 'nullable|numeric|min:0',
            'uom'             => 'nullable|string|max:50',
            'address'         => 'nullable|string|max:255',
            'status'          => 'nullable|in:aktif,nonaktif',
        ];

        $this->resetValidation();
        Validator::make($data, $rules, $this->messages)->validate();

        $simpan = collect($data)->except('gambar')->all();
        foreach (self::TEXT_FIELDS as $field) {
            $simpan[$field] = $simpan[$field] !== '' ? $simpan[$field] : null;
        }

        if ($this->gambar) {
            $fileName = 'barang-' . Str::random(10) . '.' . $this->gambar->getClientOriginalExtension();
            $simpan['gambar'] = $this->gambar->storeAs('images/barang', $fileName, 'public');
        }

        if ($this->barangId) {
            $barang = Barang::findOrFail($this->barangId);

            // Hanya superadmin yang boleh mengubah stok secara langsung
            if (! $this->isSuperadmin() || $simpan['stok'] === null) {
                unset($simpan['stok']);
            }

            if (isset($simpan['gambar']) && $barang->gambar) {
                Storage::disk('public')->delete($barang->gambar);
            }

            $barang->update($simpan);
            $message = 'Data Berhasil Terupdate';
        } else {
            $simpan['stok'] = $simpan['stok'] ?? 0;
            Barang::create($simpan);
            $message = 'Data Berhasil Disimpan !';
        }

        $this->resetForm();
        $this->dispatch('barang-modal', modal: 'form', action: 'hide');
        $this->dispatch('barang-notify', icon: 'success', title: $message);
    }

    public function delete($id)
    {
        $barang = Barang::findOrFail($id);

        if ($barang->gambar) {
            Storage::disk('public')->delete($barang->gambar);
        }

        $barang->delete();
        $this->selected = array_values(array_diff($this->selected, [(string) $id]));

        $this->dispatch('barang-notify', icon: 'success', title: 'Data Barang Berhasil Dihapus!');
    }

    // ---------- Import ----------

    public function import()
    {
        $this->resetValidation();
        $this->validate(['file' => 'required|file|mimes:xlsx,xls,csv']);

        $namaFile = $this->file->getClientOriginalName();

        try {
            Excel::import(new BarangImport(), $this->file);
        } catch (ExcelValidationException $e) {
            $errors = collect($e->failures())
                ->map(fn ($failure) => 'Row ' . $failure->row() . ': ' . implode(', ', $failure->errors()))
                ->implode("\n");

            $this->dispatch('barang-notify', icon: 'error', title: 'Error!', text: $errors);
            return;
        } catch (\Throwable $e) {
            $this->dispatch('barang-notify', icon: 'error', title: 'Error!', text: 'Error: ' . $e->getMessage());
            return;
        }

        // Log aktivitas import (sama seperti sebelumnya)
        $activity = activity()
            ->causedBy(auth()->user())
            ->withProperties(['filename' => $namaFile, 'action_type' => 'import'])
            ->log('Mengimpor data barang dari file: ' . $namaFile);

        if ($activityModel = Activity::find($activity->id)) {
            $activityModel->event_type = 'data-barang';
            $activityModel->save();
        }

        $this->reset('file');
        $this->resetPage();
        $this->dispatch('barang-modal', modal: 'import', action: 'hide');
        $this->dispatch('barang-notify', icon: 'success', title: 'Sukses!', text: 'Data Berhasil Diimport!');
    }

    // ---------- Helpers ----------

    private function resetForm()
    {
        $this->reset([
            'barangId', 'kode', 'nama_barang', 'nama_barang_apb', 'jenis_id', 'subkategori', 'size', 'supplier_id',
            'address', 'uom', 'stok_minimum', 'stok_maximum', 'stok', 'price', 'status', 'gambar', 'gambarLama',
        ]);
        $this->resetValidation();
    }

    public function render()
    {
        $query = Barang::with(['jenis:id,jenis_barang', 'supplier:id,nama'])
            ->select('id', 'kode', 'gambar', 'nama_barang', 'size', 'stok_minimum', 'stok_maximum', 'stok', 'supplier_id', 'jenis_id', 'address', 'price', 'uom', 'status')
            ->when($this->search, function ($query) {
                $search = $this->search;
                $query->where(function ($q) use ($search) {
                    $q->where('address', 'like', "%{$search}%")
                        ->orWhere('nama_barang', 'like', "%{$search}%")
                        ->orWhere('uom', 'like', "%{$search}%")
                        ->orWhere('kode', 'like', "%{$search}%")
                        ->orWhereHas('supplier', fn ($s) => $s->where('nama', 'like', "%{$search}%"));
                });
            })
            ->when($this->statusFilter, fn ($q) => $q->where('status', $this->statusFilter))
            ->when($this->jenisFilter, fn ($q) => $q->where('jenis_id', $this->jenisFilter))
            // Satuan non-Pcs dulu, lalu harga tertinggi (sama seperti sebelumnya)
            ->orderByRaw("CASE WHEN uom IS NULL OR LOWER(uom) = 'pcs' THEN 1 ELSE 0 END")
            ->orderByRaw('CAST(price AS UNSIGNED) DESC');

        // -1 = Show All
        $barangs = $query->paginate((int) $this->perPage === -1 ? max($query->count(), 1) : (int) $this->perPage);

        // QR code hanya untuk baris di halaman ini. Membuat SVG-nya mahal (~15 ms per kode) dan
        // render() jalan ulang tiap ketik/paging, jadi hasilnya disimpan di file cache per kode.
        $writer = null;
        $qrCodes = $barangs->getCollection()->mapWithKeys(fn ($b) => [
            $b->id => Cache::store('file')->rememberForever('barang-qr:' . md5((string) $b->kode), function () use (&$writer, $b) {
                $writer ??= new Writer(new ImageRenderer(new RendererStyle(70), new SvgImageBackEnd()));

                return $writer->writeString((string) $b->kode);
            }),
        ]);

        return view('livewire.barang-table', [
            'barangs'       => $barangs,
            'qrCodes'       => $qrCodes,
            'jenisBarangs'  => Jenis::orderBy('jenis_barang')->get(['id', 'jenis_barang']),
            'suppliers'     => Supplier::orderBy('nama')->get(['id', 'nama']),
            'isSuperadmin'  => $this->isSuperadmin(),
        ]);
    }
}
