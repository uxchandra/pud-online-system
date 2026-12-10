<?php

namespace App\Livewire;

use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Akun login untuk supplier (user ber-role supplier yang terhubung ke data supplier).
 */
class AkunSupplierTable extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public $search = '';
    public $perPage = 10;

    public $userId = null;
    public $name = '';
    public $username = '';
    public $password = '';
    public $supplier_id = '';

    // Hanya untuk superadmin (menu juga hanya tampil untuk superadmin)
    public function boot()
    {
        abort_unless(auth()->user()?->role?->role === 'superadmin', 403);
    }

    public function updated($property)
    {
        if (in_array($property, ['search', 'perPage'])) {
            $this->resetPage();
        }
    }

    private function roleSupplierId(): int
    {
        return Role::where('role', 'supplier')->value('id');
    }

    // Akun yang boleh diubah/dihapus di halaman ini hanya akun ber-role supplier
    private function akun($id): User
    {
        return User::where('role_id', $this->roleSupplierId())->findOrFail($id);
    }

    public function create()
    {
        $this->resetForm();
        $this->dispatch('akun-supplier-form', supplierId: '');
    }

    public function edit($id)
    {
        $this->resetForm();
        $user = $this->akun($id);
        $this->userId = $user->id;
        $this->name = $user->name;
        $this->username = $user->username;
        $this->supplier_id = (string) $user->supplier_id;
        $this->dispatch('akun-supplier-form', supplierId: $this->supplier_id);
    }

    public function simpan()
    {
        $this->validate([
            'name'        => 'required',
            'username'    => ['required', Rule::unique('users', 'username')->ignore($this->userId)],
            'password'    => $this->userId ? 'nullable|min:4' : 'required|min:4',
            'supplier_id' => 'required|exists:suppliers,id',
        ], [
            'name.required'        => 'Nama wajib diisi!',
            'username.required'    => 'Username wajib diisi!',
            'username.unique'      => 'Username sudah digunakan!',
            'password.required'    => 'Password wajib diisi!',
            'password.min'         => 'Password minimal 4 karakter!',
            'supplier_id.required' => 'Supplier wajib dipilih!',
            'supplier_id.exists'   => 'Supplier tidak valid!',
        ]);

        $data = ['name' => $this->name, 'username' => $this->username, 'supplier_id' => $this->supplier_id];
        if ($this->password !== '') {
            $data['password'] = Hash::make($this->password);
        }

        if ($this->userId) {
            $this->akun($this->userId)->update($data);
        } else {
            User::create($data + ['role_id' => $this->roleSupplierId()]);
        }

        $pesan = $this->userId ? 'Akun supplier berhasil diperbarui.' : 'Akun supplier berhasil ditambahkan.';
        $this->resetForm();
        $this->dispatch('akun-supplier-tersimpan', pesan: $pesan);
    }

    public function hapus($id)
    {
        $this->akun($id)->delete();
        $this->dispatch('akun-supplier-notify', icon: 'success', pesan: 'Akun supplier berhasil dihapus.');
    }

    public function resetForm()
    {
        $this->reset('userId', 'name', 'username', 'password', 'supplier_id');
        $this->resetErrorBag();
    }

    public function render()
    {
        $query = User::with('supplier:id,nama')->where('role_id', $this->roleSupplierId());

        $search = trim($this->search);
        if ($search !== '') {
            $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")
                ->orWhere('username', 'like', "%{$search}%")
                ->orWhereHas('supplier', fn ($s) => $s->where('nama', 'like', "%{$search}%")));
        }

        return view('livewire.akun-supplier-table', [
            'akun'      => $query->latest()->paginate($this->perPage),
            'suppliers' => Supplier::orderBy('nama')->get(['id', 'nama']),
        ]);
    }
}
