@php
    $ikonUrut = fn ($field) => $sortField === $field ? '<i class="fas fa-sort-' . ($sortDir === 'asc' ? 'up' : 'down') . ' ms-1"></i>' : '';
@endphp

<div>
    <x-ui.page-header judul="History Permintaan Barang" pretitle="History" />

    <div class="card mb-3">
        <div class="card-body">
            <form wire:submit="terapkanFilter" class="row g-3 align-items-end">
                <div class="col-sm-6 col-lg-3">
                    <label class="form-label">Tanggal Mulai</label>
                    <input type="date" class="form-control @error('tanggalMulai') is-invalid @enderror" wire:model="tanggalMulai">
                </div>
                <div class="col-sm-6 col-lg-3">
                    <label class="form-label">Tanggal Selesai</label>
                    <input type="date" class="form-control" wire:model="tanggalSelesai">
                </div>
                <div class="col-12 col-lg-auto">
                    <div class="btn-list">
                        <button type="submit" class="btn btn-primary">
                            <span wire:loading wire:target="terapkanFilter" class="spinner-border spinner-border-sm me-2"></span>
                            <i wire:loading.remove wire:target="terapkanFilter" class="fas fa-filter me-2"></i>Terapkan
                        </button>
                        <button type="button" class="btn" wire:click="resetFilter"><i class="fas fa-undo me-2"></i>Reset</button>
                    </div>
                </div>
            </form>
            @error('tanggalMulai') <div class="text-danger small mt-2">{{ $message }}</div> @enderror
        </div>
    </div>

    <x-ui.tabel-card :paginator="$orders" target="terapkanFilter, resetFilter, search, perPage, sortBy, gotoPage, nextPage, previousPage">
        <x-slot:toolbar>
            <x-ui.toolbar :opsi="[10, 25, 50, 100, 500]" :semua="true" cari="Cari department / requester / status..." />
        </x-slot:toolbar>

        <table class="table card-table table-vcenter table-app">
            <thead>
                <tr>
                    <th class="w-1">No</th>
                    <th class="bisa-urut" wire:click="sortBy('tanggal')">Tanggal {!! $ikonUrut('tanggal') !!}</th>
                    <th class="bisa-urut" wire:click="sortBy('department')">Department {!! $ikonUrut('department') !!}</th>
                    <th>Requester</th>
                    <th class="bisa-urut text-end" wire:click="sortBy('item')">Item {!! $ikonUrut('item') !!}</th>
                    <th class="bisa-urut" wire:click="sortBy('status')">Status {!! $ikonUrut('status') !!}</th>
                    <th class="w-1 text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($orders as $order)
                    @php
                        $tgl = \Carbon\Carbon::parse($order->tanggal_order);
                        $bisaEdit = in_array($role, ['superadmin', 'admin gudang'])
                            || (in_array($role, ['admin divisi', 'kepala divisi']) && in_array($order->status, ['Pending', 'Approved by Kadiv']) && in_array($order->department_id, $deptUser));
                    @endphp
                    <tr wire:key="ho-{{ $order->id }}">
                        <td class="text-secondary">{{ $orders->firstItem() + $loop->index }}</td>
                        <td class="text-nowrap">
                            {{ $tgl->translatedFormat('d M Y') }}
                            <div class="small text-secondary">{{ $tgl->format('H:i') }}</div>
                        </td>
                        <td>
                            <div class="fw-medium">{{ $order->department_code }}</div>
                            <div class="small text-secondary">{{ $order->nama_departemen }}</div>
                        </td>
                        <td>{{ $order->requester_name }}</td>
                        <td class="col-angka">{{ $order->total_items }}</td>
                        <td class="text-nowrap"><x-ui.status-badge :status="$order->status" /></td>
                        <td>
                            <div class="btn-list flex-nowrap justify-content-end">
                                <button type="button" class="btn btn-sm btn-icon btn-ghost-secondary" title="Detail"
                                    wire:click="showDetail({{ $order->id }})" onclick="$('#ho_detail_modal').modal('show')">
                                    <i class="fas fa-eye"></i>
                                </button>
                                @if ($bisaEdit)
                                    <a href="{{ route('orders.edit', ['order' => $order->id, 'from' => 'history']) }}" class="btn btn-sm btn-icon btn-ghost-primary" title="Edit">
                                        <i class="fas fa-pen"></i>
                                    </a>
                                @endif
                                @if (in_array($role, ['superadmin', 'admin gudang', 'kepala gudang', 'admin divisi', 'kepala divisi']))
                                    <a href="{{ route('orders.print', $order->id) }}" target="_blank" class="btn btn-sm btn-icon btn-ghost-secondary" title="Print">
                                        <i class="fas fa-print"></i>
                                    </a>
                                @endif
                                @if (in_array($role, ['admin gudang', 'kepala gudang', 'superadmin']) && $order->status === 'Completed')
                                    <a href="{{ route('orders.return', ['id' => $order->id, 'from' => 'history']) }}" class="btn btn-sm btn-icon btn-ghost-danger" title="Return Barang">
                                        <i class="fas fa-undo"></i>
                                    </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-secondary py-5">Tidak ada data yang sesuai</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-ui.tabel-card>

    <x-ui.modal id="ho_detail_modal" judul="Detail History Permintaan" ukuran="xl">
        <div wire:loading.flex wire:target="showDetail" class="justify-content-center py-5">
            <div class="spinner-border text-primary" role="status"></div>
        </div>
        <div wire:loading.remove wire:target="showDetail">
            @if ($detailOrder)
                @include('orders._detail_body', ['order' => $detailOrder, 'tampilCatatan' => true])
            @endif
        </div>

        <x-slot:footer>
            <button type="button" class="btn" data-bs-dismiss="modal">Tutup</button>
        </x-slot:footer>
    </x-ui.modal>
</div>

@script
<script>
    $('#ho_detail_modal').on('hidden.bs.modal', () => { $wire.detailId = null; });
</script>
@endscript
