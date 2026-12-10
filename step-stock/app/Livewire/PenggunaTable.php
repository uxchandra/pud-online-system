<?php

namespace App\Livewire;

use App\Imports\UsersImport;
use App\Models\Department;
use App\Models\Role;
use App\Models\User;
use App\Models\UserDepartment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Manajemen user internal (selain akun supplier): daftar, tambah/edit dengan multi department, hapus, import Excel.
 */
class PenggunaTable extends Component
{
    use WithPagination, WithFileUploads;

    protected $paginationTheme = 'bootstrap';

    public $search = '';
    public $perPage = 10;
    public $roleFilter = '';

    // Form tambah / edit
    public $userId = null;
    public $name = '';
    public $username = '';
    public $password = '';
    public $role_id = '';
    public $departments = []; // [['department_id' => .., 'role_type' => .., 'is_primary' => bool], ...]

    // Import
    public $file;

    // Manajemen user hanya untuk superadmin (menu juga hanya tampil untuk superadmin)
    public function boot()
    {
        abort_unless(auth()->user()?->role?->role === 'superadmin', 403);
    }

    public function updated($property)
    {
        if (in_array($property, ['search', 'perPage', 'roleFilter'])) {
            $this->resetPage();
        }
    }

    public function create()
    {
        $this->resetForm();
    }

    public function edit($id)
    {
        $this->resetForm();
        $user = User::with('userDepartments', 'department')->findOrFail($id);

        $this->userId = $user->id;
        $this->name = $user->name;
        $this->username = $user->username;
        $this->role_id = (string) $user->role_id;

        $this->departments = $user->userDepartments->map(fn ($ud) => [
            'department_id' => (string) $ud->department_id,
            'role_type'     => $ud->role_type,
            'is_primary'    => (bool) $ud->is_primary,
        ])->all();

        // Data lama: department tunggal di kolom users.department_id
        if (!$this->departments && $user->department_id) {
            $this->departments = [['department_id' => (string) $user->department_id, 'role_type' => 'admin_dept', 'is_primary' => true]];
        }
    }

    public function tambahDepartment()
    {
        $this->departments[] = ['department_id' => '', 'role_type' => '', 'is_primary' => count($this->departments) === 0];
    }

    public function hapusDepartment($index)
    {
        unset($this->departments[$index]);
        $this->departments = array_values($this->departments);
    }

    public function setPrimary($index)
    {
        foreach ($this->departments as $i => $d) {
            $this->departments[$i]['is_primary'] = $i === (int) $index;
        }
    }

    public function simpan()
    {
        $this->validate([
            'name'     => 'required',
            'username' => ['required', Rule::unique('users', 'username')->ignore($this->userId)],
            'password' => $this->userId ? 'nullable|min:4' : 'required|min:4',
            'role_id'  => 'required|integer|exists:roles,id',
            'departments' => 'array',
            'departments.*.department_id' => 'required|integer|exists:departments,id|distinct',
            'departments.*.role_type'     => 'required|in:admin_dept,kepala_dept',
        ], [
            'name.required'     => 'Nama wajib diisi!',
            'username.required' => 'Username wajib diisi!',
            'username.unique'   => 'Username sudah digunakan!',
            'password.required' => 'Password wajib diisi!',
            'password.min'      => 'Password minimal 4 karakter!',
            'role_id.required'  => 'Tentukan role/hak akses!',
            'role_id.exists'    => 'Role tidak valid!',
            'departments.*.department_id.required' => 'Pilih department.',
            'departments.*.department_id.distinct' => 'Department dipilih lebih dari sekali.',
            'departments.*.role_type.required'     => 'Pilih role type.',
        ]);

        DB::transaction(function () {
            $data = ['name' => $this->name, 'username' => $this->username, 'role_id' => $this->role_id];
            if ($this->password !== '') {
                $data['password'] = Hash::make($this->password);
            }

            $user = $this->userId ? tap(User::findOrFail($this->userId))->update($data) : User::create($data);

            // Department disinkronkan penuh dengan isi form; satu primary (default baris pertama)
            UserDepartment::where('user_id', $user->id)->delete();
            $adaPrimary = collect($this->departments)->contains('is_primary', true);
            foreach (array_values($this->departments) as $i => $d) {
                UserDepartment::create([
                    'user_id'       => $user->id,
                    'department_id' => $d['department_id'],
                    'role_type'     => $d['role_type'],
                    'is_primary'    => $adaPrimary ? (bool) $d['is_primary'] : $i === 0,
                ]);
            }
        });

        $pesan = $this->userId ? 'Data pengguna berhasil diperbarui.' : 'Pengguna berhasil ditambahkan.';
        $this->resetForm();
        $this->dispatch('pengguna-tersimpan', pesan: $pesan);
    }

    public function hapus($id)
    {
        if ((int) $id === auth()->id()) {
            $this->dispatch('pengguna-notify', icon: 'error', pesan: 'Tidak bisa menghapus akun yang sedang dipakai.');
            return;
        }

        $user = User::find($id);
        if ($user) {
            DB::transaction(function () use ($user) {
                UserDepartment::where('user_id', $user->id)->delete();
                $user->delete();
            });
        }
        $this->dispatch('pengguna-notify', icon: 'success', pesan: 'Pengguna berhasil dihapus.');
    }

    public function import()
    {
        $this->validate(['file' => 'required|file|mimes:xlsx,xls'], [
            'file.required' => 'File Excel wajib dipilih!',
            'file.mimes'    => 'Format file harus .xlsx atau .xls',
        ]);

        try {
            Excel::import(new UsersImport, $this->file->getRealPath());
        } catch (\Throwable $e) {
            $this->addError('file', 'Gagal import: ' . $e->getMessage());
            return;
        }

        $this->reset('file');
        $this->dispatch('pengguna-tersimpan', pesan: 'Data pengguna berhasil diimport.');
    }

    public function resetForm()
    {
        $this->reset('userId', 'name', 'username', 'password', 'role_id', 'departments', 'file');
        $this->resetErrorBag();
    }

    public function render()
    {
        $query = User::with(['role', 'department', 'userDepartments.department'])
            ->whereDoesntHave('role', fn ($q) => $q->where('role', 'supplier'));

        if ($this->roleFilter !== '') {
            $query->where('role_id', $this->roleFilter);
        }

        $search = trim($this->search);
        if ($search !== '') {
            $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")
                ->orWhere('username', 'like', "%{$search}%")
                ->orWhereHas('role', fn ($r) => $r->where('role', 'like', "%{$search}%"))
                ->orWhereHas('userDepartments.department', fn ($d) => $d->where('kode', 'like', "%{$search}%")));
        }

        return view('livewire.pengguna-table', [
            'penggunas'   => $query->latest()->paginate($this->perPage),
            'roles'       => Role::where('role', '!=', 'supplier')->orderBy('role')->get(),
            'semuaDept'   => Department::orderBy('kode')->get(['id', 'kode', 'nama_departemen']),
        ]);
    }
}
