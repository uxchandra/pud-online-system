<div>
    <x-ui.page-header judul="Barang Keluar" pretitle="Transaksi Out">
        <x-slot:aksi>
            <a href="{{ route('barang-keluar.create') }}" class="btn btn-primary">
                <i class="fas fa-plus me-2"></i> Tambah Barang Keluar
            </a>
        </x-slot:aksi>
    </x-ui.page-header>

    <x-ui.tabel-card :paginator="$barangKeluar">
        <x-slot:toolbar>
            <x-ui.toolbar cari="Cari tanggal / kode departemen..." />
        </x-slot:toolbar>

        {{-- Desktop: tabel --}}
        <table class="table card-table table-vcenter table-app d-none d-md-table">
            <thead>
                <tr>
                    <th class="w-1">No</th>
                    <th>Tanggal</th>
                    <th>Departemen</th>
                    <th class="text-end">Jumlah Item</th>
                    <th>Input Oleh</th>
                    <th class="w-1 text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($barangKeluar as $trx)
                    <tr wire:key="bk-{{ $trx->id }}">
                        <td class="text-secondary">{{ $barangKeluar->firstItem() + $loop->index }}</td>
                        <td class="text-nowrap">
                            {{ \Carbon\Carbon::parse($trx->tanggal_keluar)->translatedFormat('d M Y') }}
                            <div class="small text-secondary">{{ $trx->created_at ? $trx->created_at->format('H:i') : '-' }}</div>
                        </td>
                        <td>
                            @if ($trx->order?->department)
                                <div class="fw-medium">{{ $trx->order->department->kode }}</div>
                                <div class="small text-secondary">{{ $trx->order->department->nama_departemen }}</div>
                            @else
                                <span class="text-secondary">-</span>
                            @endif
                        </td>
                        <td class="col-angka">{{ $trx->items_count }}</td>
                        <td class="text-nowrap">{{ $trx->user->name ?? '-' }}</td>
                        <td>
                            <div class="btn-list flex-nowrap justify-content-end">
                                <button type="button" class="btn btn-sm btn-icon btn-ghost-secondary" title="Detail"
                                    wire:click="showDetail({{ $trx->id }})" onclick="$('#bk_detail_modal').modal('show')">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <a href="{{ route('barang-keluar.edit', $trx->id) }}" class="btn btn-sm btn-icon btn-ghost-primary" title="Edit">
                                    <i class="fas fa-pen"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-secondary py-5">
                            {{ trim($search) !== '' ? 'Tidak ada data untuk pencarian "' . $search . '"' : 'Belum ada data barang keluar' }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        {{-- Mobile: daftar (dipakai admin scanner) --}}
        <div class="list-group list-group-flush d-md-none">
            @forelse ($barangKeluar as $trx)
                <a href="javascript:void(0)" class="list-group-item list-group-item-action" wire:key="bk-card-{{ $trx->id }}"
                    wire:click="showDetail({{ $trx->id }})" onclick="$('#bk_detail_modal').modal('show')">
                    <div class="d-flex justify-content-between">
                        <span class="fw-medium">{{ \Carbon\Carbon::parse($trx->tanggal_keluar)->translatedFormat('d M Y') }}</span>
                        <span class="badge bg-blue-lt">{{ $trx->items_count }} item</span>
                    </div>
                    <div class="small text-secondary mt-1">
                        {{ $trx->order?->department?->nama_departemen ?? 'Tanpa departemen' }} · {{ $trx->created_at ? $trx->created_at->format('H:i') : '-' }}
                    </div>
                    <div class="small text-secondary">{{ $trx->user->name ?? '-' }}</div>
                </a>
            @empty
                <div class="list-group-item text-center text-secondary py-5">
                    {{ trim($search) !== '' ? 'Tidak ada data untuk pencarian "' . $search . '"' : 'Belum ada data barang keluar' }}
                </div>
            @endforelse
        </div>
    </x-ui.tabel-card>

    <x-ui.modal id="bk_detail_modal" judul="Detail Barang Keluar" ukuran="lg">
        <div wire:loading.flex wire:target="showDetail" class="justify-content-center py-5">
            <div class="spinner-border text-primary" role="status"></div>
        </div>

        @if ($detail)
            <div wire:loading.remove wire:target="showDetail">
                <div class="row">
                    <div class="col-md-6">
                        <div class="detail-label">Tanggal Keluar</div>
                        <div class="detail-nilai">{{ \Carbon\Carbon::parse($detail->tanggal_keluar)->translatedFormat('d F Y') }}</div>
                    </div>
                    <div class="col-md-6">
                        <div class="detail-label">Input Oleh</div>
                        <div class="detail-nilai">{{ $detail->user->name ?? '-' }}</div>
                    </div>
                </div>

                <div class="alert alert-warning py-2">
                    <strong>Catatan:</strong> {{ $detail->catatan ?: 'Tidak ada catatan.' }}
                </div>

                <div class="card">
                    <div class="table-responsive">
                        <table class="table card-table table-vcenter table-app">
                            <thead>
                                <tr>
                                    <th class="w-1">No</th>
                                    <th>Kode</th>
                                    <th>Nama Barang</th>
                                    <th class="text-end">Qty</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($detail->items as $item)
                                    <tr>
                                        <td class="text-secondary">{{ $loop->iteration }}</td>
                                        <td class="text-nowrap">{{ $item->barang->kode ?? '-' }}</td>
                                        <td>{{ $item->barang->nama_barang ?? 'Barang tidak ditemukan' }}</td>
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
    // Detail tidak perlu di-query ulang setelah modal ditutup (diset lokal, tanpa request)
    $('#bk_detail_modal').on('hidden.bs.modal', () => { $wire.detailId = null; });
</script>
@endscript
