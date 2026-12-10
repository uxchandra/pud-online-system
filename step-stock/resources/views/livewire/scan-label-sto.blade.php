<div>
    <x-ui.page-header judul="Scan Label" pretitle="STO" />

    <div class="row row-cards justify-content-center">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body">
                    @if ($event)
                        <div class="d-flex align-items-center mb-3">
                            <span class="badge bg-green-lt me-2"><span class="status-dot status-dot-animated bg-green me-1"></span>Event aktif</span>
                            <span class="fw-medium">{{ $event->nama_event }}</span>
                        </div>
                    @else
                        <div class="alert alert-warning mb-3"><i class="fas fa-exclamation-triangle me-2"></i>Tidak ada event STO aktif. Scan belum bisa dilakukan.</div>
                    @endif

                    {{-- Scanner mengetik kode + Enter -> submit --}}
                    <form wire:submit="scan">
                        <label class="form-label">Kode Barang</label>
                        <div class="input-group input-group-lg">
                            <span class="input-group-text"><i class="fas fa-barcode"></i></span>
                            <input type="text" id="scan_sto_kode" class="form-control" wire:model="kode" autocomplete="off" autofocus
                                placeholder="Scan atau ketik kode barang" @disabled(!$event)>
                            <button type="submit" class="btn btn-primary" @disabled(!$event) wire:loading.attr="disabled" wire:target="scan">
                                <span wire:loading wire:target="scan" class="spinner-border spinner-border-sm me-2"></span>Scan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card card-md text-center">
                <div class="card-body">
                    <div class="subheader">Total Scan</div>
                    <div class="display-5 fw-bold text-primary my-2">{{ number_format($totalScan, 0, ',', '.') }}</div>
                    <div class="text-secondary small">barang di event ini</div>
                </div>
            </div>
        </div>
    </div>

    <x-ui.modal id="scan_sto_modal" :judul="['tambah' => 'Tambah Qty Barang', 'replace' => 'Ganti Qty Barang'][$mode] ?? 'Input Stok Aktual'" submit="simpan">
        @if ($barang)
            <dl class="row mb-3">
                <dt class="col-5 detail-label">Kode Barang</dt><dd class="col-7">{{ $barang->kode }}</dd>
                <dt class="col-5 detail-label">Nama Barang</dt><dd class="col-7 fw-medium">{{ $barang->nama_barang }}</dd>
                <dt class="col-5 detail-label">Spesifikasi</dt><dd class="col-7">{{ $barang->size ?: '-' }}</dd>
                <dt class="col-5 detail-label">Stok Sistem</dt><dd class="col-7">{{ $barang->stok }} {{ $barang->uom }}</dd>
                @if ($mode !== 'new')
                    <dt class="col-5 detail-label">Qty STO Saat Ini</dt><dd class="col-7 fw-bold">{{ $qtySaatIni }}</dd>
                @endif
            </dl>

            <label class="form-label required">{{ ['tambah' => 'Tambah Qty', 'replace' => 'Qty Baru'][$mode] ?? 'Stok Aktual' }}</label>
            <div class="input-group">
                <input type="number" min="0" id="scan_sto_qty" class="form-control @error('qty') is-invalid @enderror" wire:model="qty">
                <span class="input-group-text">{{ $barang->uom ?: '-' }}</span>
                @error('qty') <div class="invalid-feedback">{{ $message }}</div> @enderror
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
    const modal = $('#scan_sto_modal');
    const fokusKode = () => setTimeout(() => document.getElementById('scan_sto_kode')?.focus(), 50);

    $wire.on('scan-sto-buka', () => modal.modal('show'));
    modal.on('shown.bs.modal', () => document.getElementById('scan_sto_qty')?.focus());
    modal.on('hidden.bs.modal', () => { if ($wire.barangId) $wire.batal(); fokusKode(); });

    // Barang sudah discan di event ini: pilih tambah atau ganti qty
    $wire.on('scan-sto-sudah', ({ kode, nama, qty }) => {
        const esc = (s) => $('<div>').text(s).html();
        Swal.fire({
            title: 'Barang sudah discan',
            html: `<div class="text-start"><div><b>Kode:</b> ${esc(kode)}</div><div><b>Nama:</b> ${esc(nama)}</div><div><b>Qty STO saat ini:</b> ${qty}</div></div>`,
            icon: 'question',
            showCancelButton: true,
            showDenyButton: true,
            confirmButtonText: 'Tambah',
            denyButtonText: 'Replace',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#066fd1',
            denyButtonColor: '#f59f00'
        }).then((r) => {
            if (r.isConfirmed) $wire.pilihMode('tambah');
            else if (r.isDenied) $wire.pilihMode('replace');
            else { $wire.batal(); fokusKode(); }
        });
    });

    $wire.on('scan-sto-tersimpan', ({ pesan }) => {
        modal.modal('hide');
        notifikasi('success', pesan);
        fokusKode();
    });
    $wire.on('scan-sto-notify', ({ icon, pesan }) => notifikasi(icon, pesan).then(fokusKode));
</script>
@endscript
