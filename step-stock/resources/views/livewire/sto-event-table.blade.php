<div>
    <x-ui.page-header judul="Master Event STO" pretitle="STO">
        <x-slot:aksi>
            <button type="button" class="btn btn-primary" wire:click="create" onclick="$('#sto_event_modal').modal('show')">
                <i class="fas fa-plus me-2"></i> Tambah Event
            </button>
        </x-slot:aksi>
    </x-ui.page-header>

    <x-ui.tabel-card :paginator="$events" target="search, perPage, gotoPage, nextPage, previousPage, hapus, toggleBlocking, resetStok">
        <x-slot:toolbar>
            <x-ui.toolbar cari="Cari nama event / status..." />
        </x-slot:toolbar>

        <table class="table card-table table-vcenter table-app">
            <thead>
                <tr>
                    <th class="w-1">No</th>
                    <th>Nama Event</th>
                    <th>Periode</th>
                    <th>Status</th>
                    <th>Blocking</th>
                    <th>Reset Stok</th>
                    <th class="w-1 text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($events as $e)
                    <tr wire:key="ev-{{ $e->id }}">
                        <td class="text-secondary">{{ $events->firstItem() + $loop->index }}</td>
                        <td>
                            <div class="fw-medium">{{ $e->nama_event }}</div>
                            @if ($e->keterangan) <div class="small text-secondary">{{ $e->keterangan }}</div> @endif
                        </td>
                        <td class="text-nowrap">
                            {{ $e->tanggal_mulai?->translatedFormat('d M Y') }} – {{ $e->tanggal_selesai?->translatedFormat('d M Y') }}
                        </td>
                        <td>
                            <span class="badge {{ ['draft' => 'bg-secondary-lt', 'active' => 'bg-blue-lt', 'closed' => 'bg-green-lt'][$e->status] ?? 'bg-secondary-lt' }} text-capitalize">{{ $e->status }}</span>
                        </td>
                        <td>
                            @if ($e->status === 'active')
                                {{-- Konfirmasi dulu; status switch mengikuti data setelah server merespons --}}
                                <label class="form-check form-switch m-0" title="Blokir akses Kepala/Admin Divisi selama STO">
                                    <input type="checkbox" class="form-check-input" @checked($e->is_blocking) wire:key="blk-{{ $e->id }}-{{ (int) $e->is_blocking }}"
                                        x-on:click.prevent="konfirmasi({
                                            title: @js(($e->is_blocking ? 'Nonaktifkan' : 'Aktifkan') . ' blocking mode?'),
                                            html: @js('Event: <strong>' . e($e->nama_event) . '</strong><br>' . ($e->is_blocking ? 'Semua user dapat mengakses sistem kembali.' : 'Kepala Divisi dan Admin Divisi tidak akan dapat mengakses sistem!')),
                                            icon: 'warning',
                                            confirmButtonText: 'Ya, Lanjutkan'
                                        }).then(ok => ok && $wire.toggleBlocking({{ $e->id }}))">
                                    <span class="form-check-label small">{{ $e->is_blocking ? 'Aktif' : 'Nonaktif' }}</span>
                                </label>
                            @else
                                <span class="text-secondary">-</span>
                            @endif
                        </td>
                        <td class="text-nowrap">{{ $e->reset_date ? \Carbon\Carbon::parse($e->reset_date)->translatedFormat('d M Y H:i') : '-' }}</td>
                        <td>
                            <div class="btn-list flex-nowrap justify-content-end">
                                @if ($e->status === 'active')
                                    <button type="button" class="btn btn-sm btn-warning text-nowrap" title="Reset stok sesuai hasil STO"
                                        x-on:click="konfirmasi({
                                            title: 'Reset stok?',
                                            html: @js('Stok sistem disamakan dengan stok aktual event <strong>' . e($e->nama_event) . '</strong>. Semua item STO ditutup dan event menjadi <b>closed</b>.<br><span class="text-danger fw-bold">Tindakan ini tidak dapat dibatalkan!</span>'),
                                            icon: 'warning',
                                            confirmButtonText: 'Ya, Reset Stok'
                                        }).then(ok => ok && $wire.resetStok({{ $e->id }}))">
                                        <i class="fas fa-sync-alt me-1"></i> Reset Stok
                                    </button>
                                @endif
                                <button type="button" class="btn btn-sm btn-icon btn-ghost-primary" title="Edit"
                                    wire:click="edit({{ $e->id }})" onclick="$('#sto_event_modal').modal('show')">
                                    <i class="fas fa-pen"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-icon btn-ghost-danger" title="Hapus"
                                    x-on:click="konfirmasiHapus('Hapus event STO?', @js($e->nama_event . ' akan dihapus.')).then(ok => ok && $wire.hapus({{ $e->id }}))">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-secondary py-5">Belum ada event STO</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-ui.tabel-card>

    <x-ui.modal id="sto_event_modal" :judul="$eventId ? 'Edit Event STO' : 'Tambah Event STO'" submit="simpan">
        <div class="mb-3">
            <label class="form-label required">Nama Event</label>
            <input type="text" class="form-control @error('nama_event') is-invalid @enderror" wire:model="nama_event">
            @error('nama_event') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="row g-3 mb-3">
            <div class="col-sm-6">
                <label class="form-label required">Tanggal Mulai</label>
                <input type="date" class="form-control @error('tanggal_mulai') is-invalid @enderror" wire:model="tanggal_mulai">
                @error('tanggal_mulai') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-sm-6">
                <label class="form-label required">Tanggal Selesai</label>
                <input type="date" class="form-control @error('tanggal_selesai') is-invalid @enderror" wire:model="tanggal_selesai">
                @error('tanggal_selesai') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
        </div>
        <div class="mb-3">
            <label class="form-label required">Status</label>
            <select class="form-select @error('status') is-invalid @enderror" wire:model="status">
                <option value="draft">Draft</option>
                <option value="active">Active</option>
                <option value="closed">Closed</option>
            </select>
            @error('status') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div>
            <label class="form-label">Keterangan</label>
            <textarea class="form-control" rows="3" wire:model="keterangan"></textarea>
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
    $wire.on('sto-event-tersimpan', ({ pesan }) => {
        $('#sto_event_modal').modal('hide');
        notifikasi('success', pesan);
    });
    $wire.on('sto-event-notify', ({ icon, pesan }) => notifikasi(icon, pesan));
</script>
@endscript
