<div>
    <x-ui.page-header judul="Tambah Barang Masuk" pretitle="Transaksi In">
        <x-slot:aksi>
            @unless (auth()->user()->hasAnyRole('admin scanner'))
                <a href="{{ route('penerimaan-pb.index') }}" class="btn" wire:navigate>
                    <i class="fas fa-arrow-left me-2"></i> Kembali
                </a>
            @endunless
        </x-slot:aksi>
    </x-ui.page-header>

    <div class="card mb-3">
        <div class="card-body">
            <div class="row">
                <div class="col-sm-6 col-lg-4">
                    <label class="form-label required">Tanggal Masuk</label>
                    <input type="date" class="form-control @error('tanggal_masuk') is-invalid @enderror" wire:model="tanggal_masuk" max="{{ now()->toDateString() }}">
                    @error('tanggal_masuk') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    <div class="form-hint">Tanggal tidak boleh melebihi hari ini.</div>
                </div>
            </div>
        </div>
    </div>

    @include('livewire.partials.pilih-barang')

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Daftar Barang</h3>
            <div class="card-actions"><span class="badge bg-blue-lt">{{ count($items) }} barang</span></div>
        </div>

        @error('items') <div class="alert alert-danger m-3 mb-0">{{ $message }}</div> @enderror

        <div class="list-group list-group-flush">
            @forelse ($items as $i => $it)
                <div class="list-group-item" wire:key="bm-item-{{ $it['id'] }}-{{ $i }}">
                    <div class="row g-2 align-items-center">
                        <div class="col-12 col-md">
                            <div class="fw-medium">{{ $it['nama'] }}</div>
                            <div class="small text-secondary">{{ $it['kode'] }} · Stok {{ $it['stok'] }} {{ $it['uom'] }}</div>
                        </div>
                        <div class="col col-md-3">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text">Jumlah</span>
                                <input type="number" min="1" id="qty_{{ $it['id'] }}" class="form-control @error("items.$i.qty") is-invalid @enderror" wire:model="items.{{ $i }}.qty"
                                    x-on:keydown.enter.prevent="document.getElementById('keranjang_kode')?.focus()">
                                <span class="input-group-text">{{ $it['uom'] ?: '-' }}</span>
                            </div>
                            @error("items.$i.qty") <div class="text-danger small">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-auto">
                            <button type="button" class="btn btn-sm btn-icon btn-ghost-danger" title="Hapus" wire:click="hapusItem({{ $it['id'] }})">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                </div>
            @empty
                <div class="list-group-item text-center text-secondary py-5">
                    <i class="fas fa-barcode fa-2x mb-2 d-block"></i>Scan atau cari barang untuk mulai menambahkan.
                </div>
            @endforelse
        </div>

        <div class="card-footer d-flex">
            <button type="button" class="btn btn-primary ms-auto" wire:click="simpan" wire:loading.attr="disabled" wire:target="simpan" @disabled(!$items)>
                <span wire:loading wire:target="simpan" class="spinner-border spinner-border-sm me-2"></span>
                <i wire:loading.remove wire:target="simpan" class="fas fa-save me-2"></i>Simpan
            </button>
        </div>
    </div>
</div>
