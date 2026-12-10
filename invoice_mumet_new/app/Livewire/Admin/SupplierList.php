<?php

namespace App\Livewire\Admin;

use App\Exports\SuppliersExport;
use App\Http\Controllers\Controller;
use App\Imports\SuppliersImport;
use App\Models\Company;
use App\Models\SupplierCategory;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

class SupplierList extends Component
{
    use WithFileUploads, WithPagination;

    private const FORM_DEFAULTS = [
        'name' => '',
        'supplier_category_id' => '',
        'email' => '',
        'phone' => '',
        'npwp' => '',
        'address' => '',
        'description' => '',
        'is_active' => true,
    ];

    #[Url(except: '')]
    public string $search = '';

    #[Url(as: 'category_id', except: '')]
    public string $categoryId = '';

    #[Url(as: 'per_page', except: '20')]
    public string $perPage = '20';

    // Aksi massal: id supplier yang dicentang (hanya di halaman tabel yang sedang tampil)
    public array $selected = [];
    public string $bulkCategoryId = '';

    // Modal tambah / edit supplier
    public bool $showForm = false;
    public ?int $editingId = null;
    public array $form = self::FORM_DEFAULTS;

    // Modal kelola kategori
    public bool $showCategories = false;
    public string $newCategory = '';
    public ?int $editingCategoryId = null;
    public string $editingCategoryName = '';

    // Modal import Excel (format file = hasil Export Excel)
    public bool $showImport = false;
    public $importFile = null;
    public array $importErrors = [];

    // Filter / halaman berubah -> pilihan centang direset (sama seperti sebelumnya)
    public function updatedSearch(): void
    {
        $this->resetPage();
        $this->selected = [];
    }

    public function updatedCategoryId(): void
    {
        $this->resetPage();
        $this->selected = [];
    }

    public function updatedPerPage(): void
    {
        $this->resetPage();
        $this->selected = [];
    }

    public function updatedPage(): void
    {
        $this->selected = [];
    }

    /* ---------- Tambah / edit supplier ---------- */

    #[On('supplier-create')]
    public function create(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->form = self::FORM_DEFAULTS;
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $company = Company::findOrFail($id);

        $this->resetValidation();
        $this->editingId = $company->id;
        $this->form = array_merge(
            self::FORM_DEFAULTS,
            array_map(fn ($v) => $v ?? '', $company->only(array_keys(self::FORM_DEFAULTS)))
        );
        $this->form['is_active'] = (bool) $company->is_active;
        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->resetValidation();
    }

    public function save(): void
    {
        $validated = $this->validate([
            'form.name' => 'required|string|max:255',
            'form.supplier_category_id' => 'nullable|exists:supplier_categories,id',
            'form.email' => 'nullable|email|max:255',
            'form.description' => 'nullable|string',
            'form.address' => 'nullable|string',
            'form.phone' => 'nullable|string|max:50',
            'form.npwp' => 'nullable|string|max:50',
            'form.is_active' => 'boolean',
        ], attributes: [
            'form.name' => 'nama supplier',
            'form.supplier_category_id' => 'kategori',
            'form.email' => 'email',
            'form.phone' => 'telepon',
            'form.npwp' => 'NPWP',
        ])['form'];

        // Field kosong disimpan sebagai NULL, bukan string kosong
        $validated = array_map(fn ($v) => $v === '' ? null : $v, $validated);
        $validated['is_active'] = (bool) $this->form['is_active'];

        if ($this->editingId) {
            Company::findOrFail($this->editingId)->update($validated);
            $this->toast('success', 'Supplier berhasil diupdate');
        } else {
            Company::create($validated);
            $this->toast('success', 'Supplier berhasil ditambahkan');
        }

        $this->showForm = false;
    }

    public function delete(int $id): void
    {
        $company = Company::findOrFail($id);

        if ($company->users()->exists()) {
            $this->toast('error', 'Supplier tidak dapat dihapus karena masih memiliki users');
            return;
        }

        $company->delete();
        $this->selected = array_values(array_diff($this->selected, [(string) $id]));
        $this->toast('success', 'Supplier berhasil dihapus');
    }

    /* ---------- Aksi massal ---------- */

    public function toggleSelectPage(array $pageIds): void
    {
        $pageIds = array_map('strval', $pageIds);

        $this->selected = count(array_diff($pageIds, $this->selected)) === 0
            ? [] // semua sudah tercentang -> kosongkan
            : $pageIds;
    }

    public function clearSelection(): void
    {
        $this->selected = [];
        $this->bulkCategoryId = '';
    }

    public function bulkCategory(): void
    {
        $this->validate(['bulkCategoryId' => 'required|exists:supplier_categories,id'], attributes: ['bulkCategoryId' => 'kategori']);

        $count = $this->selectedQuery()->update(['supplier_category_id' => $this->bulkCategoryId]);

        $this->clearSelection();
        $this->toast('success', "Kategori {$count} supplier berhasil diubah");
    }

    public function bulkStatus(bool $active): void
    {
        $count = $this->selectedQuery()->update(['is_active' => $active]);

        $this->clearSelection();
        $this->toast('success', "Status {$count} supplier berhasil diubah");
    }

    public function bulkDelete(): void
    {
        $total = count($this->selected);
        // Supplier yang masih punya user tidak ikut dihapus (sama seperti hapus satuan).
        $count = $this->selectedQuery()->doesntHave('users')->delete();
        $skipped = $total - $count;

        $this->clearSelection();
        $this->toast('success', "{$count} supplier berhasil dihapus" . ($skipped ? ", {$skipped} dilewati karena masih memiliki users" : ''));
    }

    public function export()
    {
        if (! $this->selected) {
            return;
        }

        return Excel::download(
            new SuppliersExport(array_map('intval', $this->selected)),
            'supplier-' . now()->format('Y-m-d_H-i') . '.xlsx'
        );
    }

    /* ---------- Import Excel ---------- */

    #[On('supplier-import')]
    public function openImport(): void
    {
        $this->resetValidation();
        $this->reset('importFile', 'importErrors');
        $this->showImport = true;
    }

    public function closeImport(): void
    {
        $this->showImport = false;
        $this->reset('importFile', 'importErrors');
        $this->resetValidation();
    }

    /** Template kosong = file export tanpa data (header saja). */
    public function downloadTemplate()
    {
        return Excel::download(new SuppliersExport([]), 'template-import-supplier.xlsx');
    }

    /**
     * Supplier dicocokkan berdasarkan nama (tidak peka huruf besar/kecil): sudah ada -> diupdate,
     * belum ada -> ditambahkan. Kategori yang belum ada di database otomatis dibuat.
     */
    public function import(): void
    {
        $this->validate(
            ['importFile' => 'required|file|mimes:xlsx,xls|max:5120'],
            ['importFile.required' => 'Pilih file Excel terlebih dahulu.', 'importFile.mimes' => 'File harus berformat .xlsx / .xls.', 'importFile.max' => 'Ukuran file maksimal 5 MB.']
        );

        try {
            $sheets = Excel::toArray(new SuppliersImport(), $this->importFile);
        } catch (\Throwable $e) {
            report($e);
            $this->importErrors = ['File tidak dapat dibaca. Pastikan file Excel tidak rusak.'];
            return;
        }

        $result = SuppliersImport::parse($sheets[0] ?? []);
        $created = $updated = $newCategories = 0;

        DB::transaction(function () use ($result, &$created, &$updated, &$newCategories) {
            $categories = SupplierCategory::all()->keyBy(fn ($c) => SuppliersImport::normalize($c->name));
            $companies = Company::all()->keyBy(fn ($c) => SuppliersImport::normalize($c->name));

            foreach ($result['rows'] as $row) {
                $categoryId = null;
                if ($row['category'] !== null) {
                    $key = SuppliersImport::normalize($row['category']);
                    if (! $categories->has($key)) {
                        $categories->put($key, SupplierCategory::create(['name' => $row['category']]));
                        $newCategories++;
                    }
                    $categoryId = $categories->get($key)->id;
                }

                $data = [
                    'name' => $row['name'],
                    'supplier_category_id' => $categoryId,
                    'email' => $row['email'],
                    'phone' => $row['phone'],
                    'npwp' => $row['npwp'],
                    'address' => $row['address'],
                    'description' => $row['description'],
                    'is_active' => $row['is_active'],
                ];

                $key = SuppliersImport::normalize($row['name']);
                if ($company = $companies->get($key)) {
                    $company->update($data);
                    $updated++;
                } else {
                    $companies->put($key, Company::create($data));
                    $created++;
                }
            }
        });

        $this->importFile = null;
        $this->importErrors = $result['errors'];

        if (! $result['rows'] && ! $result['errors']) {
            $this->importErrors = ['Tidak ada data supplier di file.'];
            return;
        }

        if ($result['rows']) {
            $this->toast('success', "Import selesai: {$created} ditambahkan, {$updated} diupdate"
                . ($newCategories ? ", {$newCategories} kategori baru" : '')
                . ($result['errors'] ? ', ' . count($result['errors']) . ' baris dilewati' : ''));
        }

        // Ada baris gagal -> modal tetap terbuka supaya daftar errornya terbaca
        if (! $result['errors']) {
            $this->showImport = false;
        }
    }

    private function selectedQuery()
    {
        return Company::whereIn('id', array_map('intval', $this->selected));
    }

    /* ---------- Kelola kategori ---------- */

    #[On('supplier-categories')]
    public function openCategories(): void
    {
        $this->resetValidation();
        $this->reset('newCategory', 'editingCategoryId', 'editingCategoryName');
        $this->showCategories = true;
    }

    public function addCategory(): void
    {
        $this->validate(
            ['newCategory' => 'required|string|max:100|unique:supplier_categories,name'],
            attributes: ['newCategory' => 'nama kategori']
        );

        SupplierCategory::create(['name' => trim($this->newCategory)]);

        $this->newCategory = '';
        $this->toast('success', 'Kategori berhasil ditambahkan');
    }

    public function editCategory(int $id): void
    {
        $this->resetValidation();
        $this->editingCategoryId = $id;
        $this->editingCategoryName = SupplierCategory::findOrFail($id)->name;
    }

    public function updateCategory(): void
    {
        $category = SupplierCategory::findOrFail($this->editingCategoryId);

        $this->validate(
            ['editingCategoryName' => ['required', 'string', 'max:100', Rule::unique('supplier_categories', 'name')->ignore($category)]],
            attributes: ['editingCategoryName' => 'nama kategori']
        );

        $category->update(['name' => trim($this->editingCategoryName)]);

        $this->reset('editingCategoryId', 'editingCategoryName');
        $this->toast('success', 'Kategori berhasil diupdate');
    }

    public function deleteCategory(int $id): void
    {
        $category = SupplierCategory::findOrFail($id);

        if ($category->companies()->exists()) {
            $this->toast('error', 'Kategori tidak dapat dihapus karena masih dipakai supplier');
            return;
        }

        $category->delete();

        if ($this->categoryId === (string) $id) {
            $this->categoryId = '';
        }
        $this->toast('success', 'Kategori berhasil dihapus');
    }

    /* ---------- Render ---------- */

    private function toast(string $type, string $message): void
    {
        $this->dispatch('toast', type: $type, message: $message);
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

        $companies = Company::with('category')
            ->withCount('users')
            ->when($this->categoryId !== '', fn ($query) => $query->where('supplier_category_id', $this->categoryId))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('npwp', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate($this->perPageValue());

        return view('livewire.admin.supplier-list', [
            'companies' => $companies,
            'categories' => SupplierCategory::withCount('companies')->orderBy('name')->get(),
        ]);
    }
}
