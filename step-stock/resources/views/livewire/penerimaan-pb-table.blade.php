<div>
    <x-ui.page-header judul="Barang Masuk" pretitle="Transaksi In">
        <x-slot:aksi>
            <a href="{{ route('barang-masuk.create') }}" class="btn btn-primary" wire:navigate>
                <i class="fas fa-plus me-2"></i> Tambah
            </a>
        </x-slot:aksi>
    </x-ui.page-header>

    <x-ui.tabel-card :paginator="$dateGroups" target="search, perPage, gotoPage, nextPage, previousPage">
        <x-slot:toolbar>
            <x-ui.toolbar :semua="true" cari="Cari tanggal, PB, PO, barang..." />
        </x-slot:toolbar>

        {{-- Desktop: 1 baris = 1 hari --}}
        <table class="table card-table table-vcenter table-app d-none d-md-table">
            <thead>
                <tr>
                    <th class="w-1">No</th>
                    <th>Tanggal Terima</th>
                    <th class="text-center">Transaksi</th>
                    <th>No PB</th>
                    <th class="text-center">Total Qty</th>
                    <th>Input Oleh</th>
                    <th class="w-1 text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($dateGroups as $group)
                    <tr wire:key="penerimaan-date-{{ $group->date_group }}">
                        <td class="text-secondary">{{ $dateGroups->firstItem() + $loop->index }}</td>
                        <td class="fw-medium text-nowrap">{{ \Carbon\Carbon::parse($group->date_group)->translatedFormat('d F Y') }}</td>
                        <td class="text-center">{{ $group->penerimaan_count }}</td>
                        <td><div class="sel-potong" title="{{ $group->nomor_pb_list }}">{{ $group->nomor_pb_list ?: '-' }}</div></td>
                        <td class="text-center">{{ $group->total_quantity }}</td>
                        <td><div class="sel-potong" title="{{ $group->user_names }}">{{ $group->user_names }}</div></td>
                        <td>
                            <div class="btn-list flex-nowrap justify-content-end">
                                <button type="button" class="btn btn-sm btn-icon btn-ghost-secondary" title="Detail"
                                    wire:click="showDate('{{ $group->date_group }}')" onclick="bukaModalPenerimaan('detail')">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-secondary py-5">{{ trim($search) !== '' ? 'Tidak ada data yang cocok' : 'Belum ada data barang masuk' }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        {{-- Mobile: daftar --}}
        <div class="list-group list-group-flush d-md-none">
            @forelse ($dateGroups as $group)
                <a href="javascript:void(0)" class="list-group-item list-group-item-action" wire:key="penerimaan-card-{{ $group->date_group }}"
                    wire:click="showDate('{{ $group->date_group }}')" onclick="bukaModalPenerimaan('detail')">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-medium">{{ \Carbon\Carbon::parse($group->date_group)->translatedFormat('d F Y') }}</span>
                        <span class="badge bg-blue-lt">{{ $group->penerimaan_count }} transaksi</span>
                    </div>
                    <div class="small text-secondary mt-1">PB {{ $group->nomor_pb_list ? Str::limit($group->nomor_pb_list, 40) : '-' }}</div>
                    <div class="small text-secondary">{{ $group->total_quantity }} qty · {{ Str::limit($group->user_names, 30) }}</div>
                </a>
            @empty
                <div class="list-group-item text-center text-secondary py-5">{{ trim($search) !== '' ? 'Tidak ada data yang cocok' : 'Belum ada data barang masuk' }}</div>
            @endforelse
        </div>
    </x-ui.tabel-card>

    {{-- Modal detail penerimaan per tanggal --}}
    <x-ui.modal id="penerimaan_detail_modal" :judul="'Barang Masuk ' . ($detailDate ? \Carbon\Carbon::parse($detailDate)->translatedFormat('d F Y') : '')" ukuran="lg">
        <div wire:loading.flex wire:target="showDate" class="justify-content-center py-5">
            <div class="spinner-border text-primary" role="status"></div>
        </div>
        <div wire:loading.remove wire:target="showDate">
            @forelse ($penerimaanTanggal as $bm)
                @php
                    $pb = $pbTanggal[$bm->pb_in_id] ?? null;
                    $detailPb = $pb ? $pb->details->keyBy('barang_id') : collect();
                    $noPo = $bm->items->map(fn ($it) => $detailPb[$it->barang_id]->no_po ?? null)->filter()->unique()->implode(', ');
                @endphp
                <div class="card mb-3" wire:key="penerimaan-trx-{{ $bm->id }}">
                    <div class="card-header">
                        <div>
                            <h3 class="card-title">{{ $pb ? (Str::startsWith(strtoupper($pb->nomor_pb), 'PB') ? $pb->nomor_pb : 'PB ' . $pb->nomor_pb) : 'Tanpa PB' }} · {{ $bm->created_at->format('H:i') }}</h3>
                            <div class="small text-secondary">{{ $pb ? 'No PO ' . ($noPo ?: '-') . ' · ' : '' }}Input oleh {{ $bm->user->name ?? '-' }}</div>
                        </div>
                        <div class="card-actions d-flex align-items-center gap-2">
                            <span class="badge bg-secondary-lt">{{ $bm->items->count() }} item</span>
                            <span class="badge bg-blue-lt">{{ $bm->items->sum('quantity') }} qty</span>
                            <button type="button" class="btn btn-sm btn-icon btn-ghost-primary" title="Edit"
                                wire:click="openEdit({{ $bm->id }})" onclick="bukaModalPenerimaan('edit')">
                                <i class="fas fa-pen"></i>
                            </button>
                            <button type="button" class="btn btn-sm btn-icon btn-ghost-danger" title="Hapus penerimaan"
                                wire:loading.attr="disabled" wire:target="hapusPenerimaan"
                                onclick="hapusPenerimaan({{ $bm->id }}, @js($pb->nomor_pb ?? null))">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table card-table table-vcenter table-app">
                            <thead>
                                <tr>
                                    <th class="w-1">No</th>
                                    <th>Kode</th>
                                    <th>Nama Barang</th>
                                    <th class="text-end">Qty Order</th>
                                    <th class="text-end">Qty Diterima</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($bm->items as $item)
                                    <tr>
                                        <td class="text-secondary">{{ $loop->iteration }}</td>
                                        <td class="text-nowrap">{{ $item->barang->kode ?? '-' }}</td>
                                        <td>{{ $item->barang->nama_barang ?? '-' }}</td>
                                        <td class="col-angka text-nowrap">{{ $detailPb[$item->barang_id]->jumlah ?? '-' }}</td>
                                        <td class="col-angka text-nowrap">{{ $item->quantity }} {{ $item->barang->uom ?? '' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @empty
                <div class="text-center text-secondary py-5">Tidak ada penerimaan PB pada tanggal ini.</div>
            @endforelse
        </div>

        <x-slot:footer>
            <button type="button" class="btn" data-bs-dismiss="modal">Tutup</button>
        </x-slot:footer>
    </x-ui.modal>

    {{-- Modal edit penerimaan (di atas modal detail) --}}
    <x-ui.modal id="penerimaan_edit_modal" judul="Edit Barang Masuk" ukuran="full">
        <div wire:loading.flex wire:target="openEdit" class="justify-content-center py-5">
            <div class="spinner-border text-primary" role="status"></div>
        </div>

        @if ($editBm)
            <div wire:loading.remove wire:target="openEdit">
                <div class="row mb-2">
                    <div class="col-md-4">
                        <div class="detail-label">No PB</div>
                        <div class="detail-nilai">{{ $editPb->nomor_pb ?? '-' }}</div>
                    </div>
                    <div class="col-md-4">
                        <div class="detail-label">No PO</div>
                        <div class="detail-nilai">{{ ($editPb ? $editPb->details->pluck('no_po')->filter()->unique()->implode(', ') : '') ?: '-' }}</div>
                    </div>
                    <div class="col-md-4">
                        <div class="detail-label">Tanggal</div>
                        <div class="detail-nilai">{{ \Carbon\Carbon::parse($editBm->tanggal_masuk)->translatedFormat('d M Y') }}</div>
                    </div>
                </div>

                <div class="card">
                    <div class="table-responsive">
                        <table class="table card-table table-vcenter table-app">
                            <thead>
                                <tr>
                                    <th class="w-1">No</th>
                                    <th>Barang</th>
                                    <th class="text-end">Qty Order</th>
                                    <th style="width: 120px">Qty Diterima</th>
                                    <th>UOM</th>
                                    <th class="w-1"></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($editItems as $i => $item)
                                    @php $barang = $editBarangs[$item['barang_id']] ?? null; @endphp
                                    <tr wire:key="penerimaan-item-{{ $item['id'] }}-{{ $editNonce }}" x-data="{ barangId: {{ (int) $item['barang_id'] }}, uomAwal: @js($barang->uom ?? '-') }">
                                        <td class="text-secondary">{{ $loop->iteration }}</td>
                                        <td style="min-width: 280px">
                                            {{-- Select2 dikelola jQuery, jangan disentuh Livewire --}}
                                            <div wire:ignore>
                                                <select class="form-select form-select-sm select2-kecil" style="width:100%"
                                                    x-init="pasangSelectBarang($el, {{ $item['id'] }}, barangId, (id) => barangId = id)">
                                                    @if ($barang)
                                                        <option value="{{ $barang->id }}" selected>[{{ $barang->kode }}] {{ $barang->nama_barang }} ({{ $barang->uom }})</option>
                                                    @endif
                                                </select>
                                            </div>
                                        </td>
                                        <td class="col-angka">{{ $qtyOrderMap[$item['barang_id']] ?? '-' }}</td>
                                        <td>
                                            <input type="number" class="form-control form-control-sm text-center" min="1" wire:model="editItems.{{ $i }}.quantity">
                                        </td>
                                        <td x-text="uomBarang(barangId) ?? uomAwal">{{ $barang->uom ?? '-' }}</td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-icon btn-ghost-danger" title="Hapus item"
                                                wire:loading.attr="disabled" wire:target="deleteItem"
                                                onclick="hapusItemPenerimaan({{ $item['id'] }}, {{ count($editItems) }})">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif

        <x-slot:footer>
            <button type="button" class="btn btn-link link-secondary" data-bs-dismiss="modal">Batal</button>
            <button type="button" class="btn btn-primary ms-auto" wire:click="saveEdit" wire:loading.attr="disabled" wire:target="saveEdit, openEdit, deleteItem">
                <span wire:loading wire:target="saveEdit" class="spinner-border spinner-border-sm me-2"></span>
                Simpan Perubahan
            </button>
        </x-slot:footer>
    </x-ui.modal>
</div>

@script
<script>
    const modalPenerimaan = {
        detail: '#penerimaan_detail_modal',
        edit: '#penerimaan_edit_modal',
    };

    // Daftar semua barang diambil sekali per kunjungan halaman, dipakai bersama semua dropdown
    let daftarBarang = null;
    let uomMap = {};
    const ambilDaftarBarang = () => {
        daftarBarang ??= $wire.barangOptions().then((opsi) => {
            opsi.forEach((b) => uomMap[b.id] = b.uom);
            return opsi;
        });
        return daftarBarang;
    };

    window.uomBarang = (id) => uomMap[id];

    // Modal langsung dibuka saat tombol diklik, tanpa menunggu respon server
    window.bukaModalPenerimaan = (modal) => {
        if (modal === 'edit') ambilDaftarBarang();
        $(modalPenerimaan[modal]).modal('show');
    };

    window.pasangSelectBarang = (el, itemId, barangId, onChange) => {
        ambilDaftarBarang().then((opsi) => {
            $(el).empty().select2({
                data: opsi,
                dropdownParent: $(modalPenerimaan.edit),
                placeholder: '-- Pilih Barang --',
                width: '100%'
            }).val(barangId).trigger('change');

            $(el).on('select2:select', () => {
                const id = parseInt($(el).val());
                const idx = $wire.editItems.findIndex((it) => it.id == itemId);
                if (idx >= 0) {
                    $wire.set(`editItems.${idx}.barang_id`, id, false);
                }
                onChange(id);
            });
        });
    };

    $(modalPenerimaan.detail).on('hidden.bs.modal', () => { $wire.detailDate = null; });
    $(modalPenerimaan.edit).on('hidden.bs.modal', () => {
        $wire.editId = null;
        // Modal detail masih terbuka di belakang: kembalikan scroll body milik modal
        if ($(modalPenerimaan.detail).hasClass('show')) $('body').addClass('modal-open');
    });

    $wire.on('penerimaan-modal', ({ modal, action }) => {
        $(modalPenerimaan[modal]).modal(action);
    });

    $wire.on('penerimaan-notify', ({ icon, title, message }) => notifikasi(icon, message, title));

    window.hapusItemPenerimaan = (itemId, jumlahItem) => {
        const pesan = jumlahItem <= 1
            ? 'Ini item terakhir, jadi seluruh penerimaan ikut dihapus. Stok dan qty diterima PB dikurangi, status PB dihitung ulang.'
            : 'Stok barang dan qty diterima PB dikurangi sesuai qty item ini, status PB dihitung ulang.';
        konfirmasiHapus('Hapus item ini?', pesan)
            .then((ok) => ok && $wire.deleteItem(itemId));
    };

    // Batalkan penerimaan salah input: PB kembali open/partial
    window.hapusPenerimaan = (id, nomorPb) => {
        const judul = nomorPb ? 'Hapus penerimaan PB ' + nomorPb + '?' : 'Hapus transaksi barang masuk ini?';
        const pesan = nomorPb
            ? 'Semua item di penerimaan ini dihapus. Stok dan qty diterima PB dikurangi, status PB kembali open/partial.'
            : 'Semua item di transaksi ini dihapus dan stok barang dikurangi.';
        konfirmasiHapus(judul, pesan)
            .then((ok) => ok && $wire.hapusPenerimaan(id));
    };
</script>
@endscript
