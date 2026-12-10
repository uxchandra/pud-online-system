<div>
    <div class="page-header d-print-none mb-3">
        <div class="row g-2 align-items-center">
            <div class="col">
                <ol class="breadcrumb breadcrumb-arrows mb-1">
                    <li class="breadcrumb-item"><a href="{{ route('laporan-permintaan-department.index') }}" wire:navigate>Permintaan Department</a></li>
                    <li class="breadcrumb-item active">{{ $department->kode }}</li>
                </ol>
                <h2 class="page-title">{{ $department->nama_departemen }}</h2>
            </div>
            <div class="col-auto ms-auto">
                <a href="{{ route('laporan-permintaan-department.index') }}" class="btn" wire:navigate>
                    <i class="fas fa-arrow-left me-2"></i> Kembali
                </a>
            </div>
        </div>
    </div>

    <x-ui.tabel-card :paginator="$orders">
        <x-slot:toolbar>
            <x-ui.toolbar cari="Cari requester / status / tanggal..." />
        </x-slot:toolbar>

        <table class="table card-table table-vcenter table-app">
            <thead>
                <tr>
                    <th class="w-1">No</th>
                    <th>Tanggal</th>
                    <th>Requester</th>
                    <th class="text-end">Item</th>
                    <th class="text-end">Total Harga</th>
                    <th>Status</th>
                    <th class="w-1"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($orders as $order)
                    <tr wire:key="lpd-{{ $order->id }}">
                        <td class="text-secondary">{{ $orders->firstItem() + $loop->index }}</td>
                        <td class="text-nowrap">
                            {{ $order->created_at->translatedFormat('d M Y') }}
                            <div class="small text-secondary">{{ $order->created_at->format('H:i') }}</div>
                        </td>
                        <td>{{ $order->requester->name ?? 'N/A' }}</td>
                        <td class="col-angka">{{ $order->order_items_count }}</td>
                        <td class="col-angka text-nowrap">Rp {{ number_format($order->total_cost, 0, ',', '.') }}</td>
                        <td class="text-nowrap"><x-ui.status-badge :status="$order->status" /></td>
                        <td>
                            <button type="button" class="btn btn-sm btn-icon btn-ghost-secondary" title="Detail"
                                wire:click="showDetail({{ $order->id }})" onclick="$('#lpd_detail_modal').modal('show')">
                                <i class="fas fa-eye"></i>
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-secondary py-5">
                            {{ trim($search) !== '' ? 'Tidak ada permintaan yang sesuai pencarian' : 'Belum ada data permintaan untuk departemen ini' }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </x-ui.tabel-card>

    <x-ui.modal id="lpd_detail_modal" judul="Detail Permintaan" ukuran="xl">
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
    // Detail tidak perlu di-query ulang setelah modal ditutup (diset lokal, tanpa request)
    $('#lpd_detail_modal').on('hidden.bs.modal', () => { $wire.detailId = null; });
</script>
@endscript
