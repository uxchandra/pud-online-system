<div>
    <x-ui.page-header judul="Users" pretitle="Manajemen User">
        <x-slot:aksi>
            <button type="button" class="btn btn-outline-secondary" wire:click="resetForm" onclick="$('#pengguna_import_modal').modal('show')">
                <i class="fas fa-upload me-2"></i> Import
            </button>
            <button type="button" class="btn btn-primary" wire:click="create" onclick="$('#pengguna_form_modal').modal('show')">
                <i class="fas fa-plus me-2"></i> Tambah Pengguna
            </button>
        </x-slot:aksi>
    </x-ui.page-header>

    <x-ui.tabel-card :paginator="$penggunas" target="search, perPage, roleFilter, gotoPage, nextPage, previousPage, hapus">
        <x-slot:toolbar>
            <x-ui.toolbar cari="Cari nama / username / role / department...">
                <select class="form-select form-select-sm w-auto" wire:model.live="roleFilter">
                    <option value="">Semua Role</option>
                    @foreach ($roles as $r)
                        <option value="{{ $r->id }}">{{ ucwords($r->role) }}</option>
                    @endforeach
                </select>
            </x-ui.toolbar>
        </x-slot:toolbar>

        <table class="table card-table table-vcenter table-app">
            <thead>
                <tr>
                    <th class="w-1">No</th>
                    <th>Nama</th>
                    <th>Role</th>
                    <th>Department</th>
                    <th class="w-1 text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($penggunas as $u)
                    @php
                        // Department dari user_departments; data lama memakai users.department_id
                        $dept = $u->userDepartments->isNotEmpty()
                            ? $u->userDepartments->map(fn ($ud) => [$ud->department?->kode, (bool) $ud->is_primary, $ud->role_type])
                            : ($u->department ? collect([[$u->department->kode, true, 'admin_dept']]) : collect());
                    @endphp
                    <tr wire:key="user-{{ $u->id }}">
                        <td class="text-secondary">{{ $penggunas->firstItem() + $loop->index }}</td>
                        <td>
                            <div class="d-flex align-items-center">
                                <span class="avatar avatar-sm bg-primary-lt me-2">{{ strtoupper(mb_substr($u->name, 0, 1)) }}</span>
                                <div>
                                    <div class="fw-medium">{{ $u->name }}</div>
                                    <div class="small text-secondary">{{ $u->username }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="text-nowrap"><span class="badge bg-blue-lt text-capitalize">{{ $u->role->role ?? '-' }}</span></td>
                        <td>
                            @forelse ($dept as [$kode, $primary, $tipe])
                                <span class="badge {{ $primary ? 'bg-green-lt' : 'bg-secondary-lt' }} me-1 mb-1"
                                    title="{{ $tipe === 'kepala_dept' ? 'Kepala Department' : 'Admin Department' }}{{ $primary ? ' · Primary' : '' }}">
                                    {{ $kode }}@if ($primary) <i class="fas fa-star ms-1"></i>@endif
                                </span>
                            @empty
                                <span class="text-secondary">-</span>
                            @endforelse
                        </td>
                        <td>
                            <div class="btn-list flex-nowrap justify-content-end">
                                <button type="button" class="btn btn-sm btn-icon btn-ghost-primary" title="Edit"
                                    wire:click="edit({{ $u->id }})" onclick="$('#pengguna_form_modal').modal('show')">
                                    <i class="fas fa-pen"></i>
                                </button>
                                @if ($u->id !== auth()->id())
                                    <button type="button" class="btn btn-sm btn-icon btn-ghost-danger" title="Hapus"
                                        x-on:click="konfirmasiHapus('Hapus pengguna?', @js($u->name . ' akan dihapus permanen.')).then(ok => ok && $wire.hapus({{ $u->id }}))">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-secondary py-5">Tidak ada data yang sesuai</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-ui.tabel-card>

    {{-- Modal tambah / edit --}}
    <x-ui.modal id="pengguna_form_modal" :judul="$userId ? 'Edit Pengguna' : 'Tambah Pengguna'" ukuran="lg" submit="simpan">
        <div wire:loading.flex wire:target="edit" class="justify-content-center py-5">
            <div class="spinner-border text-primary" role="status"></div>
        </div>

        <div wire:loading.remove wire:target="edit">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label required">Nama</label>
                    <input type="text" class="form-control @error('name') is-invalid @enderror" wire:model="name">
                    @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label required">Username</label>
                    <input type="text" class="form-control @error('username') is-invalid @enderror" wire:model="username" autocomplete="off">
                    @error('username') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label {{ $userId ? '' : 'required' }}">Password</label>
                    <input type="password" class="form-control @error('password') is-invalid @enderror" wire:model="password" autocomplete="new-password"
                        placeholder="{{ $userId ? 'Kosongkan jika tidak diubah' : '' }}">
                    @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label required">Role</label>
                    <select class="form-select @error('role_id') is-invalid @enderror" wire:model="role_id">
                        <option value="">Pilih Role</option>
                        @foreach ($roles as $r)
                            <option value="{{ $r->id }}">{{ ucwords($r->role) }}</option>
                        @endforeach
                    </select>
                    @error('role_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>

            <div class="d-flex align-items-center mt-4 mb-2">
                <div>
                    <div class="fw-medium">Department</div>
                    <div class="small text-secondary">User bisa terdaftar di lebih dari satu department</div>
                </div>
                <button type="button" class="btn btn-sm btn-outline-primary ms-auto" wire:click="tambahDepartment">
                    <i class="fas fa-plus me-1"></i> Tambah Department
                </button>
            </div>

            @forelse ($departments as $i => $d)
                <div class="row g-2 align-items-start border rounded p-2 mb-2 mx-0" wire:key="dept-row-{{ $i }}">
                    <div class="col-md-5">
                        <select class="form-select form-select-sm @error("departments.$i.department_id") is-invalid @enderror" wire:model="departments.{{ $i }}.department_id">
                            <option value="">Pilih Department</option>
                            @foreach ($semuaDept as $sd)
                                <option value="{{ $sd->id }}">{{ $sd->kode }} - {{ $sd->nama_departemen }}</option>
                            @endforeach
                        </select>
                        @error("departments.$i.department_id") <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-4">
                        <select class="form-select form-select-sm @error("departments.$i.role_type") is-invalid @enderror" wire:model="departments.{{ $i }}.role_type">
                            <option value="">Pilih Role Type</option>
                            <option value="admin_dept">Admin Department</option>
                            <option value="kepala_dept">Kepala Department</option>
                        </select>
                        @error("departments.$i.role_type") <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-8 col-md-2">
                        <label class="form-check mt-1 mb-0">
                            <input type="radio" class="form-check-input" name="dept_primary" @checked($d['is_primary']) wire:click="setPrimary({{ $i }})">
                            <span class="form-check-label small">Primary</span>
                        </label>
                    </div>
                    <div class="col-4 col-md-1 text-end">
                        <button type="button" class="btn btn-sm btn-icon btn-ghost-danger" title="Hapus" wire:click="hapusDepartment({{ $i }})">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
            @empty
                <div class="text-secondary small border rounded p-3 text-center">Belum ada department.</div>
            @endforelse
        </div>

        <x-slot:footer>
            <button type="button" class="btn" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="simpan">
                <span wire:loading wire:target="simpan" class="spinner-border spinner-border-sm me-2"></span>Simpan
            </button>
        </x-slot:footer>
    </x-ui.modal>

    {{-- Modal import --}}
    <x-ui.modal id="pengguna_import_modal" judul="Import Data Pengguna" submit="import">
        <label class="form-label required">File Excel</label>
        <input type="file" accept=".xlsx,.xls" class="form-control @error('file') is-invalid @enderror" wire:model="file"
            wire:key="pengguna-file-{{ $file ? 'ada' : 'kosong' }}">
        @error('file') <div class="invalid-feedback">{{ $message }}</div> @enderror
        <div class="small text-secondary mt-1">Format: .xlsx, .xls</div>
        <div wire:loading wire:target="file" class="small text-secondary mt-2">
            <span class="spinner-border spinner-border-sm me-2"></span> Mengunggah file...
        </div>

        <x-slot:footer>
            <button type="button" class="btn" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="import, file">
                <span wire:loading wire:target="import" class="spinner-border spinner-border-sm me-2"></span>Import
            </button>
        </x-slot:footer>
    </x-ui.modal>
</div>

@script
<script>
    $wire.on('pengguna-tersimpan', ({ pesan }) => {
        $('#pengguna_form_modal, #pengguna_import_modal').modal('hide');
        notifikasi('success', pesan);
    });
    $wire.on('pengguna-notify', ({ icon, pesan }) => notifikasi(icon, pesan));
</script>
@endscript
