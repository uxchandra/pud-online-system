<?php

namespace App\Livewire\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Department;
use App\Models\Role;
use App\Models\User;
use App\Models\SupplierCategory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class UserList extends Component
{
    use WithPagination;

    private const FORM_DEFAULTS = [
        'name' => '',
        'username' => '',
        'email' => '',
        'password' => '',
        'password_confirmation' => '',
        'role_id' => '',
        'company_id' => '',
        'department_id' => '',
    ];

    // Data supplier baru (bila perusahaan supplier belum terdaftar di Companies)
    private const SUPPLIER_DEFAULTS = [
        'name' => '',
        'supplier_category_id' => '',
        'email' => '',
        'phone' => '',
        'npwp' => '',
    ];

    #[Url(except: '')]
    public string $search = '';

    #[Url(as: 'per_page', except: '10')]
    public string $perPage = '10';

    // Modal tambah / edit user
    public bool $showForm = false;
    public ?int $editingId = null;
    public array $form = self::FORM_DEFAULTS;

    /** true = buat perusahaan supplier baru sekaligus, false = pilih supplier yang sudah ada */
    public bool $supplierBaru = false;
    public array $supplierForm = self::SUPPLIER_DEFAULTS;

    /** internal | supplier: menentukan isian form (department atau perusahaan supplier) */
    public string $jenisAkun = 'internal';

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'perPage'], true)) {
            $this->resetPage();
        }
    }

    public function create(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->resetSupplierBaru();
        $this->form = self::FORM_DEFAULTS;
        $this->jenisAkun = 'internal';
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $user = User::findOrFail($id);

        $this->resetValidation();
        $this->editingId = $user->id;
        $this->form = array_merge(self::FORM_DEFAULTS, [
            'name' => $user->name,
            'username' => $user->username,
            'email' => (string) $user->email,
            'role_id' => (string) $user->role_id,
            'company_id' => (string) $user->company_id,
            'department_id' => (string) $user->department_id,
        ]);
        $this->resetSupplierBaru();
        $this->jenisAkun = $this->roleSupplier() ? 'supplier' : 'internal';
        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->resetValidation();
    }

    /** Ganti jenis akun: supplier otomatis memakai role supplier; internal memilih role lain + department. */
    public function pilihJenisAkun(string $jenis): void
    {
        $this->jenisAkun = $jenis === 'supplier' ? 'supplier' : 'internal';
        $supplierRoleId = (string) Role::where('name', 'supplier')->value('id');

        if ($this->jenisAkun === 'supplier') {
            $this->form['role_id'] = $supplierRoleId;
        } elseif ($this->form['role_id'] === $supplierRoleId) {
            $this->form['role_id'] = '';
        }
        $this->resetValidation(['form.role_id', 'form.company_id', 'form.department_id']);
    }

    // Role supplier wajib terhubung ke perusahaan supplier; user internal memakai department
    private function roleSupplier(): bool
    {
        return filled($this->form['role_id']) && Role::whereKey($this->form['role_id'])->value('name') === 'supplier';
    }

    private function resetSupplierBaru(): void
    {
        $this->supplierBaru = false;
        $this->supplierForm = self::SUPPLIER_DEFAULTS;
    }

    public function pilihModeSupplier(bool $baru): void
    {
        $this->supplierBaru = $baru;
        $this->resetValidation(['form.company_id', 'supplierForm.name', 'supplierForm.supplier_category_id', 'supplierForm.email', 'supplierForm.phone', 'supplierForm.npwp']);
    }

    public function save(): void
    {
        // Akun supplier selalu memakai role supplier
        if ($this->jenisAkun === 'supplier') {
            $this->form['role_id'] = (string) Role::where('name', 'supplier')->value('id');
        }

        $supplier = $this->roleSupplier();
        $buatSupplier = $supplier && $this->supplierBaru;

        // Supplier baru: nama belum boleh terdaftar (cek tanpa beda huruf besar/kecil & spasi)
        $dataSupplier = null;
        if ($buatSupplier) {
            $dataSupplier = $this->validate([
                'supplierForm.name' => ['required', 'string', 'max:255', function ($attribute, $value, $fail) {
                    $nama = mb_strtolower(preg_replace('/\s+/', ' ', trim($value)));
                    if (Company::whereRaw('LOWER(TRIM(name)) = ?', [$nama])->exists()) {
                        $fail('Supplier dengan nama ini sudah terdaftar. Pilih dari "Supplier terdaftar".');
                    }
                }],
                'supplierForm.supplier_category_id' => 'nullable|exists:supplier_categories,id',
                'supplierForm.email' => 'nullable|email|max:255',
                'supplierForm.phone' => 'nullable|string|max:50',
                'supplierForm.npwp' => 'nullable|string|max:50',
            ], [], [
                'supplierForm.name' => 'nama supplier',
                'supplierForm.supplier_category_id' => 'kategori',
                'supplierForm.email' => 'email supplier',
                'supplierForm.phone' => 'telepon',
                'supplierForm.npwp' => 'NPWP',
            ])['supplierForm'];
        }

        $validated = $this->validate([
            'form.name' => 'required|string|max:255',
            'form.username' => ['required', 'string', 'max:255', Rule::unique('users', 'username')->ignore($this->editingId)],
            'form.email' => ['nullable', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->editingId)],
            // Wajib saat tambah; saat edit boleh kosong (password tidak diganti)
            'form.password' => [$this->editingId ? 'nullable' : 'required', 'string', 'min:8', 'same:form.password_confirmation'],
            'form.role_id' => 'required|exists:roles,id',
            'form.company_id' => [$supplier && ! $buatSupplier ? 'required' : 'nullable', 'exists:companies,id'],
            'form.department_id' => 'nullable|exists:departments,id',
        ], [
            'form.password.same' => 'Konfirmasi password tidak sama.',
        ], [
            'form.name' => 'name',
            'form.username' => 'username',
            'form.email' => 'email',
            'form.password' => 'password',
            'form.role_id' => 'role',
            'form.company_id' => 'supplier',
            'form.department_id' => 'department',
        ])['form'];

        $data = [
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => filled($validated['email']) ? $validated['email'] : null,
            'role_id' => $validated['role_id'],
            'company_id' => $supplier ? $validated['company_id'] : null,
            'department_id' => ! $supplier && filled($validated['department_id'] ?? null) ? $validated['department_id'] : null,
        ];

        if (filled($validated['password'] ?? null)) {
            $data['password'] = Hash::make($validated['password']);
        }

        DB::transaction(function () use (&$data, $dataSupplier) {
            if ($dataSupplier) {
                $dataSupplier = array_map(fn ($v) => is_string($v) && trim($v) === '' ? null : (is_string($v) ? trim($v) : $v), $dataSupplier);
                $dataSupplier['name'] = preg_replace('/\s+/', ' ', $dataSupplier['name']);
                $data['company_id'] = Company::create($dataSupplier + ['is_active' => true])->id;
            }

            if ($this->editingId) {
                User::findOrFail($this->editingId)->update($data);
            } else {
                User::create($data);
            }
        });

        $pesan = $this->editingId ? 'User berhasil diupdate.' : 'User berhasil ditambahkan.';
        $this->toast('success', $dataSupplier ? $pesan . ' Supplier baru juga ditambahkan ke Companies.' : $pesan);

        $this->showForm = false;
        $this->form = self::FORM_DEFAULTS;
        $this->resetSupplierBaru();
    }

    public function delete(int $id): void
    {
        if ($id === auth()->id()) {
            $this->toast('error', 'Tidak bisa menghapus akun yang sedang dipakai login.');
            return;
        }

        User::findOrFail($id)->delete();
        $this->toast('success', 'User berhasil dihapus.');
    }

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

        return in_array($perPage, Controller::PER_PAGE_OPTIONS, true) ? $perPage : 10;
    }

    public function render()
    {
        $search = trim($this->search);

        $users = User::with(['company', 'role', 'department'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhereHas('company', fn ($q) => $q->where('name', 'like', "%{$search}%"));
                });
            })
            ->latest()
            ->paginate($this->perPageValue());

        return view('livewire.admin.user-list', [
            'users' => $users,
            'isSupplier' => $this->showForm && $this->jenisAkun === 'supplier',
            // Data dropdown hanya dimuat saat modal terbuka
            'roles' => $this->showForm ? Role::where('name', '!=', 'supplier')->orderBy('name')->get() : collect(),
            'departments' => $this->showForm ? Department::orderBy('name')->get(['id', 'name', 'code']) : collect(),
            'supplierCategories' => $this->showForm ? SupplierCategory::orderBy('name')->get(['id', 'name']) : collect(),
            'companyOptions' => $this->showForm
                ? Company::orderBy('name')->get(['id', 'name'])->map(fn ($c) => ['id' => $c->id, 'label' => $c->name])->all()
                : [],
        ]);
    }
}
