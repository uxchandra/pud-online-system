<div>
    {{-- Tombol Tambah untuk PC sudah pindah ke menu Barang Masuk baru (/penerimaan-pb); handheld scanner tetap di sini --}}
    <x-ui.page-header judul="Barang Masuk (Lama)" pretitle="Transaksi In">
        @if ($isScanner)
            <x-slot:aksi>
                <a href="{{ route('barang-masuk.create') }}" class="btn btn-primary">
                    <i class="fas fa-plus me-2"></i> Tambah
                </a>
            </x-slot:aksi>
        @endif
    </x-ui.page-header>

    <x-ui.tabel-card :paginator="$dateGroups">
        <x-slot:toolbar>
            <x-ui.toolbar cari="Cari tanggal (mis. 12 Mei 2024)..." />
        </x-slot:toolbar>

        {{-- Desktop: tabel --}}
        <table class="table card-table table-vcenter table-app d-none d-md-table">
            <thead>
                <tr>
                    <th class="w-1">No</th>
                    <th>Tanggal</th>
                    <th class="text-end">Transaksi</th>
                    <th class="text-end">Jenis Barang</th>
                    <th class="text-end">Total Qty</th>
                    <th>Input Oleh</th>
                    <th class="w-1 text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($dateGroups as $group)
                    <tr wire:key="bm-date-{{ $group->date_group }}">
                        <td class="text-secondary">{{ $dateGroups->firstItem() + $loop->index }}</td>
                        <td class="fw-medium text-nowrap">{{ \Carbon\Carbon::parse($group->date_group)->translatedFormat('d F Y') }}</td>
                        <td class="col-angka">{{ $group->transaction_count }}</td>
                        <td class="col-angka">{{ $group->total_items_count }}</td>
                        <td class="col-angka">{{ $group->total_quantity }}</td>
                        <td><div class="sel-potong" title="{{ $group->user_names }}">{{ $group->user_names }}</div></td>
                        <td>
                            <div class="btn-list flex-nowrap justify-content-end">
                                <button type="button" class="btn btn-sm btn-icon btn-ghost-secondary" title="Detail"
                                    wire:click="showDate('{{ $group->date_group }}')" onclick="bukaModalBm('detail')">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-secondary py-5">
                            {{ trim($search) !== '' ? 'Tidak ada data untuk pencarian "' . $search . '"' : 'Belum ada data barang masuk' }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        {{-- Mobile: daftar (dipakai admin scanner) --}}
        <div class="list-group list-group-flush d-md-none">
            @forelse ($dateGroups as $group)
                <a href="javascript:void(0)" class="list-group-item list-group-item-action" wire:key="bm-card-{{ $group->date_group }}"
                    wire:click="showDate('{{ $group->date_group }}')" onclick="bukaModalBm('detail')">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-medium">{{ \Carbon\Carbon::parse($group->date_group)->translatedFormat('d F Y') }}</span>
                        <span class="badge bg-blue-lt">{{ $group->transaction_count }} transaksi</span>
                    </div>
                    <div class="small text-secondary mt-1">
                        {{ $group->total_items_count }} jenis barang · {{ $group->total_quantity }} qty · {{ $group->first_time }}–{{ $group->last_time }}
                    </div>
                    <div class="small text-secondary">{{ Str::limit($group->user_names, 40) }}</div>
                </a>
            @empty
                <div class="list-group-item text-center text-secondary py-5">
                    {{ trim($search) !== '' ? 'Tidak ada data untuk pencarian "' . $search . '"' : 'Belum ada data barang masuk' }}
                </div>
            @endforelse
        </div>
    </x-ui.tabel-card>

    {{-- Modal detail transaksi per tanggal --}}
    <x-ui.modal id="bm_detail_modal" :judul="'Transaksi ' . ($detailDate ? \Carbon\Carbon::parse($detailDate)->translatedFormat('d F Y') : '')" ukuran="lg">
        <div wire:loading.flex wire:target="showDate" class="justify-content-center py-5">
            <div class="spinner-border text-primary" role="status"></div>
        </div>
        <div wire:loading.remove wire:target="showDate">
            @foreach ($transaksiTanggal as $transaksi)
                <div class="card mb-3" wire:key="bm-trx-{{ $transaksi->id }}">
                    <div class="card-header">
                        <div>
                            {{-- Transaksi terbaru = nomor terbesar --}}
                            <h3 class="card-title">Transaksi {{ $transaksiTanggal->count() - $loop->index }} · {{ $transaksi->created_at->format('H:i') }}</h3>
                            <div class="small text-secondary">Input oleh {{ $transaksi->user->name ?? '-' }}</div>
                        </div>
                        <div class="card-actions d-flex align-items-center gap-2">
                            <span class="badge bg-secondary-lt">{{ $transaksi->items->count() }} item</span>
                            <span class="badge bg-blue-lt">{{ $transaksi->items->sum('quantity') }} qty</span>
                            <button type="button" class="btn btn-sm btn-icon btn-ghost-primary" title="Edit"
                                wire:click="openEdit({{ $transaksi->id }})" onclick="bukaModalBm('edit')">
                                <i class="fas fa-pen"></i>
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
                                    <th class="text-end">Qty</th>
                                    <th>Supplier</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($transaksi->items as $item)
                                    <tr>
                                        <td class="text-secondary">{{ $loop->iteration }}</td>
                                        <td class="text-nowrap">{{ $item->barang->kode ?? '-' }}</td>
                                        <td>{{ $item->barang->nama_barang ?? '-' }}</td>
                                        <td class="col-angka text-nowrap">{{ $item->quantity }} {{ $item->barang->uom ?? '' }}</td>
                                        <td>{{ $item->barang->supplier->nama ?? '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endforeach
        </div>

        <x-slot:footer>
            <button type="button" class="btn" data-bs-dismiss="modal">Tutup</button>
        </x-slot:footer>
    </x-ui.modal>

    {{-- Modal edit transaksi (di atas modal detail) --}}
    <x-ui.modal id="bm_edit_modal" judul="Edit Transaksi Barang Masuk" ukuran="xl">
        <div wire:loading.flex wire:target="openEdit" class="justify-content-center py-5">
            <div class="spinner-border text-primary" role="status"></div>
        </div>

        @if ($editTransaksi)
            <div wire:loading.remove wire:target="openEdit">
                <div class="row mb-2">
                    <div class="col-md-6">
                        <div class="detail-label">Tanggal</div>
                        <div class="detail-nilai">{{ \Carbon\Carbon::parse($editTransaksi->tanggal_masuk)->translatedFormat('d F Y') }}</div>
                    </div>
                    <div class="col-md-6">
                        <div class="detail-label">Input oleh</div>
                        <div class="detail-nilai">{{ $editTransaksi->user->name ?? '-' }}</div>
                    </div>
                </div>

                <div class="card">
                    <div class="table-responsive">
                        <table class="table card-table table-vcenter table-app">
                            <thead>
                                <tr>
                                    <th class="w-1">No</th>
                                    <th>Barang</th>
                                    <th style="width: 110px">Qty</th>
                                    <th>UOM</th>
                                    <th>Supplier</th>
                                    <th class="w-1"></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($editItems as $i => $item)
                                    @php $barang = $editBarangs[$item['barang_id']] ?? null; @endphp
                                    <tr wire:key="bm-edit-item-{{ $item['id'] }}-{{ $editNonce }}"
                                        x-data="{ barangId: {{ (int) $item['barang_id'] }}, barangAwal: {{ (int) $item['barang_id'] }}, uomAwal: @js($barang->uom ?? '-') }"
                                        :class="{ 'table-warning': barangId !== barangAwal }">
                                        <td class="text-secondary">{{ $loop->iteration }}</td>
                                        <td style="min-width: 260px">
                                            {{-- Select2 dikelola jQuery, jangan disentuh Livewire --}}
                                            <div wire:ignore>
                                                <select class="form-select form-select-sm select2-kecil" style="width:100%"
                                                    x-init="pasangSelectBarangBm($el, {{ $item['id'] }}, barangId, (id) => barangId = id)">
                                                    @if ($barang)
                                                        <option value="{{ $barang->id }}" selected>{{ $barang->kode }} - {{ $barang->nama_barang }}</option>
                                                    @endif
                                                </select>
                                            </div>
                                        </td>
                                        <td>
                                            <input type="number" class="form-control form-control-sm text-center" min="1" wire:model="editItems.{{ $i }}.quantity">
                                        </td>
                                        <td x-text="uomBarangBm(barangId) ?? uomAwal">{{ $barang->uom ?? '-' }}</td>
                                        <td><span class="small">{{ $barang->supplier->nama ?? '-' }}</span></td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-icon btn-ghost-danger" title="Hapus item"
                                                wire:loading.attr="disabled" wire:target="deleteItem"
                                                x-on:click="konfirmasiHapus('Hapus item ini?', 'Stok barang dikurangi sesuai qty item ini.').then(ok => ok && $wire.deleteItem({{ $item['id'] }}))">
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
    const modalBm = {
        detail: '#bm_detail_modal',
        edit: '#bm_edit_modal',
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

    window.uomBarangBm = (id) => uomMap[id];

    // Modal langsung dibuka saat tombol diklik, tanpa menunggu respon server
    window.bukaModalBm = (modal) => {
        if (modal === 'edit') ambilDaftarBarang();
        $(modalBm[modal]).modal('show');
    };

    window.pasangSelectBarangBm = (el, itemId, barangId, onChange) => {
        ambilDaftarBarang().then((opsi) => {
            $(el).empty().select2({
                data: opsi,
                dropdownParent: $(modalBm.edit),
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

    $(modalBm.detail).on('hidden.bs.modal', () => { $wire.detailDate = null; });
    $(modalBm.edit).on('hidden.bs.modal', () => {
        $wire.editId = null;
        // Modal detail masih terbuka di belakang: kembalikan scroll body milik modal
        if ($(modalBm.detail).hasClass('show')) $('body').addClass('modal-open');
    });

    $wire.on('bm-modal', ({ modal, action }) => {
        $(modalBm[modal]).modal(action);
    });

    $wire.on('bm-notify', ({ icon, title, message }) => notifikasi(icon, message, title));
</script>
@endscript
