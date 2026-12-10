<div>
    <x-ui.page-header :judul="'Kelola Reject Item — Permintaan #' . $order->id" pretitle="Permintaan Barang">
        <x-slot:aksi>
            <a href="{{ route('orders.index') }}" class="btn" wire:navigate><i class="fas fa-arrow-left me-2"></i> Kembali</a>
        </x-slot:aksi>
    </x-ui.page-header>

    <div class="card mb-3">
        <div class="card-body">
            <div class="row">
                <div class="col-sm-4"><div class="detail-label">Department</div><div class="detail-nilai">{{ $order->department->kode ?? '-' }}</div></div>
                <div class="col-sm-4"><div class="detail-label">Requester</div><div class="detail-nilai">{{ $order->requester->name ?? $order->requester_name ?? '-' }}</div></div>
                <div class="col-sm-4"><div class="detail-label">Status</div><div class="detail-nilai"><x-ui.status-badge :status="$order->status" /></div></div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Item yang Disetujui Kepala Gudang</h3>
        </div>
        <div class="card-body border-bottom small text-secondary py-2">
            <i class="fas fa-info-circle me-1"></i>
            Centang <b>Reject</b> untuk menolak item, atau ubah <b>Qty</b> (tetap disetujui). Item yang di-reject atau qty 0 wajib diberi alasan.
            Kelebihan stok terpesan & budget otomatis dikembalikan.
        </div>
        <div class="table-responsive">
            <table class="table card-table table-vcenter table-app">
                <thead>
                    <tr>
                        <th class="w-1">Reject</th>
                        <th>Barang</th>
                        <th class="text-end">Stok</th>
                        <th class="text-end">Qty</th>
                        <th style="width: 110px">Qty Baru</th>
                        <th style="min-width: 220px">Alasan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($order->orderItems as $item)
                        @php $b = $baris[$item->id] ?? null; @endphp
                        @continue(!$b)
                        <tr wire:key="rj-{{ $item->id }}" class="{{ $b['reject'] ? 'baris-dipilih' : '' }}">
                            <td><input type="checkbox" class="form-check-input m-0" wire:model.live="baris.{{ $item->id }}.reject"></td>
                            <td>
                                <div class="fw-medium">{{ $item->barang->nama_barang ?? '-' }}</div>
                                <div class="small text-secondary">{{ $item->barang->kode ?? '-' }}{{ $item->keterangan ? ' · ' . $item->keterangan : '' }}</div>
                            </td>
                            <td class="col-angka"><span class="badge {{ ($item->barang->stok ?? 0) <= 0 ? 'bg-red-lt' : 'bg-green-lt' }}">{{ $item->barang->stok ?? 0 }}</span></td>
                            <td class="col-angka">{{ $item->quantity }}</td>
                            <td>
                                <input type="number" min="0" max="{{ $item->quantity }}" class="form-control form-control-sm" wire:model.live.debounce.300ms="baris.{{ $item->id }}.qty" @disabled($b['reject'])>
                            </td>
                            <td>
                                @if ($b['reject'] || (int) $b['qty'] === 0 || (int) $b['qty'] !== (int) $item->quantity)
                                    <select class="form-select form-select-sm" wire:model.live="baris.{{ $item->id }}.alasan">
                                        <option value="">Pilih alasan...</option>
                                        @foreach (\App\Livewire\OrderRejectForm::ALASAN as $a)
                                            <option value="{{ $a }}">{{ $a }}</option>
                                        @endforeach
                                        <option value="Lainnya">Lainnya (ketik manual)</option>
                                    </select>
                                    @if ($b['alasan'] === 'Lainnya')
                                        <input type="text" maxlength="255" class="form-control form-control-sm mt-1" placeholder="Tulis alasan" wire:model="baris.{{ $item->id }}.alasanLain">
                                    @endif
                                @else
                                    <span class="text-secondary small">-</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="card-footer d-flex flex-wrap gap-2">
            <a href="{{ route('orders.scan', $order->id) }}" class="btn btn-outline-primary ms-auto"><i class="fas fa-barcode me-2"></i> Lanjut Scan</a>
            <button type="button" class="btn btn-danger" wire:loading.attr="disabled" wire:target="simpan"
                x-on:click="konfirmasi({ title: 'Proses perubahan item?', text: 'Item yang di-reject / dikurangi tidak bisa dikembalikan.', icon: 'warning', confirmButtonText: 'Ya, Proses' }).then(ok => ok && $wire.simpan())">
                <span wire:loading wire:target="simpan" class="spinner-border spinner-border-sm me-2"></span>Proses Item
            </button>
        </div>
    </div>
</div>

@script
<script>
    $wire.on('reject-notify', ({ icon, pesan }) => notifikasi(icon, pesan));
</script>
@endscript
