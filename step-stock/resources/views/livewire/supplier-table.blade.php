@php
    // [field => [label, wajib, tipe, placeholder, catatan]]
    $kolomKiri = [
        'kode_supplier'   => ['Kode Supplier', true, 'text', 'Masukkan kode supplier', null],
        'badan_usaha'     => ['Badan Usaha', true, 'text', 'Masukkan badan usaha', null],
        'nama'            => ['Nama Supplier', true, 'text', 'Masukkan nama supplier', null],
        'tahun_bergabung' => ['Tahun Bergabung', false, 'text', 'Contoh: Oct-22, Sept-2023, 2022', 'Format bisa berupa: Oct-22, Sept-2023, atau 2022'],
        'status'          => ['Status', false, 'select', null, null],
        'alamat'          => ['Alamat', false, 'textarea', 'Masukkan alamat supplier', null],
    ];
    $kolomKanan = [
        'email'       => ['Email', false, 'email', 'Masukkan email supplier', null],
        'telp'        => ['Telp', false, 'text', 'Masukkan nomor telepon', null],
        'fax'         => ['Fax', false, 'text', 'Masukkan nomor fax', null],
        'nama_kontak' => ['Nama Kontak', false, 'text', 'Masukkan nama kontak', null],
        'no_kontak'   => ['No Kontak', false, 'text', 'Masukkan nomor kontak', null],
        'klasifikasi' => ['Klasifikasi', false, 'text', 'Masukkan klasifikasi supplier', null],
    ];
@endphp

<div>
    <x-ui.page-header judul="Data Supplier" pretitle="Data Master">
        <x-slot:aksi>
            <button type="button" class="btn btn-outline-secondary" onclick="bukaModalSupplier('import')">
                <i class="fas fa-file-upload me-2"></i> Import Excel
            </button>
            <button type="button" class="btn btn-primary" wire:click="create" onclick="bukaModalSupplier('form')">
                <i class="fas fa-plus me-2"></i> Tambah Supplier
            </button>
        </x-slot:aksi>
    </x-ui.page-header>

    <x-ui.tabel-card :paginator="$suppliers" target="search, perPage, gotoPage, nextPage, previousPage, delete">
        <x-slot:toolbar>
            <x-ui.toolbar cari="Cari supplier..." />
        </x-slot:toolbar>

        <table class="table card-table table-vcenter table-app">
            <thead>
                <tr>
                    <th class="w-1">No</th>
                    <th>Supplier</th>
                    <th>Klasifikasi</th>
                    <th>Email</th>
                    <th>PIC</th>
                    <th>Status</th>
                    <th class="w-1 text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($suppliers as $supplier)
                    <tr wire:key="supplier-{{ $supplier->id }}">
                        <td class="text-secondary">{{ $suppliers->firstItem() + $loop->index }}</td>
                        <td style="min-width: 220px">
                            <div class="fw-medium">{{ $supplier->nama ?: '-' }}</div>
                            <div class="small text-secondary">{{ $supplier->kode_supplier ?: '-' }} · {{ $supplier->badan_usaha ?: '-' }}</div>
                        </td>
                        <td style="min-width: 180px">{{ $supplier->klasifikasi ?: '-' }}</td>
                        <td><div class="sel-potong" title="{{ $supplier->email }}">{{ $supplier->email ?: '-' }}</div></td>
                        <td style="min-width: 150px">{{ $supplier->nama_kontak ?: '-' }}</td>
                        <td class="text-nowrap"><x-ui.status-badge :status="$supplier->status" /></td>
                        <td>
                            <div class="btn-list flex-nowrap justify-content-end">
                                <button type="button" class="btn btn-sm btn-icon btn-ghost-secondary" title="Detail"
                                    wire:click="showDetail({{ $supplier->id }})" onclick="bukaModalSupplier('detail')">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-icon btn-ghost-primary" title="Edit"
                                    wire:click="edit({{ $supplier->id }})" onclick="bukaModalSupplier('form')">
                                    <i class="fas fa-pen"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-icon btn-ghost-danger" title="Hapus"
                                    x-on:click="konfirmasiHapus('Hapus supplier ini?').then(ok => ok && $wire.delete({{ $supplier->id }}))">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-secondary py-5">
                            {{ $search !== '' ? 'Tidak ada supplier yang cocok dengan "' . $search . '"' : 'Belum ada data supplier' }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </x-ui.tabel-card>

    <x-ui.modal id="modal_supplier" :judul="($supplierId ? 'Edit' : 'Tambah') . ' Supplier'" ukuran="lg" submit="save">
        <div wire:loading wire:target="create, edit" class="text-secondary mb-3">
            <span class="spinner-border spinner-border-sm me-2"></span> Memuat...
        </div>

        {{-- Form dikunci selama data dari server belum datang --}}
        <fieldset wire:loading.attr="disabled" wire:target="create, edit">
            <div class="row">
                @foreach ([$kolomKiri, $kolomKanan] as $kolom)
                    <div class="col-md-6">
                        @foreach ($kolom as $field => [$label, $wajib, $tipe, $placeholder, $catatan])
                            <div class="mb-3">
                                <label class="form-label {{ $wajib ? 'required' : '' }}">{{ $label }}</label>

                                @if ($tipe === 'select')
                                    <select class="form-select @error($field) is-invalid @enderror" wire:model="{{ $field }}">
                                        <option value="">Pilih Status</option>
                                        <option value="AKTIF">AKTIF</option>
                                        <option value="TIDAK AKTIF">TIDAK AKTIF</option>
                                    </select>
                                @elseif ($tipe === 'textarea')
                                    <textarea class="form-control @error($field) is-invalid @enderror" rows="3"
                                        placeholder="{{ $placeholder }}" wire:model="{{ $field }}"></textarea>
                                @else
                                    <input type="{{ $tipe }}" class="form-control @error($field) is-invalid @enderror"
                                        placeholder="{{ $placeholder }}" wire:model="{{ $field }}">
                                @endif

                                @if ($catatan)
                                    <small class="form-hint">{{ $catatan }}</small>
                                @endif
                                @error($field) <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </fieldset>

        <x-slot:footer>
            <button type="button" class="btn btn-link link-secondary" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary ms-auto" wire:loading.attr="disabled" wire:target="save, create, edit">
                <span wire:loading wire:target="save" class="spinner-border spinner-border-sm me-2"></span>
                {{ $supplierId ? 'Simpan Perubahan' : 'Tambah Supplier' }}
            </button>
        </x-slot:footer>
    </x-ui.modal>

    <x-ui.modal id="modal_detail_supplier" judul="Detail Supplier" ukuran="lg">
        <div wire:loading wire:target="showDetail" class="text-secondary mb-3">
            <span class="spinner-border spinner-border-sm me-2"></span> Memuat...
        </div>

        <div class="row" wire:loading.class="table-memuat" wire:target="showDetail">
            @foreach ([$kolomKiri, $kolomKanan] as $kolom)
                <div class="col-md-6">
                    @foreach ($kolom as $field => [$label])
                        <div class="detail-label">{{ $label }}</div>
                        <div class="detail-nilai">
                            @if ($field === 'status')
                                <x-ui.status-badge :status="$detail[$field] ?? null" />
                            @else
                                {{ ($detail[$field] ?? null) ?: '-' }}
                            @endif
                        </div>
                    @endforeach
                </div>
            @endforeach
        </div>

        <x-slot:footer>
            <button type="button" class="btn" data-bs-dismiss="modal">Tutup</button>
        </x-slot:footer>
    </x-ui.modal>

    <x-ui.modal id="modal_import_supplier" judul="Import Data Supplier" submit="import">
        <label class="form-label required">File Excel</label>
        <input type="file" class="form-control @error('file') is-invalid @enderror" wire:model="file" accept=".xlsx, .xls, .csv">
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
    const modalSupplier = {
        form: '#modal_supplier',
        detail: '#modal_detail_supplier',
        import: '#modal_import_supplier',
    };

    // Modal langsung dibuka saat tombol diklik, tanpa menunggu respon server
    window.bukaModalSupplier = (modal) => {
        $(modalSupplier[modal]).modal('show');
    };

    $wire.on('supplier-modal', ({ modal, action }) => {
        $(modalSupplier[modal]).modal(action);
    });

    $wire.on('supplier-notify', ({ icon, message }) => notifikasi(icon, message));
</script>
@endscript
