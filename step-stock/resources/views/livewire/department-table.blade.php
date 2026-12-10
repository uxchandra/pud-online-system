<div>
    <x-ui.page-header judul="Data Departemen" pretitle="Data Master">
        <x-slot:aksi>
            <button type="button" class="btn btn-primary" wire:click="create" onclick="bukaModalDepartment()">
                <i class="fas fa-plus me-2"></i> Tambah Departemen
            </button>
        </x-slot:aksi>
    </x-ui.page-header>

    <x-ui.tabel-card :paginator="$departments" target="search, perPage, gotoPage, nextPage, previousPage, delete">
        <x-slot:toolbar>
            <x-ui.toolbar cari="Cari kode / nama / jabatan..." />
        </x-slot:toolbar>

        <table class="table card-table table-vcenter table-app">
            <thead>
                <tr>
                    <th class="w-1">No</th>
                    <th>Kode</th>
                    <th>Nama Departemen</th>
                    <th>Nama</th>
                    <th>Jabatan</th>
                    <th class="w-1 text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($departments as $department)
                    <tr wire:key="department-{{ $department->id }}">
                        <td class="text-secondary">{{ $departments->firstItem() + $loop->index }}</td>
                        <td class="fw-medium">{{ $department->kode }}</td>
                        <td>{{ $department->nama_departemen }}</td>
                        <td>{{ $department->name ?: '-' }}</td>
                        <td>{{ $department->jabatan ?: '-' }}</td>
                        <td>
                            <div class="btn-list flex-nowrap justify-content-end">
                                <button type="button" class="btn btn-sm btn-icon btn-ghost-primary" title="Edit"
                                    wire:click="edit({{ $department->id }})" onclick="bukaModalDepartment()">
                                    <i class="fas fa-pen"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-icon btn-ghost-danger" title="Hapus"
                                    x-on:click="konfirmasiHapus('Hapus departemen ini?').then(ok => ok && $wire.delete({{ $department->id }}))">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-secondary py-5">
                            {{ $search !== '' ? 'Tidak ada departemen yang cocok dengan "' . $search . '"' : 'Belum ada data departemen' }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </x-ui.tabel-card>

    <x-ui.modal id="modal_department" :judul="($departmentId ? 'Edit' : 'Tambah') . ' Departemen'" submit="save">
        <div wire:loading wire:target="create, edit" class="text-secondary mb-3">
            <span class="spinner-border spinner-border-sm me-2"></span> Memuat...
        </div>

        {{-- Form dikunci selama data dari server belum datang --}}
        <fieldset wire:loading.attr="disabled" wire:target="create, edit">
            @foreach (['kode' => 'Kode Departemen', 'nama_departemen' => 'Nama Departemen', 'name' => 'Nama', 'jabatan' => 'Jabatan'] as $field => $label)
                <div class="mb-3">
                    <label class="form-label">{{ $label }}</label>
                    <input type="text" class="form-control @error($field) is-invalid @enderror" wire:model="{{ $field }}">
                    @error($field) <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            @endforeach
        </fieldset>

        <x-slot:footer>
            <button type="button" class="btn btn-link link-secondary" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary ms-auto" wire:loading.attr="disabled" wire:target="save, create, edit">
                <span wire:loading wire:target="save" class="spinner-border spinner-border-sm me-2"></span>
                {{ $departmentId ? 'Simpan Perubahan' : 'Tambah Departemen' }}
            </button>
        </x-slot:footer>
    </x-ui.modal>
</div>

@script
<script>
    // Modal langsung dibuka saat tombol diklik, tanpa menunggu respon server
    window.bukaModalDepartment = () => {
        $('#modal_department').modal('show');
    };

    $wire.on('department-modal', ({ action }) => {
        $('#modal_department').modal(action);
    });

    $wire.on('department-notify', ({ message }) => notifikasi('success', message));
</script>
@endscript
