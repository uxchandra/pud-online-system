@php
    $idsHalamanIni = $barangs->getCollection()->pluck('id')->map(fn ($id) => (string) $id)->values();
@endphp

<div>
    <style>
        .barang-qr svg { width: 56px; height: 56px; display: block; }
    </style>

    <x-ui.page-header judul="Data Barang" pretitle="Data Master">
        <x-slot:aksi>
            <button type="button" class="btn btn-outline-secondary" onclick="exportBarang()">
                <i class="fas fa-file-excel me-2"></i> Export
            </button>
            <button type="button" class="btn btn-outline-secondary" onclick="printBarangTerpilih()">
                <i class="fas fa-print me-2"></i> Print Terpilih
                <span class="badge bg-blue text-blue-fg ms-2" x-data x-show="$wire.selected.length" x-text="$wire.selected.length" x-cloak></span>
            </button>
            <button type="button" class="btn btn-outline-secondary" onclick="bukaModalBarang('import')">
                <i class="fas fa-file-upload me-2"></i> Import
            </button>
            <button type="button" class="btn btn-primary" wire:click="create" onclick="bukaModalBarang('form')">
                <i class="fas fa-plus me-2"></i> Tambah Barang
            </button>
        </x-slot:aksi>
    </x-ui.page-header>

    <x-ui.tabel-card :paginator="$barangs" target="search, perPage, statusFilter, jenisFilter, gotoPage, nextPage, previousPage, delete">
        <x-slot:toolbar>
            <x-ui.toolbar :opsi="[10, 25, 50, 100, 500]" :semua="true" cari="Cari kode / nama / supplier...">
                <select class="form-select form-select-sm w-auto" wire:model.live="statusFilter">
                    <option value="">Semua Status</option>
                    <option value="aktif">Aktif</option>
                    <option value="nonaktif">Nonaktif</option>
                </select>
                <select class="form-select form-select-sm w-auto" wire:model.live="jenisFilter">
                    <option value="">Semua Kategori</option>
                    @foreach ($jenisBarangs as $jenis)
                        <option value="{{ $jenis->id }}">{{ $jenis->jenis_barang }}</option>
                    @endforeach
                </select>
            </x-ui.toolbar>
        </x-slot:toolbar>

        <table class="table card-table table-vcenter table-app">
            <thead>
                <tr>
                    <th class="w-1">
                        {{-- Centang semua baris di halaman ini --}}
                        <input type="checkbox" class="form-check-input m-0" title="Pilih semua di halaman ini"
                            wire:key="pilih-semua-{{ md5($idsHalamanIni->implode(',')) }}"
                            x-data="{ ids: @js($idsHalamanIni) }"
                            :checked="ids.length && ids.every(id => $wire.selected.includes(id))"
                            @change="$wire.selected = $event.target.checked
                                ? [...new Set([...$wire.selected, ...ids])]
                                : $wire.selected.filter(id => !ids.includes(id))">
                    </th>
                    <th class="w-1">QR / Kode</th>
                    <th class="w-1">Gambar</th>
                    <th>Barang</th>
                    <th>Address</th>
                    <th>UOM</th>
                    <th class="text-end">Stok</th>
                    <th class="text-end">Harga</th>
                    <th class="w-1 text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($barangs as $barang)
                    @php $nonaktif = $barang->status === 'nonaktif'; @endphp
                    <tr wire:key="barang-{{ $barang->id }}" @class(['text-secondary' => $nonaktif])>
                        <td><input type="checkbox" class="form-check-input m-0" value="{{ $barang->id }}" wire:model="selected"></td>
                        <td class="text-center">
                            <div class="barang-qr mx-auto">{!! $qrCodes[$barang->id] !!}</div>
                            <div class="small text-secondary text-nowrap">{{ $barang->kode }}</div>
                        </td>
                        <td>
                            @if ($barang->gambar)
                                <img src="{{ asset('storage/' . $barang->gambar) }}" class="barang-thumb rounded border" loading="lazy" alt=""
                                    title="Klik untuk memperbesar" onclick="previewGambarBarang(this.src)"
                                    onerror="this.outerHTML = '<span class=&quot;avatar avatar-md bg-secondary-lt&quot; title=&quot;Gambar tidak ditemukan&quot;><i class=&quot;fas fa-image&quot;></i></span>'">
                            @else
                                <span class="avatar avatar-md bg-secondary-lt"><i class="fas fa-image"></i></span>
                            @endif
                        </td>
                        <td style="min-width: 240px">
                            <div class="fw-medium">
                                {{ $barang->nama_barang }}
                                @if ($nonaktif) <span class="badge bg-secondary-lt ms-1">Nonaktif</span> @endif
                            </div>
                            <div class="small text-secondary">{{ $barang->supplier->nama ?? 'Tanpa supplier' }}</div>
                        </td>
                        <td>{{ $barang->address ?: '-' }}</td>
                        <td>{{ $barang->uom ?: '-' }}</td>
                        <td class="col-angka">
                            <div class="fw-medium @if ($barang->stok <= $barang->stok_minimum) text-danger @endif">{{ $barang->stok }}</div>
                            <div class="small text-secondary text-nowrap">min {{ $barang->stok_minimum }} · max {{ $barang->stok_maximum ?: '-' }}</div>
                        </td>
                        <td class="col-angka text-nowrap">Rp {{ number_format((float) $barang->price, 0, ',', '.') }}</td>
                        <td>
                            <div class="btn-list flex-nowrap justify-content-end">
                                <button type="button" class="btn btn-sm btn-icon btn-ghost-primary" title="Edit"
                                    wire:click="edit({{ $barang->id }})" onclick="bukaModalBarang('form')">
                                    <i class="fas fa-pen"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-icon btn-ghost-danger" title="Hapus"
                                    x-on:click="konfirmasiHapus('Hapus barang ini?').then(ok => ok && $wire.delete({{ $barang->id }}))">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center text-secondary py-5">
                            {{ $search !== '' ? 'Tidak ada barang yang cocok dengan "' . $search . '"' : 'Belum ada data barang' }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </x-ui.tabel-card>

    {{-- Modal tambah / edit --}}
    <x-ui.modal id="modal_barang" :judul="($barangId ? 'Edit' : 'Tambah') . ' Barang'" ukuran="lg" submit="save">
        <div wire:loading wire:target="create, edit" class="text-secondary mb-3">
            <span class="spinner-border spinner-border-sm me-2"></span> Memuat...
        </div>

        {{-- Form dikunci selama data dari server belum datang --}}
        <fieldset wire:loading.attr="disabled" wire:target="create, edit">
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label required">Kode Barang</label>
                        <input type="text" class="form-control @error('kode') is-invalid @enderror" wire:model="kode" placeholder="Masukkan kode barang">
                        @error('kode') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label required">Nama Barang</label>
                        <input type="text" class="form-control @error('nama_barang') is-invalid @enderror" wire:model="nama_barang" placeholder="Masukkan nama barang">
                        @error('nama_barang') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Nama Barang APB</label>
                        <input type="text" class="form-control @error('nama_barang_apb') is-invalid @enderror" wire:model="nama_barang_apb" placeholder="Masukkan nama barang APB">
                        @error('nama_barang_apb') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Kategori</label>
                        <select class="form-select @error('jenis_id') is-invalid @enderror" wire:model="jenis_id">
                            <option value="">Pilih kategori</option>
                            @foreach ($jenisBarangs as $jenis)
                                <option value="{{ $jenis->id }}">{{ $jenis->jenis_barang }}</option>
                            @endforeach
                        </select>
                        @error('jenis_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="row">
                        <div class="col-6 mb-3">
                            <label class="form-label">Subkategori</label>
                            <input type="text" class="form-control @error('subkategori') is-invalid @enderror" wire:model="subkategori">
                            @error('subkategori') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label">Size</label>
                            <input type="text" class="form-control @error('size') is-invalid @enderror" wire:model="size">
                            @error('size') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Gambar</label>
                        <input type="file" accept="image/*" class="form-control @error('gambar') is-invalid @enderror"
                            wire:model="gambar" wire:key="input-gambar-{{ $barangId ?? 'baru' }}-{{ $gambar ? 'ada' : 'kosong' }}">
                        <div wire:loading wire:target="gambar" class="text-secondary small mt-2">
                            <span class="spinner-border spinner-border-sm me-2"></span> Mengunggah gambar...
                        </div>
                        @if ($gambar && method_exists($gambar, 'temporaryUrl'))
                            <img src="{{ $gambar->temporaryUrl() }}" class="rounded border mt-2" style="max-height: 100px;">
                        @elseif ($gambarLama)
                            <img src="{{ asset('storage/' . $gambarLama) }}" class="rounded border mt-2" style="max-height: 100px;">
                        @endif
                        @error('gambar') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Supplier</label>
                        <select class="form-select @error('supplier_id') is-invalid @enderror" wire:model="supplier_id">
                            <option value="">Pilih supplier</option>
                            @foreach ($suppliers as $supplier)
                                <option value="{{ $supplier->id }}">{{ $supplier->nama }}</option>
                            @endforeach
                        </select>
                        @error('supplier_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="row">
                        <div class="col-6 mb-3">
                            <label class="form-label">Address</label>
                            <input type="text" class="form-control @error('address') is-invalid @enderror" wire:model="address" placeholder="Lokasi rak">
                            @error('address') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label">UOM / Satuan</label>
                            <input type="text" class="form-control @error('uom') is-invalid @enderror" wire:model="uom" placeholder="pcs, kg, liter...">
                            @error('uom') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-6 mb-3">
                            <label class="form-label">Stok Minimum</label>
                            <input type="number" min="0" class="form-control @error('stok_minimum') is-invalid @enderror" wire:model="stok_minimum">
                            @error('stok_minimum') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label">Stok Maksimum</label>
                            <input type="number" min="0" class="form-control @error('stok_maximum') is-invalid @enderror" wire:model="stok_maximum">
                            @error('stok_maximum') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    {{-- Stok: diisi saat tambah; saat edit hanya superadmin yang boleh mengubah --}}
                    @if (! $barangId || $isSuperadmin)
                        <div class="mb-3">
                            <label class="form-label">{{ $barangId ? 'Stok' : 'Stok Saat Ini' }}</label>
                            <input type="number" min="0" class="form-control @error('stok') is-invalid @enderror" wire:model="stok">
                            @error('stok') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    @endif

                    <div class="mb-3">
                        <label class="form-label">Harga Barang</label>
                        <div class="input-group">
                            <span class="input-group-text">Rp</span>
                            <input type="text" inputmode="decimal" class="form-control @error('price') is-invalid @enderror"
                                x-mask:dynamic="$money($input, ',', '.', 3)" wire:model="price" placeholder="0">
                        </div>
                        @error('price') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select class="form-select @error('status') is-invalid @enderror" wire:model="status">
                            <option value="aktif">Aktif</option>
                            <option value="nonaktif">Nonaktif</option>
                        </select>
                        @error('status') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>
            </div>
        </fieldset>

        <x-slot:footer>
            <button type="button" class="btn btn-link link-secondary" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary ms-auto" wire:loading.attr="disabled" wire:target="save, create, edit, gambar">
                <span wire:loading wire:target="save" class="spinner-border spinner-border-sm me-2"></span>
                {{ $barangId ? 'Simpan Perubahan' : 'Tambah Barang' }}
            </button>
        </x-slot:footer>
    </x-ui.modal>

    {{-- Modal import Excel --}}
    <x-ui.modal id="modal_import_barang" judul="Import Data Barang" submit="import">
        <label class="form-label required">File Excel</label>
        <input type="file" class="form-control @error('file') is-invalid @enderror" accept=".xlsx, .xls, .csv"
            wire:model="file" wire:key="input-import-{{ $file ? 'ada' : 'kosong' }}">
        <small class="form-hint">Format: .xlsx, .xls, .csv</small>
        <div wire:loading wire:target="file" class="text-secondary small mt-2">
            <span class="spinner-border spinner-border-sm me-2"></span> Mengunggah file...
        </div>
        @error('file') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror

        <x-slot:footer>
            <button type="button" class="btn btn-link link-secondary" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary ms-auto" wire:loading.attr="disabled" wire:target="file, import">
                <span wire:loading wire:target="import" class="spinner-border spinner-border-sm me-2"></span> Import
            </button>
        </x-slot:footer>
    </x-ui.modal>
</div>

@script
<script>
    const modalBarang = {
        form: '#modal_barang',
        import: '#modal_import_barang',
    };

    // Modal langsung dibuka saat tombol diklik, tanpa menunggu respon server
    window.bukaModalBarang = (modal) => {
        $(modalBarang[modal]).modal('show');
    };

    $wire.on('barang-modal', ({ modal, action }) => {
        $(modalBarang[modal]).modal(action);
    });

    $wire.on('barang-notify', ({ icon, title, text }) => {
        if (icon === 'success' && !text) {
            notifikasi('success', '', title);
        } else {
            notifikasi(icon, text || '', title);
        }
    });

    window.printBarangTerpilih = () => {
        if (!$wire.selected.length) {
            notifikasi('info', 'Pilih barang yang ingin dicetak terlebih dahulu.');
            return;
        }
        window.open(@js(route('barang.print')) + '?ids=' + $wire.selected.join(','), '_blank');
    };

    window.exportBarang = () => {
        konfirmasi({ title: 'Export data barang?', text: 'Semua data barang diunduh sebagai file Excel.', confirmButtonText: 'Ya, Export' })
            .then((ok) => {
                if (!ok) return;

                const link = document.createElement('a');
                link.href = @js(route('barang.export'));
                link.download = 'data_barang.xlsx';
                document.body.appendChild(link);
                link.click();
                link.remove();

                notifikasi('info', 'File Excel sedang disiapkan dan akan terunduh otomatis.', 'Export diproses');
            });
    };

</script>
@endscript
