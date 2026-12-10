<div>
    <x-ui.page-header judul="History Stok STO" pretitle="History">
        <x-slot:aksi>
            @if ($eventId !== '')
                <a href="{{ route('history-stok.export', ['event_id' => $eventId, 'scan_filter' => $scanFilter]) }}" class="btn btn-success">
                    <i class="fas fa-file-excel me-2"></i> Export Excel
                </a>
            @else
                <button type="button" class="btn btn-success" onclick="notifikasi('warning', 'Pilih Event STO terlebih dahulu.')">
                    <i class="fas fa-file-excel me-2"></i> Export Excel
                </button>
            @endif
        </x-slot:aksi>
    </x-ui.page-header>

    <div class="card mb-3">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-5">
                    <label class="form-label">Event STO</label>
                    <select class="form-select" wire:model.live="eventId">
                        <option value="">-- Pilih Event STO --</option>
                        @foreach ($events as $event)
                            <option value="{{ $event->id }}">{{ $event->nama_event }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-6 col-md">
                    <label class="form-label">Status Scan</label>
                    <select class="form-select" wire:model.live="scanFilter">
                        <option value="all">Semua</option>
                        <option value="sto">STO</option>
                        <option value="no_sto">No STO</option>
                    </select>
                </div>
                <div class="col-sm-6 col-md">
                    <label class="form-label">Selisih</label>
                    <select class="form-select" wire:model.live="discrepancyFilter">
                        <option value="">Semua Selisih</option>
                        <option value="minus">Minus</option>
                        <option value="surplus">Surplus</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    @if ($rows)
        <x-ui.tabel-card :paginator="$rows" target="eventId, scanFilter, discrepancyFilter, search, perPage, gotoPage, nextPage, previousPage">
            <x-slot:toolbar>
                <x-ui.toolbar :semua="true" cari="Cari kode / nama / reason..." />
            </x-slot:toolbar>

            <table class="table card-table table-vcenter table-app">
                <thead>
                    <tr>
                        <th class="w-1">No</th>
                        <th>Kode Barang</th>
                        <th>Nama Barang</th>
                        <th class="text-end">Fixed Stock</th>
                        <th>Reason</th>
                        <th>Waktu Scan</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $snap)
                        <tr wire:key="snap-{{ $snap->id }}">
                            <td class="text-secondary">{{ $rows->firstItem() + $loop->index }}</td>
                            <td class="text-nowrap">{{ $snap->kode_barang }}</td>
                            <td>{{ $snap->nama_barang }}</td>
                            {{-- Fixed stock: stok aktual bila di-STO, stok sistem bila tidak --}}
                            <td class="col-angka fw-medium">{{ $snap->is_scanned ? $snap->stok_aktual : $snap->stok_sistem }}</td>
                            <td>{!! $snap->reason ? '<span class="text-danger">' . e($snap->reason) . '</span>' : '<span class="text-secondary">-</span>' !!}</td>
                            <td class="text-nowrap">{{ $snap->waktu_scan ? $snap->waktu_scan->format('d/m/Y H:i') : '-' }}</td>
                            <td>
                                <span class="badge bg-green-lt">Close</span>
                                @unless ($snap->is_scanned)
                                    <span class="badge bg-secondary-lt">No STO</span>
                                @endunless
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-secondary py-5">Tidak ada data yang sesuai</td></tr>
                    @endforelse
                </tbody>
            </table>
        </x-ui.tabel-card>
    @else
        <div class="card">
            <div class="empty">
                <div class="empty-icon"><i class="fas fa-history fa-2x text-secondary"></i></div>
                <p class="empty-title">Pilih Event STO</p>
                <p class="empty-subtitle text-secondary">Data snapshot stok tampil setelah event STO dipilih.</p>
            </div>
        </div>
    @endif
</div>
