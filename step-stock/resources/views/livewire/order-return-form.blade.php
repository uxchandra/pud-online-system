<div>
    <x-ui.page-header :judul="'Return Barang — Permintaan #' . $order->id" pretitle="Permintaan Barang">
        <x-slot:aksi>
            <a href="{{ $dari === 'history' ? route('history-orders.index') : route('orders.index') }}" class="btn" wire:navigate><i class="fas fa-arrow-left me-2"></i> Kembali</a>
        </x-slot:aksi>
    </x-ui.page-header>

    <div class="card mb-3">
        <div class="card-body">
            <div class="row">
                <div class="col-sm-4"><div class="detail-label">Department</div><div class="detail-nilai">{{ $order->department->kode ?? '-' }}</div></div>
                <div class="col-sm-4"><div class="detail-label">Requester</div><div class="detail-nilai">{{ $order->requester->name ?? '-' }}</div></div>
                <div class="col-sm-4"><div class="detail-label">Status</div><div class="detail-nilai"><x-ui.status-badge :status="$order->status" /></div></div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Pilih Barang yang Di-return</h3>
        </div>
        <div class="card-body border-bottom small text-secondary py-2">
            <i class="fas fa-info-circle me-1"></i>
            Barang kembali ke stok, kecuali alasan <b>Rusak/cacat</b> (masuk data Barang NG). Budget departemen dikembalikan sesuai nilai barang,
            dan dipotong lagi bila ada barang pengganti (tukar).
        </div>
        <div class="table-responsive">
            <table class="table card-table table-vcenter table-app">
                <thead>
                    <tr>
                        <th class="w-1"></th>
                        <th>Barang</th>
                        <th class="text-end">Qty Keluar</th>
                        <th style="width: 110px">Qty Return</th>
                        <th style="min-width: 200px">Alasan</th>
                        <th style="min-width: 200px">Tukar dengan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($items as $item)
                        @php $b = $baris[$item->id] ?? null; @endphp
                        @continue(!$b)
                        <tr wire:key="rt-{{ $item->id }}" class="{{ $b['pilih'] ? 'baris-dipilih' : '' }}">
                            <td><input type="checkbox" class="form-check-input m-0" wire:model.live="baris.{{ $item->id }}.pilih"></td>
                            <td>
                                <div class="fw-medium">{{ $item->barang->nama_barang ?? '-' }}</div>
                                <div class="small text-secondary">{{ $item->barang->kode ?? '-' }}</div>
                            </td>
                            <td class="col-angka">{{ $item->quantity }} {{ $item->barang->uom }}</td>
                            <td><input type="number" min="1" max="{{ $item->quantity }}" class="form-control form-control-sm" wire:model="baris.{{ $item->id }}.qty" @disabled(!$b['pilih'])></td>
                            <td>
                                @if ($b['pilih'])
                                    <select class="form-select form-select-sm" wire:model.live="baris.{{ $item->id }}.alasan">
                                        <option value="">Pilih alasan...</option>
                                        @foreach (\App\Livewire\OrderReturnForm::ALASAN as $a)
                                            <option value="{{ $a }}">{{ $a }}</option>
                                        @endforeach
                                        <option value="Lainnya">Lainnya (ketik manual)</option>
                                    </select>
                                    @if ($b['alasan'] === 'Lainnya')
                                        <input type="text" maxlength="200" class="form-control form-control-sm mt-1" placeholder="Tulis alasan" wire:model="baris.{{ $item->id }}.alasanLain">
                                    @endif
                                @else
                                    <span class="text-secondary small">-</span>
                                @endif
                            </td>
                            <td>
                                @if ($b['tukarId'])
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="badge bg-azure-lt text-wrap text-start">{{ $b['tukarNama'] }} × {{ $b['tukarQty'] }}</span>
                                        <button type="button" class="btn btn-sm btn-icon btn-ghost-danger" title="Batal tukar" wire:click="hapusTukar({{ $item->id }})"><i class="fas fa-times"></i></button>
                                    </div>
                                @elseif ($b['pilih'])
                                    <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="bukaTukar({{ $item->id }})" onclick="$('#tukar_modal').modal('show')">
                                        <i class="fas fa-exchange-alt me-1"></i> Tukar
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-secondary py-5">Tidak ada barang yang dapat di-return dari permintaan ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer d-flex">
            <button type="button" class="btn btn-danger ms-auto" wire:loading.attr="disabled" wire:target="simpan"
                x-on:click="konfirmasi({ title: 'Proses return?', text: 'Stok, budget, dan data barang keluar akan disesuaikan.', icon: 'warning', confirmButtonText: 'Ya, Proses Return' }).then(ok => ok && $wire.simpan())">
                <span wire:loading wire:target="simpan" class="spinner-border spinner-border-sm me-2"></span>
                <i wire:loading.remove wire:target="simpan" class="fas fa-undo me-2"></i>Proses Return
            </button>
        </div>
    </div>

    <x-ui.modal id="tukar_modal" judul="Pilih Barang Pengganti">
        <label class="form-label">Qty pengganti</label>
        <input type="number" min="1" class="form-control mb-3" wire:model="tukarQty">
        <label class="form-label">Barang</label>
        <div wire:ignore>
            <select id="tukar_cari" class="form-select" style="width: 100%"></select>
        </div>
        <div class="form-hint">Hanya barang yang masih ada stok.</div>
        <x-slot:footer>
            <button type="button" class="btn" data-bs-dismiss="modal">Batal</button>
        </x-slot:footer>
    </x-ui.modal>
</div>

@script
<script>
    const cari = $('#tukar_cari');
    cari.select2({
        width: '100%',
        dropdownParent: $('#tukar_modal'),
        placeholder: 'Ketik nama atau kode barang...',
        language: { noResults: () => 'Barang tidak ditemukan', searching: () => 'Mencari...' },
        ajax: {
            delay: 250,
            transport: (params, sukses, gagal) => $wire.cariBarang(params.data.term || '').then((hasil) => sukses({ results: hasil })).catch(gagal),
            processResults: (data) => data
        }
    }).on('select2:select', (e) => {
        $wire.pilihTukar(e.params.data.id);
        cari.val(null).trigger('change');
    });

    $wire.on('return-tukar-dipilih', () => $('#tukar_modal').modal('hide'));
    $wire.on('return-notify', ({ icon, pesan }) => notifikasi(icon, pesan));
</script>
@endscript
