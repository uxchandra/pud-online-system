<div>
    <x-ui.page-header judul="Permissions" pretitle="Manajemen User" />

    <div class="card">
        <div class="table-responsive">
            <table class="table card-table table-vcenter table-app">
                <thead>
                    <tr>
                        <th class="w-1">No</th>
                        <th>Role</th>
                        <th class="text-end">Jumlah Permission</th>
                        <th class="w-1"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($roles as $role)
                        <tr wire:key="role-{{ $role->id }}">
                            <td class="text-secondary">{{ $loop->iteration }}</td>
                            <td class="fw-medium text-capitalize">{{ $role->role }}</td>
                            <td class="col-angka">{{ $role->permissions_count }}</td>
                            <td>
                                <button type="button" class="btn btn-sm btn-outline-primary text-nowrap"
                                    wire:click="edit({{ $role->id }})" onclick="$('#permission_modal').modal('show')">
                                    <i class="fas fa-pen me-1"></i> Atur
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <x-ui.modal id="permission_modal" :judul="'Permission: ' . ($roleEdit->role ?? '')" ukuran="lg" submit="simpan">
        <div wire:loading.flex wire:target="edit" class="justify-content-center py-5">
            <div class="spinner-border text-primary" role="status"></div>
        </div>

        @if ($roleEdit)
            <div class="row g-3" wire:loading.remove wire:target="edit">
                @foreach ($kategori as $judul => $permissions)
                    @php $nama = collect($permissions)->pluck('name'); @endphp
                    <div class="col-md-6">
                        <div class="card h-100">
                            <div class="card-header py-2">
                                <h4 class="card-title">{{ $judul }}</h4>
                                {{-- Centang/hapus semua permission di kategori ini (tanpa request) --}}
                                <div class="card-actions" x-data="{ nama: @js($nama) }">
                                    <label class="form-check form-switch m-0" title="Pilih semua">
                                        <input type="checkbox" class="form-check-input"
                                            :checked="nama.every(n => $wire.dipilih.includes(n))"
                                            @change="$wire.dipilih = $event.target.checked
                                                ? [...new Set([...$wire.dipilih, ...nama])]
                                                : $wire.dipilih.filter(n => !nama.includes(n))">
                                    </label>
                                </div>
                            </div>
                            <div class="card-body py-2">
                                @foreach ($permissions as $p)
                                    <label class="form-check mb-1">
                                        <input type="checkbox" class="form-check-input" value="{{ $p->name }}" wire:model="dipilih">
                                        <span class="form-check-label">{{ $p->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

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
    // Dibuka dari link lama /permissions/{role}/edit (?role=)
    if ($wire.roleId) $('#permission_modal').modal('show');
    $wire.on('permission-tersimpan', ({ pesan }) => {
        $('#permission_modal').modal('hide');
        notifikasi('success', pesan);
    });
    $('#permission_modal').on('hidden.bs.modal', () => { if ($wire.roleId) $wire.tutup(); });
</script>
@endscript
