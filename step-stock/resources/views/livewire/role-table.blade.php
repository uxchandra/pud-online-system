<div>
    <x-ui.page-header judul="Roles" pretitle="Manajemen User">
        <x-slot:aksi>
            <button type="button" class="btn btn-primary" wire:click="create" onclick="$('#role_modal').modal('show')">
                <i class="fas fa-plus me-2"></i> Tambah Role
            </button>
        </x-slot:aksi>
    </x-ui.page-header>

    <x-ui.tabel-card target="search, hapus">
        <x-slot:toolbar>
            <div class="d-flex flex-wrap gap-2 align-items-center">
                <span class="small text-secondary"><i class="fas fa-lock me-1"></i>Role bawaan dipakai sistem: namanya tidak bisa diganti / dihapus.</span>
                <div class="ms-sm-auto flex-grow-1 flex-sm-grow-0">
                    <div class="input-icon">
                        <span class="input-icon-addon"><i class="fas fa-search"></i></span>
                        <input type="text" class="form-control form-control-sm app-cari" placeholder="Cari role / deskripsi..." wire:model.live.debounce.300ms="search">
                    </div>
                </div>
            </div>
        </x-slot:toolbar>

        <table class="table card-table table-vcenter table-app">
            <thead>
                <tr>
                    <th class="w-1">No</th>
                    <th>Role</th>
                    <th>Deskripsi</th>
                    <th class="text-end">User</th>
                    <th class="w-1 text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($roles as $r)
                    @php $bawaan = in_array($r->role, \App\Livewire\RoleTable::ROLE_BAWAAN, true); @endphp
                    <tr wire:key="role-{{ $r->id }}">
                        <td class="text-secondary">{{ $loop->iteration }}</td>
                        <td class="text-nowrap">
                            <span class="fw-medium text-capitalize">{{ $r->role }}</span>
                            @if ($bawaan) <i class="fas fa-lock text-secondary ms-1" title="Role bawaan"></i> @endif
                        </td>
                        <td>{{ $r->deskripsi ?: '-' }}</td>
                        <td class="col-angka">{{ $jumlahUser[$r->id] ?? 0 }}</td>
                        <td>
                            <div class="btn-list flex-nowrap justify-content-end">
                                <button type="button" class="btn btn-sm btn-icon btn-ghost-primary" title="Edit"
                                    wire:click="edit({{ $r->id }})" onclick="$('#role_modal').modal('show')">
                                    <i class="fas fa-pen"></i>
                                </button>
                                @unless ($bawaan)
                                    <button type="button" class="btn btn-sm btn-icon btn-ghost-danger" title="Hapus"
                                        x-on:click="konfirmasiHapus('Hapus role?', @js('Role ' . $r->role . ' akan dihapus.')).then(ok => ok && $wire.hapus({{ $r->id }}))">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                @endunless
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-secondary py-5">Tidak ada data yang sesuai</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-ui.tabel-card>

    @php $editBawaan = $roleEdit && in_array($roleEdit->role, \App\Livewire\RoleTable::ROLE_BAWAAN, true); @endphp
    <x-ui.modal id="role_modal" :judul="$roleId ? 'Edit Role' : 'Tambah Role'" submit="simpan">
        <div class="mb-3">
            <label class="form-label required">Role</label>
            <input type="text" class="form-control @error('role') is-invalid @enderror" wire:model="role" @readonly($editBawaan)>
            @error('role') <div class="invalid-feedback">{{ $message }}</div> @enderror
            @if ($editBawaan) <div class="small text-secondary mt-1">Role bawaan: hanya deskripsi yang bisa diubah.</div> @endif
        </div>
        <div>
            <label class="form-label required">Deskripsi</label>
            <textarea class="form-control @error('deskripsi') is-invalid @enderror" rows="3" wire:model="deskripsi"></textarea>
            @error('deskripsi') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <x-slot:footer>
            <button type="button" class="btn" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="simpan">
                <span wire:loading wire:target="simpan" class="spinner-border spinner-border-sm me-2"></span>Simpan
            </button>
        </x-slot:footer>
    </x-ui.modal>
</div>

@script
<script>
    $wire.on('role-tersimpan', ({ pesan }) => {
        $('#role_modal').modal('hide');
        notifikasi('success', pesan);
    });
    $wire.on('role-notify', ({ icon, pesan }) => notifikasi(icon, pesan));
</script>
@endscript
