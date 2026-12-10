<div>
    <x-ui.page-header judul="Kategori Barang" pretitle="Data Master">
        <x-slot:aksi>
            <button type="button" class="btn btn-primary" wire:click="create" onclick="bukaModalJenis()">
                <i class="fas fa-plus me-2"></i> Tambah Kategori
            </button>
        </x-slot:aksi>
    </x-ui.page-header>

    <x-ui.tabel-card :paginator="$jenisBarangs" target="search, perPage, gotoPage, nextPage, previousPage, delete">
        <x-slot:toolbar>
            <x-ui.toolbar cari="Cari kategori / kode PO..." />
        </x-slot:toolbar>

        <table class="table card-table table-vcenter table-app">
            <thead>
                <tr>
                    <th class="w-1">No</th>
                    <th>Kategori</th>
                    <th>Kode PO</th>
                    <th class="text-end">No. Urut PO Terakhir ({{ $tahun }})</th>
                    <th class="w-1 text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($jenisBarangs as $jenis)
                    <tr wire:key="jenis-{{ $jenis->id }}">
                        <td class="text-secondary">{{ $jenisBarangs->firstItem() + $loop->index }}</td>
                        <td class="fw-medium">{{ $jenis->jenis_barang }}</td>
                        <td>
                            @if ($jenis->kode_po)
                                <span class="badge bg-blue-lt">{{ $jenis->kode_po }}</span>
                            @else
                                <span class="text-secondary">-</span>
                            @endif
                        </td>
                        <td class="col-angka">{{ str_pad($jenis->poSequenceTahunIni->seq_terakhir ?? 0, 4, '0', STR_PAD_LEFT) }}</td>
                        <td>
                            <div class="btn-list flex-nowrap justify-content-end">
                                <button type="button" class="btn btn-sm btn-icon btn-ghost-primary" title="Edit"
                                    wire:click="edit({{ $jenis->id }})" onclick="bukaModalJenis()">
                                    <i class="fas fa-pen"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-icon btn-ghost-danger" title="Hapus"
                                    x-on:click="konfirmasiHapus('Hapus kategori ini?').then(ok => ok && $wire.delete({{ $jenis->id }}))">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-secondary py-5">
                            {{ $search !== '' ? 'Tidak ada kategori yang cocok dengan "' . $search . '"' : 'Belum ada data kategori' }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </x-ui.tabel-card>

    <x-ui.modal id="modal_jenis_barang" :judul="($jenisId ? 'Edit' : 'Tambah') . ' Kategori'" submit="save">
        <div wire:loading wire:target="create, edit" class="text-secondary mb-3">
            <span class="spinner-border spinner-border-sm me-2"></span> Memuat...
        </div>

        {{-- Form dikunci selama data dari server belum datang --}}
        <fieldset wire:loading.attr="disabled" wire:target="create, edit">
            <div class="mb-3">
                <label class="form-label required">Nama Kategori</label>
                <input type="text" class="form-control @error('jenis_barang') is-invalid @enderror" wire:model="jenis_barang">
                @error('jenis_barang') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="mb-3">
                <label class="form-label">Kode PO</label>
                <input type="text" class="form-control text-uppercase @error('kode_po') is-invalid @enderror"
                    wire:model="kode_po" maxlength="5" placeholder="Contoh: C">
                <small class="form-hint">Dipakai di nomor PO otomatis, contoh: 0001-C/STEP/X/26</small>
                @error('kode_po') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
            </div>

            @if ($jenisId)
                <div class="mb-3">
                    <label class="form-label">No. Urut PO Terakhir ({{ $tahun }})</label>
                    <input type="number" class="form-control @error('po_seq_terakhir') is-invalid @enderror"
                        wire:model="po_seq_terakhir" min="0">
                    <small class="form-hint">PO berikutnya memakai nomor ini + 1. Reset otomatis ke 0 di tahun baru. Jangan diturunkan agar nomor PO tidak dobel.</small>
                    @error('po_seq_terakhir') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>
            @endif
        </fieldset>

        <x-slot:footer>
            <button type="button" class="btn btn-link link-secondary" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary ms-auto" wire:loading.attr="disabled" wire:target="save, create, edit">
                <span wire:loading wire:target="save" class="spinner-border spinner-border-sm me-2"></span>
                {{ $jenisId ? 'Simpan Perubahan' : 'Tambah Kategori' }}
            </button>
        </x-slot:footer>
    </x-ui.modal>
</div>

@script
<script>
    // Modal langsung dibuka saat tombol diklik, tanpa menunggu respon server
    window.bukaModalJenis = () => {
        $('#modal_jenis_barang').modal('show');
    };

    $wire.on('jenis-modal', ({ action }) => {
        $('#modal_jenis_barang').modal(action);
    });

    $wire.on('jenis-notify', ({ message }) => notifikasi('success', message));
</script>
@endscript
