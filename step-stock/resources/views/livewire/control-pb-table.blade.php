{{-- Item yang dicentang disimpan di Alpine (tanpa request), tetap terpilih saat filter/paging berubah --}}
<div x-data="{
        sel: {},
        batchNoPo: '',
        toggle(id, on) { on ? this.sel[id] = true : delete this.sel[id] },
        get ids() { return Object.keys(this.sel) },
    }">
    <style>
        .cpb-input-po { min-width: 130px; max-width: 170px; }
        .cpb-input-qty { width: 80px; text-align: center; }
    </style>

    <x-ui.page-header judul="Control PB" pretitle="Transaksi In">
        <x-slot:aksi>
            <div class="input-group" style="max-width: 320px">
                <input type="text" class="form-control" placeholder="No PO untuk item terpilih"
                    x-model="batchNoPo" @keydown.enter="submitBatchNoPo($data)">
                <button class="btn btn-primary" title="Simpan No PO ke item yang dicentang" @click="submitBatchNoPo($data)"
                    wire:loading.attr="disabled" wire:target="saveNoPo">
                    Simpan <span class="ms-1" x-show="ids.length" x-text="`(${ids.length})`" x-cloak></span>
                </button>
            </div>
        </x-slot:aksi>
    </x-ui.page-header>

    @php $idHalamanIni = $rows->getCollection()->pluck('detail_id')->map(fn ($id) => (string) $id); @endphp

    <x-ui.tabel-card :paginator="$rows" target="perPage, statusFilter, searchNoPo, searchNoPb, searchNamaBarang, gotoPage, nextPage, previousPage">
        <x-slot:toolbar>
            <x-ui.toolbar :opsi="[25, 50, 100]" :semua="true" cari="">
                <select class="form-select form-select-sm w-auto" wire:model.live="statusFilter">
                    <option value="">Semua Status</option>
                    <option value="open">Open</option>
                    <option value="partial">Partial</option>
                </select>
                <div class="ms-md-auto d-flex flex-wrap gap-2">
                    <input type="text" class="form-control form-control-sm" style="width: 150px" placeholder="Cari No PO..." wire:model.live.debounce.400ms="searchNoPo">
                    <input type="text" class="form-control form-control-sm" style="width: 150px" placeholder="Cari No PB..." wire:model.live.debounce.400ms="searchNoPb">
                    <input type="text" class="form-control form-control-sm" style="width: 180px" placeholder="Cari nama barang..." wire:model.live.debounce.400ms="searchNamaBarang">
                </div>
            </x-ui.toolbar>
        </x-slot:toolbar>

        <table class="table card-table table-vcenter table-app">
            <thead>
                <tr>
                    <th class="w-1">
                        {{-- key berubah tiap halaman supaya Alpine memasang ulang ekspresi untuk baris yang baru --}}
                        <input type="checkbox" class="form-check-input m-0" title="Pilih semua di halaman ini"
                            wire:key="cpb-check-all-{{ md5($idHalamanIni->toJson()) }}"
                            x-data="{ baris: @js($idHalamanIni) }"
                            :disabled="baris.length === 0"
                            :checked="baris.length > 0 && baris.every(id => id in sel)"
                            :indeterminate="baris.some(id => id in sel) && !baris.every(id => id in sel)"
                            @change="baris.forEach(id => toggle(id, $event.target.checked))">
                    </th>
                    <th>No PO</th>
                    <th>No PB</th>
                    <th>Nama Barang</th>
                    <th class="text-end">Qty Order</th>
                    <th>Terima</th>
                    <th class="text-end">Sisa</th>
                    <th>Status</th>
                    <th class="w-1"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    {{-- key ikut no_po & qty supaya input baris direset setelah disimpan --}}
                    <tr wire:key="cpb-{{ $row->detail_id }}-{{ $row->qty_diterima }}-{{ md5((string) $row->no_po) }}"
                        x-data="{ noPo: @js((string) $row->no_po), qty: '' }"
                        :class="{ 'baris-dipilih': '{{ $row->detail_id }}' in sel }">
                        <td>
                            <input type="checkbox" class="form-check-input m-0" :checked="'{{ $row->detail_id }}' in sel"
                                @change="toggle('{{ $row->detail_id }}', $event.target.checked)">
                        </td>
                        <td>
                            <input type="text" class="form-control form-control-sm cpb-input-po" x-model="noPo" placeholder="No PO"
                                @keydown.enter="simpanBarisCpb({{ $row->pb_id }}, {{ $row->detail_id }}, noPo, qty)">
                        </td>
                        <td class="text-nowrap">{{ $row->nomor_pb }}</td>
                        <td style="min-width: 200px">{{ $row->nama_barang ?? '-' }}</td>
                        <td class="col-angka text-nowrap">{{ $row->qty_order ?? 0 }} {{ $row->uom }}</td>
                        <td>
                            <input type="number" min="0" class="form-control form-control-sm cpb-input-qty" x-model="qty" placeholder="+0"
                                title="Sudah diterima: {{ $row->qty_diterima ?? 0 }}"
                                @keydown.enter="simpanBarisCpb({{ $row->pb_id }}, {{ $row->detail_id }}, noPo, qty)">
                        </td>
                        <td class="col-angka fw-medium">{{ $row->balance }}</td>
                        <td class="text-nowrap"><x-ui.status-badge :status="ucfirst($row->item_status)" /></td>
                        <td>
                            <button class="btn btn-sm btn-primary" title="Simpan No PO & qty diterima"
                                @click="simpanBarisCpb({{ $row->pb_id }}, {{ $row->detail_id }}, noPo, qty)">
                                <i class="fas fa-check"></i>
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center text-secondary py-5">Tidak ada data yang sesuai</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </x-ui.tabel-card>
</div>

@script
<script>
    $wire.on('cpb-notify', ({ icon, message }) => notifikasi(icon, message));

    const esc = (s) => $('<div>').text(s).html();

    // Simpan No PO dan/atau qty diterima satu baris (tombol ✓ atau Enter)
    window.simpanBarisCpb = (pbId, detailId, noPo, qty) => {
        noPo = (noPo || '').trim();
        const qtyTambah = parseInt(qty) || 0;

        if (!noPo && qtyTambah <= 0) {
            notifikasi('warning', 'Isi No PO dan/atau qty yang diterima.');
            return;
        }

        let html = '';
        if (noPo) html += 'No PO: <strong>' + esc(noPo) + '</strong><br>';
        if (qtyTambah > 0) html += 'Qty diterima bertambah <strong>' + qtyTambah + '</strong>';

        konfirmasi({ title: 'Simpan data?', html: html, confirmButtonText: 'Ya, Simpan' })
            .then((ok) => ok && $wire.saveRow(pbId, detailId, noPo, qtyTambah));
    };

    // Simpan satu No PO ke semua item yang dicentang
    window.submitBatchNoPo = (state) => {
        const noPo = state.batchNoPo.trim();
        const ids = state.ids;

        if (!noPo) return notifikasi('warning', 'Isi No PO terlebih dahulu.');
        if (ids.length === 0) return notifikasi('warning', 'Centang minimal satu item.');

        konfirmasi({
            title: 'Simpan No PO?',
            html: 'No PO <strong>' + esc(noPo) + '</strong> disimpan ke <strong>' + ids.length + ' item</strong>.',
            confirmButtonText: 'Ya, Simpan'
        }).then((ok) => {
            if (!ok) return;
            $wire.saveNoPo(ids, noPo).then((berhasil) => {
                if (berhasil) {
                    state.batchNoPo = '';
                    state.sel = {};
                }
            });
        });
    };
</script>
@endscript
