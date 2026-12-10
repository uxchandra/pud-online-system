<div>
    <x-ui.page-header judul="Purchase Order" pretitle="Transaksi In">
        @unless ($isSupplier)
            <x-slot:aksi>
                <a href="{{ route('pb-in.index') }}" class="btn btn-primary" wire:navigate>
                    <i class="fas fa-plus me-2"></i> Buat dari PB
                </a>
            </x-slot:aksi>
        @endunless
    </x-ui.page-header>

    <x-ui.tabel-card :paginator="$purchaseOrders">
        <x-slot:toolbar>
            <x-ui.toolbar cari="Cari nomor PO / supplier / status..." />
        </x-slot:toolbar>

        <table class="table card-table table-vcenter table-app">
            <thead>
                <tr>
                    <th class="w-1">No</th>
                    <th>Nomor PO</th>
                    @unless ($isSupplier)
                        <th>Nomor PB</th>
                    @endunless
                    <th>Tanggal</th>
                    <th>Supplier</th>
                    <th class="text-end">Item</th>
                    <th>Status</th>
                    <th class="w-1 text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($purchaseOrders as $po)
                    <tr wire:key="po-{{ $po->id }}">
                        <td class="text-secondary">{{ $purchaseOrders->firstItem() + $loop->index }}</td>
                        <td class="fw-medium text-nowrap">{{ $po->nomor_po }}</td>
                        @unless ($isSupplier)
                            <td class="text-nowrap">{{ $po->nomor_pb ?: '-' }}</td>
                        @endunless
                        <td class="text-nowrap">
                            {{ \Carbon\Carbon::parse($po->tanggal_po)->translatedFormat('d M Y') }}
                        </td>
                        <td style="min-width: 180px">{{ $po->supplier->nama ?? 'N/A' }}</td>
                        <td class="col-angka">{{ $po->details_count }}</td>
                        <td class="text-nowrap">
                            {{-- Bagi supplier, PO yang sudah dikirim berarti "Open" --}}
                            <x-ui.status-badge :status="$isSupplier && $po->status === 'sent' ? 'Open' : ucfirst($po->status)" />
                        </td>
                        <td>
                            <div class="btn-list flex-nowrap justify-content-end">
                                <button type="button" class="btn btn-sm btn-icon btn-ghost-secondary" title="Detail"
                                    wire:click="showDetail({{ $po->id }})" onclick="bukaModalPo('detail')">
                                    <i class="fas fa-eye"></i>
                                </button>
                                @if ($po->status == 'draft')
                                    <a href="{{ route('purchase-order.print', $po->id) }}" target="_blank" class="btn btn-sm btn-icon btn-ghost-secondary" title="Print PO">
                                        <i class="fas fa-print"></i>
                                    </a>
                                    <button type="button" class="btn btn-sm btn-icon btn-ghost-primary" title="Upload PO bertanda tangan"
                                        wire:click="openUpload({{ $po->id }})" onclick="bukaModalPo('upload')">
                                        <i class="fas fa-file-upload"></i>
                                    </button>
                                @endif
                                @if ($isSupplier && in_array($po->status, ['sent', 'open', 'partial']))
                                    <a href="{{ route('purchase-order.delivery-form', $po->id) }}" class="btn btn-sm btn-icon btn-ghost-primary" title="Input Pengiriman">
                                        <i class="fas fa-truck-loading"></i>
                                    </a>
                                @endif
                                @if (in_array($po->status, ['partial', 'completed']))
                                    <a href="{{ route('purchase-order.deliveries', $po->id) }}" class="btn btn-sm btn-icon btn-ghost-secondary" title="Riwayat Pengiriman">
                                        <i class="fas fa-truck"></i>
                                    </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-secondary py-5">
                            {{ $search !== '' ? 'Tidak ada PO yang cocok dengan "' . $search . '"' : 'Belum ada PO yang masuk' }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </x-ui.tabel-card>

    <x-ui.modal id="po_detail_modal" judul="Detail Purchase Order" ukuran="xl">
        <div wire:loading.flex wire:target="showDetail" class="justify-content-center py-5">
            <div class="spinner-border text-primary" role="status"></div>
        </div>
        <div wire:loading.remove wire:target="showDetail">
            @if ($detailPo)
                @include('purchase-order.show-content', ['purchaseOrder' => $detailPo])
            @endif
        </div>

        <x-slot:footer>
            <button type="button" class="btn" data-bs-dismiss="modal">Tutup</button>
        </x-slot:footer>
    </x-ui.modal>

    <x-ui.modal id="po_upload_modal" judul="Upload PO Bertanda Tangan" submit="uploadSigned">
        <label class="form-label required">File PO</label>
        <input type="file" class="form-control @error('fileSigned') is-invalid @enderror"
            wire:model="fileSigned" accept=".pdf,.jpg,.jpeg,.png">
        <small class="form-hint">Format: PDF, JPG, JPEG, PNG (maks. 2 MB). Setelah diupload, status PO menjadi Sent.</small>
        <div wire:loading wire:target="fileSigned" class="text-secondary small mt-2">
            <span class="spinner-border spinner-border-sm me-2"></span> Mengunggah file...
        </div>
        @error('fileSigned') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror

        <x-slot:footer>
            <button type="button" class="btn btn-link link-secondary" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary ms-auto" wire:loading.attr="disabled" wire:target="fileSigned, uploadSigned, openUpload">
                <span wire:loading wire:target="uploadSigned" class="spinner-border spinner-border-sm me-2"></span> Upload
            </button>
        </x-slot:footer>
    </x-ui.modal>
</div>

@script
<script>
    const modalPo = {
        detail: '#po_detail_modal',
        upload: '#po_upload_modal',
    };

    // Modal langsung dibuka saat tombol diklik, tanpa menunggu respon server
    window.bukaModalPo = (modal) => {
        $(modalPo[modal]).modal('show');
    };

    // Detail tidak perlu di-query ulang setelah modal ditutup (diset lokal, tanpa request)
    $(modalPo.detail).on('hidden.bs.modal', () => {
        $wire.detailId = null;
    });

    $wire.on('po-modal', ({ modal, action }) => {
        $(modalPo[modal]).modal(action);
    });

    $wire.on('po-notify', ({ icon, message }) => notifikasi(icon, message));

    // Dipakai tombol "Print" di detail PO (script di dalam partial tidak dijalankan Livewire)
    window.printSignedPO = (id) => {
        const printWindow = window.open('/purchase-order/' + id + '/view-signed', '_blank');
        printWindow.onload = () => setTimeout(() => printWindow.print(), 1000);
    };
</script>
@endscript
