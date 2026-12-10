<div>
    <x-ui.page-header judul="Barang NG" pretitle="Transaksi Out">
        <x-slot:aksi>
            <a href="{{ route('barang-ng.create') }}" class="btn btn-primary">
                <i class="fas fa-plus me-2"></i> Tambah Barang NG
            </a>
        </x-slot:aksi>
    </x-ui.page-header>

    <x-ui.tabel-card :paginator="$barangNgs">
        <x-slot:toolbar>
            <x-ui.toolbar cari="Cari barang / PIC / keterangan / tanggal..." />
        </x-slot:toolbar>

        {{-- Desktop: tabel --}}
        <table class="table card-table table-vcenter table-app d-none d-md-table">
            <thead>
                <tr>
                    <th class="w-1">No</th>
                    <th>Tanggal</th>
                    <th>Barang</th>
                    <th class="text-end">Qty</th>
                    <th>Keterangan</th>
                    <th>PIC</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($barangNgs as $ng)
                    <tr wire:key="ng-{{ $ng->id }}">
                        <td class="text-secondary">{{ $barangNgs->firstItem() + $loop->index }}</td>
                        <td class="text-nowrap">
                            {{ $ng->waktu_scan->translatedFormat('d M Y') }}
                            <div class="small text-secondary">{{ $ng->waktu_scan->format('H:i') }}</div>
                        </td>
                        <td style="min-width: 220px">
                            <div class="fw-medium">{{ $ng->barang?->nama_barang ?? '-' }}</div>
                            <div class="small text-secondary">
                                {{ $ng->barang?->kode ?? '-' }}@if ($ng->barang?->size) · Size {{ $ng->barang->size }}@endif
                            </div>
                        </td>
                        <td class="col-angka text-nowrap">{{ $ng->qty }} {{ $ng->barang?->uom ?? 'pcs' }}</td>
                        <td style="min-width: 200px">{!! $ng->keterangan ? e($ng->keterangan) : '<span class="text-secondary">-</span>' !!}</td>
                        <td class="text-nowrap">{{ $ng->user->name ?? '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-secondary py-5">
                            {{ trim($search) !== '' ? 'Tidak ada data untuk pencarian "' . $search . '"' : 'Belum ada data barang NG' }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        {{-- Mobile: daftar (dipakai admin scanner) --}}
        <div class="list-group list-group-flush d-md-none">
            @forelse ($barangNgs as $ng)
                <a href="javascript:void(0)" class="list-group-item list-group-item-action" wire:key="ng-card-{{ $ng->id }}"
                    wire:click="showDetail({{ $ng->id }})" onclick="$('#ng_detail_modal').modal('show')">
                    <div class="d-flex justify-content-between">
                        <span class="fw-medium">{{ Str::limit($ng->barang?->nama_barang ?? '-', 32) }}</span>
                        <span class="badge bg-red-lt">{{ $ng->qty }} {{ $ng->barang?->uom ?? 'pcs' }}</span>
                    </div>
                    <div class="small text-secondary mt-1">{{ $ng->barang?->kode ?? '-' }} · {{ $ng->waktu_scan->format('d/m/Y H:i') }}</div>
                    <div class="small text-secondary">{{ $ng->user->name ?? '-' }}</div>
                </a>
            @empty
                <div class="list-group-item text-center text-secondary py-5">
                    {{ trim($search) !== '' ? 'Tidak ada data untuk pencarian "' . $search . '"' : 'Belum ada data barang NG' }}
                </div>
            @endforelse
        </div>
    </x-ui.tabel-card>

    <x-ui.modal id="ng_detail_modal" judul="Detail Barang NG" ukuran="lg">
        <div wire:loading.flex wire:target="showDetail" class="justify-content-center py-5">
            <div class="spinner-border text-primary" role="status"></div>
        </div>
        @if ($detail)
            <div class="row" wire:loading.remove wire:target="showDetail">
                <div class="col-md-6">
                    <div class="detail-label">Waktu Scan</div>
                    <div class="detail-nilai">{{ $detail->waktu_scan->translatedFormat('d F Y H:i') }}</div>
                    <div class="detail-label">Kode Barang</div>
                    <div class="detail-nilai">{{ $detail->barang?->kode ?? '-' }}</div>
                    <div class="detail-label">Quantity NG</div>
                    <div class="detail-nilai">{{ $detail->qty }} {{ $detail->barang?->uom ?? 'pcs' }}</div>
                </div>
                <div class="col-md-6">
                    <div class="detail-label">User Scanner</div>
                    <div class="detail-nilai">{{ $detail->user->name ?? '-' }}</div>
                    <div class="detail-label">Nama Barang</div>
                    <div class="detail-nilai">{{ $detail->barang?->nama_barang ?? '-' }}</div>
                    <div class="detail-label">Supplier</div>
                    <div class="detail-nilai">{{ $detail->barang?->supplier?->nama ?? 'Tidak ada supplier' }}</div>
                </div>
                <div class="col-12">
                    <div class="detail-label">Keterangan</div>
                    <div class="detail-nilai">{{ $detail->keterangan ?: 'Tidak ada keterangan' }}</div>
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
    $('#ng_detail_modal').on('hidden.bs.modal', () => { $wire.detailId = null; });
</script>
@endscript
