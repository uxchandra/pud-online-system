{{-- Barang yang dicentang untuk Buat PB disimpan di Alpine (tanpa request); direset tiap filter berubah --}}
<div x-data="{ sel: {}, get ids() { return Object.keys(this.sel) } }" @stok-filter-berubah.window="sel = {}">
    <x-ui.page-header judul="Laporan Stok" pretitle="Laporan">
        <x-slot:aksi>
            <button type="button" class="btn btn-success" x-show="ids.length" x-cloak @click="buatPbDariStok(ids)">
                <i class="fas fa-paper-plane me-2"></i> Buat PB (<span x-text="ids.length"></span>)
            </button>
            <a href="{{ url('/laporan-stok/export-excel') . '?' . http_build_query(['opsi' => $opsi, 'supplier' => $supplier, 'jenis' => $jenis]) }}" class="btn btn-outline-success">
                <i class="fas fa-file-excel me-2"></i> Export Excel
            </a>
            <a href="{{ url('/laporan-stok/print-stok') . '?' . http_build_query(['opsi' => $opsi, 'supplier' => $supplier, 'jenis' => $jenis]) }}" target="_blank" class="btn btn-outline-primary">
                <i class="fas fa-print me-2"></i> Print PDF
            </a>
        </x-slot:aksi>
    </x-ui.page-header>

    <div class="card mb-3">
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label">Status Stok</label>
                    <select class="form-select" wire:model.live="opsi">
                        <option value="semua">Semua</option>
                        <option value="minimum">Batas Minimum</option>
                        <option value="stok-habis">Stok Habis</option>
                        <option value="sudah-pb">Sudah PB</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Supplier</label>
                    {{-- Select2 dikelola jQuery, jangan disentuh Livewire --}}
                    <div wire:ignore>
                        <select class="form-select" style="width: 100%;" data-filter="supplier" data-placeholder="Pilih Supplier" data-kosong="Supplier tidak ditemukan">
                            <option value="semua">Semua</option>
                            @foreach ($suppliers as $s)
                                <option value="{{ $s->id }}">{{ $s->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-md">
                    <label class="form-label">Jenis / Kategori</label>
                    <div wire:ignore>
                        <select class="form-select" style="width: 100%;" data-filter="jenis" data-placeholder="Pilih Jenis/Kategori" data-kosong="Jenis tidak ditemukan">
                            <option value="semua">Semua</option>
                            @foreach ($jenisList as $j)
                                <option value="{{ $j->id }}">{{ $j->jenis_barang }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-md-auto">
                    <button type="button" class="btn w-100" title="Reset Filter" wire:click="resetFilter">
                        <i class="fas fa-undo me-2"></i> Reset
                    </button>
                </div>
            </div>
        </div>
    </div>

    @php $idHalamanIni = $barangs->getCollection()->pluck('id')->map(fn ($id) => (string) $id); @endphp

    <x-ui.tabel-card :paginator="$barangs" target="opsi, supplier, jenis, search, perPage, resetFilter, gotoPage, nextPage, previousPage">
        <x-slot:toolbar>
            <x-ui.toolbar :semua="true" cari="Cari kode / nama / address...">
                <div class="d-flex flex-wrap gap-2 align-items-center">
                    <span class="badge bg-green-lt">Sudah PB</span>
                    <span class="badge bg-red-lt">Stok Habis</span>
                    <span class="badge bg-yellow-lt">Stok Minimum</span>
                    <span class="small text-primary fw-medium" x-show="ids.length" x-cloak>
                        <i class="fas fa-check-square me-1"></i><span x-text="ids.length"></span> barang dipilih
                    </span>
                </div>
            </x-ui.toolbar>
        </x-slot:toolbar>

        <table class="table card-table table-vcenter table-app">
            <thead>
                <tr>
                    <th class="w-1">
                        {{-- key berubah tiap halaman supaya Alpine memasang ulang ekspresi untuk baris yang baru --}}
                        <input type="checkbox" class="form-check-input m-0" title="Pilih semua di halaman ini"
                            wire:key="stok-select-all-{{ md5($idHalamanIni->toJson()) }}"
                            x-data="{ baris: @js($idHalamanIni) }"
                            :disabled="baris.length === 0"
                            :checked="baris.length > 0 && baris.every(id => id in sel)"
                            @change="baris.forEach(id => $event.target.checked ? sel[id] = true : delete sel[id])">
                    </th>
                    <th class="w-1">No</th>
                    <th>Kode</th>
                    <th>Nama Barang</th>
                    <th class="text-center">UOM</th>
                    <th class="text-end">Min</th>
                    <th class="text-end">Max</th>
                    <th class="text-end">Stok</th>
                    <th>Status</th>
                    <th>Address</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($barangs as $barang)
                    @php
                        $pb = $pbInfo[$barang->id] ?? null;
                        $kelasStatus = $barang->stok == 0 ? 'stok-habis'
                            : ($barang->stok <= $barang->stok_minimum ? 'stok-minimum'
                            : ($pb ? 'stok-order' : ''));
                    @endphp
                    <tr wire:key="stok-{{ $barang->id }}" class="{{ $kelasStatus }}" :class="{ 'baris-dipilih': '{{ $barang->id }}' in sel }">
                        <td>
                            <input type="checkbox" class="form-check-input m-0" :checked="'{{ $barang->id }}' in sel"
                                @change="$event.target.checked ? sel['{{ $barang->id }}'] = true : delete sel['{{ $barang->id }}']">
                        </td>
                        <td class="text-secondary">{{ $barangs->firstItem() + $loop->index }}</td>
                        <td class="text-nowrap">{{ $barang->kode }}</td>
                        <td style="min-width: 220px">{{ $barang->nama_barang }}</td>
                        <td class="text-center">{{ $barang->uom }}</td>
                        <td class="col-angka">{{ $barang->stok_minimum }}</td>
                        <td class="col-angka">{{ $barang->stok_maximum }}</td>
                        <td class="col-angka fw-bold">{{ $barang->stok }}</td>
                        <td class="text-nowrap">
                            @if ($pb)
                                <div class="small">On PB {{ \Carbon\Carbon::parse($pb['tanggal_pb'])->format('d/m/Y') }}</div>
                                <div class="small">Balance {{ $pb['balance'] }}</div>
                            @elseif ($kelasStatus === 'stok-habis')
                                <span class="badge bg-red text-red-fg">Habis</span>
                            @elseif ($kelasStatus === 'stok-minimum')
                                <span class="badge bg-yellow text-yellow-fg">Minimum</span>
                            @else
                                <span class="text-secondary">-</span>
                            @endif
                        </td>
                        <td class="text-nowrap">{{ $barang->address }}</td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="text-center text-secondary py-5">Tidak ada data</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-ui.tabel-card>
</div>

@script
<script>
    // Select2 untuk filter supplier/jenis: perubahan dikirim ke properti Livewire
    $wire.$el.querySelectorAll('select[data-filter]').forEach((el) => {
        const properti = el.dataset.filter;
        $(el).select2({
            placeholder: el.dataset.placeholder,
            allowClear: true,
            width: '100%',
            language: { noResults: () => el.dataset.kosong, searching: () => 'Mencari...' }
        }).val($wire[properti]).trigger('change.select2');

        $(el).on('select2:select select2:unselect select2:clear', () => {
            $wire.set(properti, $(el).val() || 'semua');
        });
    });

    $wire.on('stok-reset-select2', () => {
        $wire.$el.querySelectorAll('select.select2-hidden-accessible').forEach((el) => {
            $(el).val('semua').trigger('change.select2');
        });
    });

    window.buatPbDariStok = (ids) => {
        konfirmasi({
            title: 'Buat PB?',
            text: `Anda akan mengajukan ${ids.length} barang. Lanjutkan?`,
            confirmButtonText: 'Ya, Lanjutkan'
        }).then((ok) => {
            if (ok) window.location.href = '/pb-in/create?' + ids.map((id) => `barang_ids[]=${id}`).join('&');
        });
    };
</script>
@endscript
