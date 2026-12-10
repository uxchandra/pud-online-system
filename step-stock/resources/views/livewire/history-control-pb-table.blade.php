@php
    $ikonUrut = fn ($field) => $sortField === $field ? '<i class="fas fa-sort-' . ($sortDir === 'asc' ? 'up' : 'down') . ' ms-1"></i>' : '';
@endphp

<div>
    <x-ui.page-header judul="History Control PB" pretitle="History" />

    <x-ui.tabel-card :paginator="$rows" target="search, perPage, sortBy, gotoPage, nextPage, previousPage">
        <x-slot:toolbar>
            <x-ui.toolbar :semua="true" cari="Cari No PB / No PO..." />
        </x-slot:toolbar>

        <table class="table card-table table-vcenter table-app">
            <thead>
                <tr>
                    <th class="w-1">No</th>
                    <th class="bisa-urut" wire:click="sortBy('no_pb')">No PB {!! $ikonUrut('no_pb') !!}</th>
                    <th class="bisa-urut" wire:click="sortBy('tanggal')">Tanggal PB {!! $ikonUrut('tanggal') !!}</th>
                    <th class="bisa-urut" wire:click="sortBy('close')">Tanggal Close {!! $ikonUrut('close') !!}</th>
                    <th class="bisa-urut text-end" wire:click="sortBy('item')">Item {!! $ikonUrut('item') !!}</th>
                    <th>Status</th>
                    <th>Keterangan</th>
                    <th class="w-1"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr wire:key="hcpb-{{ $row->id }}">
                        <td class="text-secondary">{{ $rows->firstItem() + $loop->index }}</td>
                        <td class="text-nowrap fw-medium">{{ $row->nomor_pb }}</td>
                        <td class="text-nowrap">{{ $row->tanggal_pengajuan ? \Carbon\Carbon::parse($row->tanggal_pengajuan)->translatedFormat('d M Y') : '-' }}</td>
                        <td class="text-nowrap">{{ $row->closed_at ? \Carbon\Carbon::parse($row->closed_at)->translatedFormat('d M Y') : '-' }}</td>
                        <td class="col-angka">{{ $row->jumlah_item }}</td>
                        <td><span class="badge bg-green-lt">Closed</span></td>
                        <td class="small text-secondary">{{ $keterangan }}</td>
                        <td>
                            <button type="button" class="btn btn-sm btn-icon btn-ghost-secondary" title="Detail"
                                wire:click="showDetail({{ $row->id }})" onclick="$('#hcpb_detail_modal').modal('show')">
                                <i class="fas fa-eye"></i>
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-secondary py-5">Tidak ada data yang sesuai</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-ui.tabel-card>

    <x-ui.modal id="hcpb_detail_modal" judul="Detail Control PB" ukuran="xl">
        <div wire:loading.flex wire:target="showDetail" class="justify-content-center py-5">
            <div class="spinner-border text-primary" role="status"></div>
        </div>
        @if ($detail)
            <div wire:loading.remove wire:target="showDetail">
                <div class="detail-label">No PB</div>
                <div class="detail-nilai h3">{{ $detail['pb']->nomor_pb }}</div>

                @foreach ($detail['grup'] as $grup)
                    <div class="card mb-3">
                        <div class="card-header">
                            <h3 class="card-title"><i class="fas fa-truck me-2 text-secondary"></i>{{ $grup['supplier'] }}</h3>
                            <div class="card-actions">
                                @if ($grup['no_po'])
                                    <span class="badge bg-green-lt">PO: {{ $grup['no_po'] }}</span>
                                @else
                                    <span class="small text-secondary">No PO belum diisi</span>
                                @endif
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table card-table table-vcenter table-app">
                                <thead>
                                    <tr>
                                        <th>Kode</th>
                                        <th>Nama Barang</th>
                                        <th class="text-end">Order</th>
                                        <th class="text-end">Diterima</th>
                                        <th class="text-end">Balance</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($grup['items'] as $d)
                                        <tr>
                                            <td class="text-nowrap">{{ $d->barang->kode ?? '-' }}</td>
                                            <td>{{ $d->barang->nama_barang ?? '-' }}</td>
                                            <td class="col-angka text-nowrap">{{ $d->jumlah }} {{ $d->barang->uom ?? '' }}</td>
                                            <td class="col-angka">{{ $d->qty_diterima ?? 0 }}</td>
                                            <td class="col-angka {{ $d->balance > 0 ? 'text-danger fw-bold' : 'text-success' }}">{{ $d->balance }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        <x-slot:footer>
            <button type="button" class="btn" data-bs-dismiss="modal">Tutup</button>
        </x-slot:footer>
    </x-ui.modal>
</div>

@script
<script>
    $('#hcpb_detail_modal').on('hidden.bs.modal', () => { $wire.detailId = null; });
</script>
@endscript
