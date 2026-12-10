<div>
    <x-ui.page-header judul="Tambah Barang NG" pretitle="Transaksi Out">
        <x-slot:aksi>
            @unless (auth()->user()->hasAnyRole('admin scanner'))
                <a href="{{ route('barang-ng.index') }}" class="btn" wire:navigate>
                    <i class="fas fa-arrow-left me-2"></i> Kembali
                </a>
            @endunless
        </x-slot:aksi>
    </x-ui.page-header>

    @include('livewire.partials.pilih-barang', ['labelPilih' => 'Cari Barang NG'])

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Daftar Barang NG</h3>
            <div class="card-actions"><span class="badge bg-red-lt">{{ count($items) }} barang</span></div>
        </div>

        @error('items') <div class="alert alert-danger m-3 mb-0">{{ $message }}</div> @enderror

        <div class="list-group list-group-flush">
            @forelse ($items as $i => $it)
                <div class="list-group-item" wire:key="ng-item-{{ $it['id'] }}-{{ $i }}">
                    <div class="d-flex align-items-start mb-2">
                        <div class="flex-fill">
                            <div class="fw-medium"><i class="fas fa-exclamation-triangle text-orange me-1"></i>{{ $it['nama'] }}</div>
                            <div class="small text-secondary">{{ $it['kode'] }} · Stok {{ $it['stok'] }} {{ $it['uom'] }}</div>
                        </div>
                        <button type="button" class="btn btn-sm btn-icon btn-ghost-danger" title="Hapus" wire:click="hapusItem({{ $it['id'] }})">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                    <div class="row g-2">
                        <div class="col-md-4">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text">Qty NG</span>
                                <input type="number" min="1" max="{{ $it['stok'] }}" id="qty_{{ $it['id'] }}" class="form-control @error("items.$i.qty") is-invalid @enderror" wire:model="items.{{ $i }}.qty"
                                    x-on:keydown.enter.prevent="document.getElementById('ket_{{ $it['id'] }}')?.focus()">
                                <span class="input-group-text">{{ $it['uom'] ?: '-' }}</span>
                            </div>
                            @error("items.$i.qty") <div class="text-danger small">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-8">
                            <input type="text" id="ket_{{ $it['id'] }}" class="form-control form-control-sm @error("items.$i.keterangan") is-invalid @enderror"
                                placeholder="Keterangan barang NG (wajib)" wire:model="items.{{ $i }}.keterangan"
                                x-on:keydown.enter.prevent="document.getElementById('keranjang_kode')?.focus()">
                            @error("items.$i.keterangan") <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>
            @empty
                <div class="list-group-item text-center text-secondary py-5">
                    <i class="fas fa-barcode fa-2x mb-2 d-block"></i>Scan atau cari barang NG untuk mulai menambahkan.
                </div>
            @endforelse
        </div>

        <div class="card-footer d-flex">
            <button type="button" class="btn btn-primary ms-auto" wire:loading.attr="disabled" wire:target="simpan" @disabled(!$items)
                x-on:click="konfirmasi({ title: 'Simpan barang NG?', text: 'Stok barang akan dikurangi sesuai qty NG.', confirmButtonText: 'Ya, Simpan' }).then(ok => ok && $wire.simpan())">
                <span wire:loading wire:target="simpan" class="spinner-border spinner-border-sm me-2"></span>
                <i wire:loading.remove wire:target="simpan" class="fas fa-save me-2"></i>Simpan Barang NG
            </button>
        </div>
    </div>
</div>
