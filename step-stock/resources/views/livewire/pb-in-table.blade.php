{{-- Pilihan baris untuk Print/Export disimpan di Alpine (tanpa request ke server): { id: bisaDiexport }.
     wire:poll: tiap 10 detik ambil persetujuan terbaru dari sistem invoice (SIS) selama tab terlihat. --}}
<div wire:poll.10s.visible="segarkan" x-data="{
        sel: {},
        toggle(id, approved, on) { on ? this.sel[id] = approved : delete this.sel[id] },
        get ids() { return Object.keys(this.sel) },
        get exportIds() { return this.ids.filter(id => this.sel[id]) },
    }">
    <style>
        .supplier-pilihan { border-bottom: 1px solid var(--tblr-border-color); }
        .supplier-pilihan:last-child { border-bottom: 0; }
        .supplier-pilihan.dipilih { background: var(--tblr-primary-lt); }
    </style>

    <x-ui.page-header judul="Permintaan Barang (PB)" pretitle="Transaksi In">
        <x-slot:aksi>
            <button type="button" class="btn btn-outline-secondary" :disabled="ids.length !== 1" @click="printPb(ids[0])">
                <i class="fas fa-print me-2"></i> Print PDF
            </button>
            <button type="button" class="btn btn-outline-secondary" :disabled="exportIds.length === 0" @click="exportPb(exportIds)">
                <i class="fas fa-file-excel me-2"></i> Export Excel
                <span class="badge bg-blue text-blue-fg ms-2" x-show="exportIds.length" x-text="exportIds.length" x-cloak></span>
            </button>
            <a href="{{ route('laporan-stok.index') }}" class="btn btn-primary">
                <i class="fas fa-plus me-2"></i> Buat PB
            </a>
        </x-slot:aksi>
    </x-ui.page-header>

    @php
        // Baris di halaman ini yang bisa dipilih (pending & approved bisa dicetak; approved bisa diexport)
        $barisDipilih = $pbIns->getCollection()
            ->filter(fn ($pb) => in_array($pb->status, ['pending', 'approved']))
            ->mapWithKeys(fn ($pb) => [$pb->id => $pb->status === 'approved']);
    @endphp

    <x-ui.tabel-card :paginator="$pbIns">
        <x-slot:toolbar>
            <x-ui.toolbar cari="Cari nomor PB / status / keterangan...">
                <span class="text-secondary small" x-show="ids.length" x-cloak x-text="`${ids.length} PB dipilih`"></span>
            </x-ui.toolbar>
        </x-slot:toolbar>

        <table class="table card-table table-vcenter table-app">
            <thead>
                <tr>
                    <th class="w-1">
                        {{-- key berubah tiap halaman supaya Alpine memasang ulang ekspresi untuk baris yang baru --}}
                        <input type="checkbox" class="form-check-input m-0" title="Pilih semua di halaman ini"
                            wire:key="pb-select-all-{{ md5($barisDipilih->toJson()) }}"
                            x-data="{ baris: @js($barisDipilih) }"
                            :disabled="Object.keys(baris).length === 0"
                            :checked="Object.keys(baris).length > 0 && Object.keys(baris).every(id => id in sel)"
                            @change="Object.entries(baris).forEach(([id, approved]) => toggle(id, approved, $event.target.checked))">
                    </th>
                    <th class="w-1">No</th>
                    <th>Nomor PB</th>
                    <th>Tanggal</th>
                    <th class="text-end">Item</th>
                    <th>Status</th>
                    <th>Keterangan</th>
                    <th class="w-1 text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pbIns as $pb)
                    @php $bisaDipilih = $barisDipilih->has($pb->id); @endphp
                    <tr wire:key="pb-{{ $pb->id }}" :class="{ 'baris-dipilih': '{{ $pb->id }}' in sel }">
                        <td>
                            <input type="checkbox" class="form-check-input m-0"
                                @if ($bisaDipilih)
                                    :checked="'{{ $pb->id }}' in sel"
                                    @change="toggle('{{ $pb->id }}', @js($pb->status === 'approved'), $event.target.checked)"
                                @else
                                    disabled
                                @endif>
                        </td>
                        <td class="text-secondary">{{ $pbIns->firstItem() + $loop->index }}</td>
                        <td class="fw-medium text-nowrap">{{ $pb->nomor_pb }}</td>
                        <td class="text-nowrap">
                            {{ \Carbon\Carbon::parse($pb->tanggal_pengajuan)->translatedFormat('d M Y') }}
                            <div class="small text-secondary">{{ \Carbon\Carbon::parse($pb->tanggal_pengajuan)->format('H:i') }}</div>
                        </td>
                        <td class="col-angka">{{ $pb->details_count }}</td>
                        <td class="text-nowrap"><x-ui.status-badge :status="ucfirst($pb->status)" /></td>
                        <td style="min-width: 220px">
                            {{ $pb->keterangan ?: '-' }}
                            @if ($pb->approved_by && $pb->approved_at)
                                <div class="small text-secondary">
                                    oleh {{ $pb->approvedBy->name ?? 'N/A' }} · {{ \Carbon\Carbon::parse($pb->approved_at)->translatedFormat('d M Y H:i') }}
                                </div>
                            @elseif ($pb->uuid && $pb->approved_at)
                                <div class="small text-secondary">{{ \Carbon\Carbon::parse($pb->approved_at)->translatedFormat('d M Y H:i') }}</div>
                            @endif
                            {{-- PB alur baru: status pengiriman ke sistem invoice --}}
                            @if ($pb->uuid)
                                <div class="mt-1">
                                    @if ($pb->sync_status === 'terkirim')
                                        <span class="badge bg-green-lt" title="Received by SIS"><i class="fas fa-cloud me-1"></i>Sent to SIS</span>
                                    @elseif ($pb->sync_status === 'gagal')
                                        <span class="badge bg-red-lt" title="{{ $pb->sync_error }}"><i class="fas fa-exclamation-triangle me-1"></i>Sync failed, retrying</span>
                                    @else
                                        <span class="badge bg-yellow-lt" title="{{ $pb->sync_error ?: 'Waiting for connection to SIS' }}"><i class="fas fa-clock me-1"></i>Waiting to sync</span>
                                    @endif
                                </div>
                            @endif
                        </td>
                        <td>
                            <div class="btn-list flex-nowrap justify-content-end">
                                <button type="button" class="btn btn-sm btn-icon btn-ghost-secondary" title="Detail"
                                    wire:click="showDetail({{ $pb->id }})" onclick="bukaModalPb('detail')">
                                    <i class="fas fa-eye"></i>
                                </button>
                                {{-- PB alur baru (uuid): approval, revisi & PO dilakukan Manager di sistem invoice --}}
                                @if ($isKepalaGudang && $pb->status === 'pending' && !$pb->uuid)
                                    <button type="button" class="btn btn-sm btn-icon btn-ghost-success" title="Approve"
                                        wire:click="openApprove({{ $pb->id }})" onclick="bukaModalPb('approve')">
                                        <i class="fas fa-check"></i>
                                    </button>
                                @endif
                                @if (!$pb->uuid)
                                    <a href="{{ route('pb-in.edit', $pb->id) }}" class="btn btn-sm btn-icon btn-ghost-primary" title="Edit PB">
                                        <i class="fas fa-pen"></i>
                                    </a>
                                @endif
                                @if ($pb->status === 'approved' && !$pb->uuid)
                                    <button type="button" class="btn btn-sm btn-icon btn-ghost-primary" title="Buat PO" onclick="createPurchaseOrder({{ $pb->id }})">
                                        <i class="fas fa-file-invoice"></i>
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-secondary py-5">
                            {{ $search !== '' ? 'Tidak ada PB yang cocok dengan "' . $search . '"' : 'Belum ada data permintaan barang' }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </x-ui.tabel-card>

    {{-- Modal detail --}}
    <x-ui.modal id="pb_detail_modal" judul="Detail Permintaan Barang" ukuran="xl">
        <div wire:loading.flex wire:target="showDetail" class="justify-content-center py-5">
            <div class="spinner-border text-primary" role="status"></div>
        </div>
        <div wire:loading.remove wire:target="showDetail">
            @if ($detailPb)
                @include('pb-in.show-content', ['pbIn' => $detailPb])
            @endif
        </div>

        <x-slot:footer>
            <button type="button" class="btn" data-bs-dismiss="modal">Tutup</button>
        </x-slot:footer>
    </x-ui.modal>

    {{-- Modal approve: centang = disetujui, tidak dicentang = ditolak --}}
    <x-ui.modal id="pb_approve_modal" judul="Persetujuan Permintaan Barang" ukuran="lg">
        <div wire:loading.flex wire:target="openApprove" class="justify-content-center py-5">
            <div class="spinner-border text-primary" role="status"></div>
        </div>

        @if ($approvePb)
            @php $totalItem = $approvePb->details->count(); @endphp
            <div wire:loading.remove wire:target="openApprove" wire:key="pb-approve-{{ $approvePb->id }}"
                x-data="{ items: $wire.entangle('approvedItems'), total: {{ $totalItem }}, semua: @js($approvePb->details->pluck('id')->map(fn ($id) => (string) $id)) }">
                <div class="alert alert-info">
                    Centang barang yang disetujui. Barang yang tidak dicentang akan ditolak.
                </div>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <div class="detail-label">Nomor PB</div>
                        <div class="detail-nilai">{{ $approvePb->nomor_pb }}</div>
                        <div class="detail-label">Diajukan oleh</div>
                        <div class="detail-nilai">{{ $approvePb->createdBy->name ?? 'N/A' }}</div>
                    </div>
                    <div class="col-md-6">
                        <div class="detail-label">Tanggal Pengajuan</div>
                        <div class="detail-nilai">{{ \Carbon\Carbon::parse($approvePb->tanggal_pengajuan)->translatedFormat('d F Y, H:i') }}</div>
                        <div class="detail-label">Status</div>
                        <div class="detail-nilai"><x-ui.status-badge status="Pending" /></div>
                    </div>
                </div>

                <div class="card">
                    <div class="table-responsive">
                        <table class="table card-table table-vcenter table-app">
                            <thead>
                                <tr>
                                    <th class="w-1">
                                        <input type="checkbox" class="form-check-input m-0" title="Pilih semua"
                                            :checked="items.length === total" @change="items = $event.target.checked ? [...semua] : []">
                                    </th>
                                    <th class="w-1">No</th>
                                    <th>Kode</th>
                                    <th>Nama Barang</th>
                                    <th class="text-end">Jumlah</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($approvePb->details as $detail)
                                    <tr wire:key="pb-approve-item-{{ $detail->id }}" :class="{ 'baris-dipilih': items.includes('{{ $detail->id }}') }">
                                        <td><input type="checkbox" class="form-check-input m-0" value="{{ $detail->id }}" x-model="items"></td>
                                        <td class="text-secondary">{{ $loop->iteration }}</td>
                                        <td class="text-nowrap">{{ $detail->barang->kode ?? '-' }}</td>
                                        <td>{{ $detail->barang->nama_barang ?? '-' }}</td>
                                        <td class="col-angka text-nowrap">{{ $detail->jumlah }} {{ $detail->barang->uom ?? '' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="text-secondary small mt-2" x-text="`${items.length} dari ${total} barang disetujui`"></div>
            </div>
        @endif

        <x-slot:footer>
            <button type="button" class="btn btn-link link-secondary" data-bs-dismiss="modal">Batal</button>
            @if ($approvePb)
                <div class="ms-auto" wire:key="pb-approve-tombol-{{ $approvePb->id }}"
                    x-data="{ get items() { return $wire.approvedItems || [] }, total: {{ $approvePb->details->count() }} }">
                    <button type="button" :class="items.length === 0 ? 'btn btn-danger' : 'btn btn-success'"
                        wire:loading.attr="disabled" wire:target="approve"
                        @click="konfirmasiApprovePb(items.length, total)">
                        <span wire:loading wire:target="approve" class="spinner-border spinner-border-sm me-2"></span>
                        <span x-text="items.length === 0 ? 'Tolak Semua' : (items.length === total ? 'Setujui Semua' : `Setujui ${items.length} Barang`)"></span>
                    </button>
                </div>
            @endif
        </x-slot:footer>
    </x-ui.modal>

    {{-- Modal pilih supplier untuk membuat PO --}}
    <x-ui.modal id="pb_supplier_modal" judul="Pilih Supplier untuk Membuat PO" ukuran="lg">
        <div wire:loading.flex wire:target="openSuppliers" class="justify-content-center py-5">
            <div class="spinner-border text-primary" role="status"></div>
        </div>

        @if ($supplierPb)
            <div wire:loading.remove wire:target="openSuppliers" wire:key="pb-supplier-{{ $supplierPb->id }}" x-data="{ chosen: [] }" id="pb_supplier_isi">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <div class="detail-label">Nomor PB</div>
                        <div class="detail-nilai">{{ $supplierPb->nomor_pb }}</div>
                    </div>
                    <div class="col-md-6">
                        <div class="detail-label">Tanggal</div>
                        <div class="detail-nilai">{{ \Carbon\Carbon::parse($supplierPb->tanggal_pengajuan)->translatedFormat('d F Y') }}</div>
                    </div>
                </div>

                <div class="card">
                    @forelse ($supplierGroups as $group)
                        <div class="supplier-pilihan p-3" :class="{ dipilih: chosen.includes('{{ $group['id'] }}') }">
                            <label class="d-flex align-items-start gap-3 mb-0">
                                <input type="checkbox" class="form-check-input mt-1" value="{{ $group['id'] }}" x-model="chosen">
                                <div class="flex-fill">
                                    <div class="d-flex justify-content-between">
                                        <span class="fw-medium">{{ $group['nama'] }}</span>
                                        <span class="badge bg-blue-lt">{{ $group['items']->count() }} item</span>
                                    </div>
                                    <div class="small text-secondary">Total {{ $group['items']->sum('jumlah') }} qty</div>
                                </div>
                            </label>
                            <a class="small ms-5" data-bs-toggle="collapse" href="#pb_supplier_items_{{ $group['id'] }}" role="button">
                                Lihat detail barang
                            </a>
                            <div class="collapse mt-2 ms-5" id="pb_supplier_items_{{ $group['id'] }}">
                                <table class="table table-sm table-app mb-0">
                                    <thead>
                                        <tr>
                                            <th>Kode</th>
                                            <th>Nama Barang</th>
                                            <th class="text-end">Qty</th>
                                            <th class="text-end">Stok</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($group['items'] as $item)
                                            <tr>
                                                <td class="text-nowrap">{{ $item->barang->kode }}</td>
                                                <td>{{ $item->barang->nama_barang }}</td>
                                                <td class="col-angka">{{ $item->jumlah }}</td>
                                                <td class="col-angka">{{ $item->barang->stok }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @empty
                        <p class="text-secondary text-center py-4 mb-0">Tidak ada barang yang disetujui.</p>
                    @endforelse
                </div>
            </div>
        @endif

        <x-slot:footer>
            <button type="button" class="btn btn-link link-secondary" data-bs-dismiss="modal">Batal</button>
            @if ($supplierPb)
                <button type="button" class="btn btn-primary ms-auto" wire:key="pb-supplier-tombol-{{ $supplierPb->id }}"
                    x-data="{ get chosen() { return Alpine.$data(document.getElementById('pb_supplier_isi'))?.chosen || [] } }"
                    :disabled="chosen.length === 0"
                    @click="window.location.href = `/purchase-order/create?pb_id={{ $supplierPb->id }}&suppliers=${chosen.join(',')}`">
                    Lanjut Buat PO <span x-show="chosen.length" x-text="`(${chosen.length} supplier)`"></span>
                </button>
            @endif
        </x-slot:footer>
    </x-ui.modal>
</div>

@script
<script>
    const modalPb = {
        detail: '#pb_detail_modal',
        approve: '#pb_approve_modal',
        supplier: '#pb_supplier_modal',
    };

    // Modal langsung dibuka saat tombol diklik, tanpa menunggu respon server
    window.bukaModalPb = (modal) => {
        $(modalPb[modal]).modal('show');
    };

    // Data modal tidak perlu di-query ulang setelah ditutup (diset lokal, tanpa request)
    $(modalPb.detail).on('hidden.bs.modal', () => { $wire.detailId = null; });
    $(modalPb.supplier).on('hidden.bs.modal', () => { $wire.supplierPbId = null; });

    $wire.on('pb-modal', ({ modal, action }) => {
        $(modalPb[modal]).modal(action);
    });

    $wire.on('pb-notify', ({ icon, message }) => notifikasi(icon, message));

    // Dipakai tombol "Buat PO" di tabel dan di dalam detail PB
    window.createPurchaseOrder = (id) => {
        $(modalPb.detail).modal('hide');
        bukaModalPb('supplier');
        $wire.openSuppliers(id);
    };

    window.konfirmasiApprovePb = (dipilih, total) => {
        let opsi;
        if (dipilih === 0) {
            opsi = { title: 'Tolak semua barang?', text: `Semua ${total} barang dalam permintaan ini akan ditolak.`, icon: 'warning', confirmButtonText: 'Ya, Tolak Semua', confirmButtonColor: '#d63939' };
        } else if (dipilih === total) {
            opsi = { title: 'Setujui semua barang?', text: `Semua ${dipilih} barang dalam permintaan ini akan disetujui.`, confirmButtonText: 'Ya, Setujui' };
        } else {
            opsi = { title: 'Proses persetujuan?', text: `${dipilih} barang disetujui, ${total - dipilih} barang ditolak.`, confirmButtonText: 'Ya, Proses' };
        }
        konfirmasi(opsi).then((ok) => ok && $wire.approve());
    };

    window.printPb = (id) => {
        window.open(`/pb-in/${id}/print`, '_blank');
    };

    // Unduh Excel tiap PB yang dipilih, diberi jeda supaya tidak diblokir browser
    window.exportPb = (ids) => {
        ids.forEach((id, index) => {
            setTimeout(() => {
                const link = document.createElement('a');
                link.href = `/pb-in/${id}/export`;
                link.style.display = 'none';
                document.body.appendChild(link);
                link.click();
                link.remove();
            }, index * 300);
        });
        setTimeout(() => notifikasi('success', `${ids.length} file Excel sedang diunduh.`), ids.length * 300 + 300);
    };
</script>
@endscript
