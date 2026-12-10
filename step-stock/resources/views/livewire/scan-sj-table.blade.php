<div>
    <x-ui.page-header judul="Barang Masuk (Scan Surat Jalan)" pretitle="Transaksi In">
        <x-slot:aksi>
            <a href="{{ route('scan-sj.scan-form') }}" class="btn btn-primary" wire:navigate>
                <i class="fas fa-qrcode me-2"></i> Scan Surat Jalan
            </a>
        </x-slot:aksi>
    </x-ui.page-header>

    <x-ui.tabel-card :paginator="$rows">
        <x-slot:toolbar>
            <x-ui.toolbar cari="Cari nomor SJ / supplier / user..." />
        </x-slot:toolbar>

        {{-- Desktop: tabel --}}
        <table class="table card-table table-vcenter table-app d-none d-md-table">
            <thead>
                <tr>
                    <th class="w-1">No</th>
                    <th>Nomor Surat Jalan</th>
                    <th>Nomor PO</th>
                    <th>Tanggal</th>
                    <th>Supplier</th>
                    <th class="text-end">Item</th>
                    <th class="w-1"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $sj)
                    <tr wire:key="sj-{{ $sj->id }}">
                        <td class="text-secondary">{{ $rows->firstItem() + $loop->index }}</td>
                        <td class="fw-medium text-nowrap">{{ $sj->nomor_surat_jalan }}</td>
                        <td class="text-nowrap">{{ $sj->poDelivery?->poDetail?->purchaseOrder?->nomor_po ?? $sj->supplierDelivery?->nomor_po ?? '-' }}</td>
                        <td class="text-nowrap">{{ \Carbon\Carbon::parse($sj->tanggal_masuk)->translatedFormat('d M Y H:i') }}</td>
                        <td>{{ $sj->supplierDelivery?->supplier ?? $sj->items->first()?->barang?->supplier?->nama ?? '-' }}</td>
                        <td class="col-angka">{{ $sj->items_count }}</td>
                        <td>
                            <button type="button" class="btn btn-sm btn-icon btn-ghost-secondary" title="Detail"
                                wire:click="showDetail({{ $sj->id }})" onclick="$('#sj_detail_modal').modal('show')">
                                <i class="fas fa-eye"></i>
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-secondary py-5">Belum ada data scan surat jalan</td></tr>
                @endforelse
            </tbody>
        </table>

        {{-- Mobile: daftar --}}
        <div class="list-group list-group-flush d-md-none">
            @forelse ($rows as $sj)
                <a href="javascript:void(0)" class="list-group-item list-group-item-action" wire:key="sj-card-{{ $sj->id }}"
                    wire:click="showDetail({{ $sj->id }})" onclick="$('#sj_detail_modal').modal('show')">
                    <div class="d-flex justify-content-between">
                        <span class="fw-medium">{{ $sj->nomor_surat_jalan }}</span>
                        <span class="badge bg-blue-lt">{{ $sj->items_count }} item</span>
                    </div>
                    <div class="small text-secondary mt-1">
                        PO {{ $sj->poDelivery?->poDetail?->purchaseOrder?->nomor_po ?? $sj->supplierDelivery?->nomor_po ?? '-' }} · {{ \Carbon\Carbon::parse($sj->tanggal_masuk)->translatedFormat('d M Y H:i') }}
                    </div>
                    <div class="small text-secondary">{{ $sj->supplierDelivery?->supplier ?? $sj->items->first()?->barang?->supplier?->nama ?? '-' }}</div>
                </a>
            @empty
                <div class="list-group-item text-center text-secondary py-5">Belum ada data scan surat jalan</div>
            @endforelse
        </div>
    </x-ui.tabel-card>

    <x-ui.modal id="sj_detail_modal" :judul="'Detail Surat Jalan' . ($detail ? ' - ' . $detail->nomor_surat_jalan : '')" ukuran="lg">
        <div wire:loading.flex wire:target="showDetail" class="justify-content-center py-5">
            <div class="spinner-border text-primary" role="status"></div>
        </div>
        @if ($detail)
            @php $po = $detail->poDelivery?->poDetail?->purchaseOrder; @endphp
            <div wire:loading.remove wire:target="showDetail">
                <div class="row">
                    <div class="col-sm-6">
                        <div class="detail-label">Nomor Surat Jalan</div>
                        <div class="detail-nilai">{{ $detail->nomor_surat_jalan }}</div>
                        <div class="detail-label">Nomor PO</div>
                        <div class="detail-nilai">{{ $po?->nomor_po ?? $detail->supplierDelivery?->nomor_po ?? '-' }}</div>
                    </div>
                    <div class="col-sm-6">
                        <div class="detail-label">Tanggal Scan</div>
                        <div class="detail-nilai">{{ \Carbon\Carbon::parse($detail->tanggal_masuk)->translatedFormat('d M Y H:i') }} · {{ $detail->user->name ?? '-' }}</div>
                        <div class="detail-label">Supplier</div>
                        <div class="detail-nilai">{{ $po?->supplier?->nama ?? $detail->supplierDelivery?->supplier ?? ($detail->items->first()?->barang?->supplier?->nama ?? '-') }}</div>
                    </div>
                </div>
                <div class="card">
                    <div class="table-responsive">
                        <table class="table card-table table-vcenter table-app">
                            <thead><tr><th>Barang</th><th>Kode</th><th class="text-end">Qty</th></tr></thead>
                            <tbody>
                                @foreach ($detail->items as $item)
                                    <tr>
                                        <td>{{ $item->barang->nama_barang ?? '-' }}</td>
                                        <td class="text-nowrap">{{ $item->barang->kode ?? '-' }}</td>
                                        <td class="col-angka text-nowrap">{{ $item->quantity }} {{ $item->barang->uom ?? '' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif

        <x-slot:footer>
            <button type="button" class="btn" data-bs-dismiss="modal">Tutup</button>
        </x-slot:footer>
    </x-ui.modal>
</div>

@script
<script>
    $('#sj_detail_modal').on('hidden.bs.modal', () => { $wire.detailId = null; });
</script>
@endscript
