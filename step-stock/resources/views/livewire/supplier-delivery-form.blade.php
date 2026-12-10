<div>
    <x-ui.page-header judul="Input Pengiriman Barang" pretitle="Purchase Order">
        <x-slot:aksi>
            <a href="{{ route('purchase-order.index') }}" class="btn" wire:navigate><i class="fas fa-arrow-left me-2"></i> Kembali</a>
        </x-slot:aksi>
    </x-ui.page-header>

    <div class="card mb-3">
        <div class="card-body">
            <div class="row">
                <div class="col-sm-6 col-lg-3"><div class="detail-label">Nomor PO</div><div class="detail-nilai text-primary">{{ $po->nomor_po }}</div></div>
                <div class="col-sm-6 col-lg-3"><div class="detail-label">Tanggal PO</div><div class="detail-nilai">{{ \Carbon\Carbon::parse($po->tanggal_po)->translatedFormat('d F Y') }}</div></div>
                <div class="col-sm-6 col-lg-3"><div class="detail-label">Status</div><div class="detail-nilai"><x-ui.status-badge :status="ucfirst($po->status)" /></div></div>
                <div class="col-sm-6 col-lg-3">
                    <div class="detail-label">Terkirim</div>
                    <div class="detail-nilai">{{ $po->details->sum('jumlah_dikirim') }} / {{ $po->details->sum('jumlah') }} qty</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-truck me-2 text-secondary"></i>Barang yang Dikirim</h3>
        </div>
        <div class="card-body border-bottom">
            <div class="row">
                <div class="col-sm-6 col-lg-3">
                    <label class="form-label required">Tanggal Pengiriman</label>
                    <input type="date" class="form-control @error('tanggal') is-invalid @enderror" wire:model="tanggal">
                    @error('tanggal') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table card-table table-vcenter table-app">
                <thead>
                    <tr>
                        <th class="w-1">
                            <input type="checkbox" class="form-check-input m-0" title="Pilih semua"
                                @checked($kirim && collect($kirim)->every(fn ($k) => $k['pilih'])) x-on:change="$wire.pilihSemua($event.target.checked)">
                        </th>
                        <th>Barang</th>
                        <th class="text-end">Qty Order</th>
                        <th class="text-end">Sudah Kirim</th>
                        <th class="text-end">Sisa</th>
                        <th style="width: 140px">Kirim Sekarang</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($po->details as $d)
                        @continue(!isset($kirim[$d->id]))
                        @php $sisa = $d->jumlah - $d->jumlah_dikirim; @endphp
                        <tr wire:key="sd-{{ $d->id }}" class="{{ $kirim[$d->id]['pilih'] ? 'baris-dipilih' : '' }}">
                            <td><input type="checkbox" class="form-check-input m-0" wire:model.live="kirim.{{ $d->id }}.pilih"></td>
                            <td>
                                <div class="fw-medium">{{ $d->barang->nama_barang ?? '-' }}</div>
                                <div class="small text-secondary">{{ $d->barang->kode ?? '-' }}</div>
                            </td>
                            <td class="col-angka">{{ $d->jumlah }}</td>
                            <td class="col-angka">{{ $d->jumlah_dikirim }}</td>
                            <td class="col-angka fw-bold">{{ $sisa }}</td>
                            <td>
                                <input type="number" min="1" max="{{ $sisa }}" class="form-control form-control-sm" wire:model="kirim.{{ $d->id }}.qty" @disabled(!$kirim[$d->id]['pilih'])>
                            </td>
                        </tr>
                    @empty
                    @endforelse
                    @if (!$kirim)
                        <tr><td colspan="6" class="text-center text-secondary py-5">Semua barang PO ini sudah terkirim.</td></tr>
                    @endif
                </tbody>
            </table>
        </div>
        <div class="card-footer d-flex gap-2">
            <a href="{{ route('purchase-order.deliveries', $po->id) }}" class="btn ms-auto"><i class="fas fa-history me-2"></i> Riwayat Pengiriman</a>
            <button type="button" class="btn btn-primary" wire:loading.attr="disabled" wire:target="simpan" @disabled(!$kirim)
                x-on:click="konfirmasi({ title: 'Submit pengiriman?', text: 'Nomor surat jalan dibuat otomatis.', confirmButtonText: 'Ya, Submit' }).then(ok => ok && $wire.simpan())">
                <span wire:loading wire:target="simpan" class="spinner-border spinner-border-sm me-2"></span>
                <i wire:loading.remove wire:target="simpan" class="fas fa-paper-plane me-2"></i>Submit Pengiriman
            </button>
        </div>
    </div>
</div>

@script
<script>
    $wire.on('kirim-notify', ({ icon, pesan }) => notifikasi(icon, pesan));
</script>
@endscript
