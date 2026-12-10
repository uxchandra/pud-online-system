@php
    $ikonUrut = fn ($field) => $sortField === $field ? '<i class="fas fa-sort-' . ($sortDir === 'asc' ? 'up' : 'down') . ' ms-1"></i>' : '';
    $paramExport = array_filter(['event_id' => $eventId, 'discrepancy_filter' => $selisihFilter]);
@endphp

<div>
    <x-ui.page-header judul="Data STO Items" pretitle="STO">
        <x-slot:aksi>
            <div class="dropdown">
                <button type="button" class="btn btn-success dropdown-toggle" data-bs-toggle="dropdown">
                    <i class="fas fa-file-excel me-2"></i> Export
                </button>
                <div class="dropdown-menu dropdown-menu-end">
                    <a class="dropdown-item" href="{{ route('sto-items.export', $paramExport) }}">
                        <i class="fas fa-file-excel me-2 text-secondary"></i> Semua Data (sesuai filter)
                    </a>
                    <a class="dropdown-item" href="{{ route('sto-items.export-summary', array_filter(['event_id' => $eventId])) }}">
                        <i class="fas fa-file-export me-2 text-secondary"></i> Summary (hanya yang selisih)
                    </a>
                </div>
            </div>
        </x-slot:aksi>
    </x-ui.page-header>

    <div class="row row-cards mb-3">
        <div class="col-6 col-lg-3">
            <x-ui.stat judul="Item Discan" :nilai="$ringkasan->total ?? 0" ikon="fas fa-barcode" warna="primary" />
        </div>
        <div class="col-6 col-lg-3">
            <x-ui.stat judul="Sesuai" :nilai="$ringkasan->sesuai ?? 0" ikon="fas fa-check" warna="green" />
        </div>
        <div class="col-6 col-lg-3">
            <x-ui.stat judul="Minus" :nilai="$ringkasan->minus ?? 0" ikon="fas fa-arrow-down" warna="red">
                @if (($ringkasan->tanpa_reason ?? 0) > 0)
                    <span class="text-danger">{{ $ringkasan->tanpa_reason }} belum ada reason</span>
                @endif
            </x-ui.stat>
        </div>
        <div class="col-6 col-lg-3">
            <x-ui.stat judul="Surplus" :nilai="$ringkasan->surplus ?? 0" ikon="fas fa-arrow-up" warna="azure" />
        </div>
    </div>

    <x-ui.tabel-card :paginator="$items" target="eventId, selisihFilter, search, perPage, sortBy, gotoPage, nextPage, previousPage, hapus">
        <x-slot:toolbar>
            <x-ui.toolbar :opsi="[25, 50, 100]" :semua="true" cari="Cari kode / nama / reason...">
                <select class="form-select form-select-sm w-auto" wire:model.live="eventId">
                    <option value="">Event Aktif</option>
                    @foreach ($events as $ev)
                        <option value="{{ $ev->id }}">{{ $ev->nama_event }}{{ $ev->status === 'active' ? ' (active)' : '' }}</option>
                    @endforeach
                </select>
                <select class="form-select form-select-sm w-auto" wire:model.live="selisihFilter">
                    <option value="">Semua Selisih</option>
                    <option value="sesuai">Sesuai</option>
                    <option value="kurang">Minus</option>
                    <option value="lebih">Surplus</option>
                </select>
            </x-ui.toolbar>
        </x-slot:toolbar>

        <table class="table card-table table-vcenter table-app">
            <thead>
                <tr>
                    <th class="w-1">No</th>
                    <th class="bisa-urut" wire:click="sortBy('nama')">Barang {!! $ikonUrut('nama') !!}</th>
                    <th class="text-end">Aktual</th>
                    <th class="text-end">Sistem</th>
                    <th class="bisa-urut text-end" wire:click="sortBy('selisih')">Selisih {!! $ikonUrut('selisih') !!}</th>
                    <th class="bisa-urut" wire:click="sortBy('waktu')">Waktu Scan {!! $ikonUrut('waktu') !!}</th>
                    <th>Reason</th>
                    <th>Status</th>
                    <th class="w-1"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $item)
                    <tr wire:key="sti-{{ $item->id }}">
                        <td class="text-secondary">{{ $items->firstItem() + $loop->index }}</td>
                        <td style="min-width: 220px">
                            <div class="fw-medium">{{ $item->nama_barang }}</div>
                            <div class="small text-secondary">{{ $item->kode_barang }}</div>
                        </td>
                        <td class="col-angka fw-bold">{{ $item->stok_aktual }}</td>
                        <td class="col-angka text-secondary">{{ $item->stok_sistem }}</td>
                        <td class="col-angka fw-medium {{ $item->selisih < 0 ? 'text-danger' : ($item->selisih > 0 ? 'text-azure' : 'text-success') }}">
                            {{ $item->selisih > 0 ? '+' : '' }}{{ $item->selisih }}
                        </td>
                        <td class="text-nowrap">
                            {{ ($item->waktu_scan ?? $item->created_at)->format('d/m/Y H:i') }}
                            <div class="small text-secondary">{{ $item->scannedByUser->name ?? '-' }}</div>
                        </td>
                        <td>
                            @if ($item->reason)
                                {{ $item->reason }}
                            @elseif ($item->selisih < 0)
                                <span class="badge bg-red-lt">Belum ada reason</span>
                            @else
                                <span class="text-secondary">-</span>
                            @endif
                        </td>
                        <td><span class="badge {{ $item->status === 'open' ? 'bg-blue-lt' : 'bg-green-lt' }} text-capitalize">{{ $item->status }}</span></td>
                        <td>
                            @if ($item->status !== 'close')
                                <div class="btn-list flex-nowrap justify-content-end">
                                    <button type="button" class="btn btn-sm btn-icon btn-ghost-primary" title="Edit"
                                        wire:click="edit({{ $item->id }})" onclick="$('#sto_item_modal').modal('show')">
                                        <i class="fas fa-pen"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-icon btn-ghost-danger" title="Hapus"
                                        x-on:click="konfirmasiHapus('Hapus data scan?', @js($item->nama_barang . ' akan dihapus dari hasil STO.')).then(ok => ok && $wire.hapus({{ $item->id }}))">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-center text-secondary py-5">Tidak ada data yang sesuai</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-ui.tabel-card>

    <x-ui.modal id="sto_item_modal" judul="Edit Data STO" submit="simpan">
        <div wire:loading.flex wire:target="edit" class="justify-content-center py-5">
            <div class="spinner-border text-primary" role="status"></div>
        </div>

        @if ($itemEdit)
            {{-- Pratinjau selisih dihitung di browser saat stok aktual diketik --}}
            <div wire:loading.remove wire:target="edit" x-data="{ sistem: {{ (int) $itemEdit->stok_sistem }} }">
                <div class="row">
                    <div class="col-sm-6">
                        <div class="detail-label">Barang</div>
                        <div class="detail-nilai">{{ $itemEdit->barang->nama_barang ?? '-' }}
                            <div class="small text-secondary">{{ $itemEdit->barang->kode ?? '-' }}{{ $itemEdit->barang?->size ? ' · Size ' . $itemEdit->barang->size : '' }}</div>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="detail-label">Event</div>
                        <div class="detail-nilai">{{ $itemEdit->stoEvent->nama_event ?? '-' }}</div>
                    </div>
                    <div class="col-6">
                        <div class="detail-label">Stok Sistem</div>
                        <div class="detail-nilai">{{ $itemEdit->stok_sistem }}</div>
                    </div>
                    <div class="col-6">
                        <div class="detail-label">Selisih Baru</div>
                        <div class="detail-nilai fw-bold" x-data="{ get s() { return (parseInt($wire.stok_aktual) || 0) - sistem } }"
                            :class="s < 0 ? 'text-danger' : (s > 0 ? 'text-azure' : 'text-success')" x-text="(s > 0 ? '+' : '') + s"></div>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label required">Stok Aktual</label>
                    <input type="number" min="0" class="form-control @error('stok_aktual') is-invalid @enderror" wire:model="stok_aktual">
                    @error('stok_aktual') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="mb-3">
                    <label class="form-label">Reason</label>
                    <textarea class="form-control @error('reason') is-invalid @enderror" rows="2" wire:model="reason" placeholder="Wajib diisi bila selisih minus (syarat reset stok)"></textarea>
                    @error('reason') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label class="form-label">Catatan</label>
                    <textarea class="form-control" rows="2" wire:model="catatan" placeholder="Opsional"></textarea>
                </div>
            </div>
        @endif

        <x-slot:footer>
            <button type="button" class="btn" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="simpan">
                <span wire:loading wire:target="simpan" class="spinner-border spinner-border-sm me-2"></span>Simpan
            </button>
        </x-slot:footer>
    </x-ui.modal>
</div>

@script
<script>
    $wire.on('sto-item-tersimpan', ({ pesan }) => {
        $('#sto_item_modal').modal('hide');
        notifikasi('success', pesan);
    });
    $wire.on('sto-item-notify', ({ icon, pesan }) => {
        if (icon === 'error') $('#sto_item_modal').modal('hide');
        notifikasi(icon, pesan);
    });
</script>
@endscript
