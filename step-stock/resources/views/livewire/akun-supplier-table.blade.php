<div>
    <x-ui.page-header judul="Account Supplier" pretitle="Manajemen User">
        <x-slot:aksi>
            <button type="button" class="btn btn-primary" wire:click="create" onclick="$('#akun_supplier_modal').modal('show')">
                <i class="fas fa-plus me-2"></i> Tambah Account Supplier
            </button>
        </x-slot:aksi>
    </x-ui.page-header>

    <x-ui.tabel-card :paginator="$akun" target="search, perPage, gotoPage, nextPage, previousPage, hapus">
        <x-slot:toolbar>
            <x-ui.toolbar cari="Cari nama / username / supplier..." />
        </x-slot:toolbar>

        <table class="table card-table table-vcenter table-app">
            <thead>
                <tr>
                    <th class="w-1">No</th>
                    <th>Nama</th>
                    <th>Username</th>
                    <th>Supplier</th>
                    <th class="w-1 text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($akun as $u)
                    <tr wire:key="akun-{{ $u->id }}">
                        <td class="text-secondary">{{ $akun->firstItem() + $loop->index }}</td>
                        <td class="fw-medium">{{ $u->name }}</td>
                        <td>{{ $u->username }}</td>
                        <td>{!! $u->supplier ? '<span class="badge bg-blue-lt">' . e($u->supplier->nama) . '</span>' : '<span class="text-secondary">-</span>' !!}</td>
                        <td>
                            <div class="btn-list flex-nowrap justify-content-end">
                                <button type="button" class="btn btn-sm btn-icon btn-ghost-primary" title="Edit"
                                    wire:click="edit({{ $u->id }})" onclick="$('#akun_supplier_modal').modal('show')">
                                    <i class="fas fa-pen"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-icon btn-ghost-danger" title="Hapus"
                                    x-on:click="konfirmasiHapus('Hapus akun supplier?', @js($u->name . ' tidak bisa login lagi.')).then(ok => ok && $wire.hapus({{ $u->id }}))">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-secondary py-5">Tidak ada data yang sesuai</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-ui.tabel-card>

    <x-ui.modal id="akun_supplier_modal" :judul="$userId ? 'Edit Account Supplier' : 'Tambah Account Supplier'" submit="simpan">
        <div class="mb-3">
            <label class="form-label required">Nama</label>
            <input type="text" class="form-control @error('name') is-invalid @enderror" wire:model="name">
            @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="mb-3">
            <label class="form-label required">Username</label>
            <input type="text" class="form-control @error('username') is-invalid @enderror" wire:model="username" autocomplete="off">
            @error('username') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="mb-3">
            <label class="form-label {{ $userId ? '' : 'required' }}">Password</label>
            <input type="password" class="form-control @error('password') is-invalid @enderror" wire:model="password" autocomplete="new-password"
                placeholder="{{ $userId ? 'Kosongkan jika tidak diubah' : '' }}">
            @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div>
            <label class="form-label required">Supplier</label>
            {{-- Select2 dikelola jQuery; nilainya dikirim ke $wire.supplier_id --}}
            <div wire:ignore>
                <select id="akun_supplier_select" class="form-select" style="width: 100%">
                    <option value="">Pilih Supplier</option>
                    @foreach ($suppliers as $s)
                        <option value="{{ $s->id }}">{{ $s->nama }}</option>
                    @endforeach
                </select>
            </div>
            @error('supplier_id') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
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
    const pilihan = $('#akun_supplier_select');
    pilihan.select2({ dropdownParent: $('#akun_supplier_modal'), placeholder: 'Pilih Supplier', width: '100%' })
        .on('change', () => { $wire.supplier_id = pilihan.val() || ''; });

    $wire.on('akun-supplier-form', ({ supplierId }) => pilihan.val(supplierId).trigger('change.select2'));
    $wire.on('akun-supplier-tersimpan', ({ pesan }) => {
        $('#akun_supplier_modal').modal('hide');
        notifikasi('success', pesan);
    });
    $wire.on('akun-supplier-notify', ({ icon, pesan }) => notifikasi(icon, pesan));
</script>
@endscript
