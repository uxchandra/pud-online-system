<?php

namespace App\Livewire\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Department;
use App\Models\Role;
use App\Models\User;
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

    #[Url(except: '')]
    public string $search = '';

    #[Url(as: 'per_page', except: '10')]
    public string $perPage = '10';

    // Modal tambah / edit user
    public bool $showForm = false;
    public ?int $editingId = null;
    public array $form = self::FORM_DEFAULTS;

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
        $this->form = self::FORM_DEFAULTS;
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
        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->resetValidation();
    }

    // Role supplier wajib terhubung ke perusahaan supplier; user internal memakai department
    private function roleSupplier(): bool
    {
        return filled($this->form['role_id']) && Role::whereKey($this->form['role_id'])->value('name') === 'supplier';
    }

    public function save(): void
    {
        $supplier = $this->roleSupplier();

        $validated = $this->validate([
            'form.name' => 'required|string|max:255',
            'form.username' => ['required', 'string', 'max:255', Rule::unique('users', 'username')->ignore($this->editingId)],
            'form.email' => ['nullable', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->editingId)],
            // Wajib saat tambah; saat edit boleh kosong (password tidak diganti)
            'form.password' => [$this->editingId ? 'nullable' : 'required', 'string', 'min:8', 'same:form.password_confirmation'],
            'form.role_id' => 'required|exists:roles,id',
            'form.company_id' => [$supplier ? 'required' : 'nullable', 'exists:companies,id'],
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

        if ($this->editingId) {
            User::findOrFail($this->editingId)->update($data);
            $this->toast('success', 'User berhasil diupdate.');
        } else {
            User::create($data);
            $this->toast('success', 'User berhasil ditambahkan.');
        }

        $this->showForm = false;
        $this->form = self::FORM_DEFAULTS;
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
            'isSupplier' => $this->showForm && $this->roleSupplier(),
            // Data dropdown hanya dimuat saat modal terbuka
            'roles' => $this->showForm ? Role::orderBy('name')->get() : collect(),
            'departments' => $this->showForm ? Department::orderBy('name')->get(['id', 'name', 'code']) : collect(),
            'companyOptions' => $this->showForm
                ? Company::orderBy('name')->get(['id', 'name'])->map(fn ($c) => ['id' => $c->id, 'label' => $c->name])->all()
                : [],
        ]);
    }
}
