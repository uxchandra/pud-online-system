<div>
    <x-ui.page-header judul="Scan Surat Jalan" pretitle="Transaksi In">
        <x-slot:aksi>
            <a href="{{ route('scan-sj.index') }}" class="btn" wire:navigate>
                <i class="fas fa-arrow-left me-2"></i> Kembali
            </a>
        </x-slot:aksi>
    </x-ui.page-header>

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-body">
                    <form wire:submit="scan">
                        <label class="form-label">Nomor Surat Jalan</label>
                        <div class="input-group input-group-lg">
                            <span class="input-group-text"><i class="fas fa-qrcode"></i></span>
                            <input type="text" id="scan_sj_nomor" class="form-control" wire:model="nomor" autocomplete="off" autofocus
                                placeholder="Scan atau ketik nomor surat jalan">
                            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="scan">
                                <span wire:loading wire:target="scan" class="spinner-border spinner-border-sm me-2"></span>
                                <i wire:loading.remove wire:target="scan" class="fas fa-search me-2"></i>Cari
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            @if ($sjInvoice)
                {{-- SJ supplier dari sistem invoice: qty diterima bisa dikoreksi bila barang datang kurang --}}
                <div class="card">
                    <div class="card-header">
                        <div>
                            <h3 class="card-title">{{ $sjInvoice->nomor_sj }}</h3>
                            <div class="small text-secondary">
                                Supplier: {{ $sjInvoice->supplier ?? '-' }} · PO: {{ $sjInvoice->nomor_po ?? '-' }}
                                · Kirim {{ $sjInvoice->tanggal_kirim?->format('d/m/Y') ?? '-' }}
                                @if ($sjInvoice->driver || $sjInvoice->no_kendaraan)
                                    · {{ trim($sjInvoice->driver . ' ' . strtoupper((string) $sjInvoice->no_kendaraan)) }}
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="list-group list-group-flush">
                        @foreach ($sjInvoice->items as $item)
                            <div class="list-group-item d-flex align-items-center gap-3" wire:key="sj-item-{{ $item->id }}">
                                <div class="flex-fill">
                                    <div class="fw-medium">{{ $item->nama_barang }}</div>
                                    <div class="small text-secondary">
                                        {{ $item->kode_barang ?? '-' }} · dikirim {{ $item->qty_kirim }} {{ $item->satuan }}
                                        @if (!$item->pbDetail?->barang_id)
                                            <span class="text-danger">· tidak ditemukan di PB gudang</span>
                                        @endif
                                    </div>
                                </div>
                                <div style="width: 9rem;">
                                    <label class="form-label small text-secondary mb-1">Qty diterima</label>
                                    <input type="number" min="0" max="{{ $item->qty_kirim }}" class="form-control text-end"
                                        wire:model="qtyTerima.{{ $item->id }}">
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="card-footer d-flex gap-2">
                        <button type="button" class="btn" wire:click="batal">Batal</button>
                        <button type="button" class="btn btn-success ms-auto"
                            x-on:click="konfirmasi({ title: 'Proses surat jalan?', text: 'Stok barang & qty diterima PB bertambah sesuai qty diterima, lalu dilaporkan ke sistem invoice.', confirmButtonText: 'Ya, Proses' }).then(ok => ok && $wire.simpan())"
                            wire:loading.attr="disabled" wire:target="simpan">
                            <span wire:loading wire:target="simpan" class="spinner-border spinner-border-sm me-2"></span>
                            <i wire:loading.remove wire:target="simpan" class="fas fa-check me-2"></i>Proses & Simpan Stok
                        </button>
                    </div>
                </div>
            @elseif ($nomorSj)
                <div class="card">
                    <div class="card-header">
                        <div>
                            <h3 class="card-title">{{ $nomorSj }}</h3>
                            <div class="small text-secondary">Supplier: {{ $po?->supplier?->nama ?? '-' }} · PO: {{ $po?->nomor_po ?? '-' }}</div>
                        </div>
                    </div>
                    <div class="list-group list-group-flush">
                        @foreach ($kiriman as $d)
                            <div class="list-group-item d-flex align-items-center">
                                <div class="flex-fill">
                                    <div class="fw-medium">{{ $d->poDetail?->barang?->nama_barang ?? '-' }}</div>
                                    <div class="small text-secondary">{{ $d->poDetail?->barang?->kode ?? '-' }}</div>
                                </div>
                                <div class="h3 mb-0">{{ $d->jumlah_dikirim }} <span class="small text-secondary">{{ $d->poDetail?->barang?->uom }}</span></div>
                            </div>
                        @endforeach
                    </div>
                    <div class="card-footer d-flex gap-2">
                        <button type="button" class="btn" wire:click="batal">Batal</button>
                        <button type="button" class="btn btn-success ms-auto"
                            x-on:click="konfirmasi({ title: 'Proses surat jalan?', text: 'Stok barang bertambah sesuai qty kiriman.', confirmButtonText: 'Ya, Proses' }).then(ok => ok && $wire.simpan())"
                            wire:loading.attr="disabled" wire:target="simpan">
                            <span wire:loading wire:target="simpan" class="spinner-border spinner-border-sm me-2"></span>
                            <i wire:loading.remove wire:target="simpan" class="fas fa-check me-2"></i>Proses & Simpan Stok
                        </button>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>

@script
<script>
    const fokus = () => setTimeout(() => { const el = document.getElementById('scan_sj_nomor'); el?.focus(); el?.select(); }, 50);
    $wire.on('scan-sj-notify', ({ icon, pesan }) => notifikasi(icon, pesan).then(() => { $wire.nomor = ''; fokus(); }));
</script>
@endscript
