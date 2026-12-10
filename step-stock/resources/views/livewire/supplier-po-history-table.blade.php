<div>
    <x-ui.page-header judul="Riwayat PO" pretitle="Purchase Order" />

    <x-ui.tabel-card :paginator="$pos">
        <x-slot:toolbar>
            <x-ui.toolbar cari="Cari nomor PO / tanggal..." />
        </x-slot:toolbar>

        <table class="table card-table table-vcenter table-app">
            <thead>
                <tr>
                    <th class="w-1">No</th>
                    <th>Nomor PO</th>
                    <th>Nomor PB</th>
                    <th>Tanggal</th>
                    <th class="text-end">Item</th>
                    <th class="text-end">Qty</th>
                    <th>Status</th>
                    <th class="w-1 text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pos as $po)
                    <tr wire:key="sph-{{ $po->id }}">
                        <td class="text-secondary">{{ $pos->firstItem() + $loop->index }}</td>
                        <td class="fw-medium text-nowrap">{{ $po->nomor_po }}</td>
                        <td class="text-nowrap">{{ $po->details->pluck('pbDetail.pbIn.nomor_pb')->filter()->unique()->join(', ') ?: '-' }}</td>
                        <td class="text-nowrap">
                            {{ \Carbon\Carbon::parse($po->tanggal_po)->translatedFormat('d M Y') }}
                            <div class="small text-secondary">{{ \Carbon\Carbon::parse($po->tanggal_po)->format('H:i') }}</div>
                        </td>
                        <td class="col-angka">{{ $po->details_count }}</td>
                        <td class="col-angka">{{ (int) $po->details_sum_jumlah }}</td>
                        <td><span class="badge bg-green-lt">Completed</span></td>
                        <td>
                            <div class="btn-list flex-nowrap justify-content-end">
                                <button type="button" class="btn btn-sm btn-icon btn-ghost-secondary" title="Detail"
                                    wire:click="showDetail({{ $po->id }})" onclick="$('#sph_detail_modal').modal('show')"><i class="fas fa-eye"></i></button>
                                <a href="{{ route('purchase-order.deliveries', $po->id) }}" class="btn btn-sm btn-icon btn-ghost-primary" title="Riwayat pengiriman"><i class="fas fa-truck"></i></a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-secondary py-5">
                        {{ trim($search) !== '' ? 'Tidak ada data yang sesuai dengan pencarian "' . $search . '"' : 'Belum ada Purchase Order yang selesai' }}
                    </td></tr>
                @endforelse
            </tbody>
        </table>
    </x-ui.tabel-card>

    <x-ui.modal id="sph_detail_modal" judul="Detail Purchase Order" ukuran="xl">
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
</div>

@script
<script>
    $('#sph_detail_modal').on('hidden.bs.modal', () => { $wire.detailId = null; });
</script>
@endscript
