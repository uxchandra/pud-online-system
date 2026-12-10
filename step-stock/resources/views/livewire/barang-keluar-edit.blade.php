<div>
    <x-ui.page-header judul="Edit Barang Keluar" pretitle="Transaksi Out">
        <x-slot:aksi>
            <a href="{{ route('barang-keluar.index') }}" class="btn" wire:navigate>
                <i class="fas fa-arrow-left me-2"></i> Kembali
            </a>
        </x-slot:aksi>
    </x-ui.page-header>

    @if ($bk->order_id)
        <div class="alert alert-warning mb-3">
            <i class="fas fa-exclamation-triangle me-2"></i>
            Transaksi ini berasal dari permintaan <strong>{{ $bk->order?->department?->kode }}</strong>.
            Perubahan item ikut mengubah stok terpesan dan budget departemen.
        </div>
    @endif

    <div class="card mb-3">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-sm-6 col-lg-3">
                    <label class="form-label required">Tanggal Keluar</label>
                    <input type="date" class="form-control @error('tanggal_keluar') is-invalid @enderror" wire:model="tanggal_keluar">
                    @error('tanggal_keluar') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-lg-9">
                    <label class="form-label">Catatan</label>
                    <textarea class="form-control @error('catatan') is-invalid @enderror" rows="2" wire:model="catatan" placeholder="Opsional"></textarea>
                    @error('catatan') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>
        </div>
    </div>

    @include('livewire.partials.pilih-barang', ['labelPilih' => 'Tambah Barang'])

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Daftar Barang</h3>
            <div class="card-actions"><span class="badge bg-blue-lt">{{ count($items) }} barang</span></div>
        </div>
        <div class="list-group list-group-flush">
            @forelse ($items as $i => $it)
                <div class="list-group-item" wire:key="bke-item-{{ $it['item_id'] ?? 'baru' }}-{{ $it['id'] }}-{{ $i }}">
                    <div class="row g-2 align-items-center">
                        <div class="col-12 col-md">
                            <div class="fw-medium">
                                {{ $it['nama'] }}
                                @unless ($it['item_id']) <span class="badge bg-green-lt ms-1">Baru</span> @endunless
                            </div>
                            <div class="small text-secondary">{{ $it['kode'] }} · Stok {{ $it['stok'] }} {{ $it['uom'] }}</div>
                        </div>
                        <div class="col col-md-3">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text">Jumlah</span>
                                <input type="number" min="1" id="qty_{{ $it['id'] }}" class="form-control @error("items.$i.qty") is-invalid @enderror" wire:model="items.{{ $i }}.qty">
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
                    Semua item dihapus. Saat disimpan, stok seluruh item dikembalikan.
                </div>
            @endforelse
        </div>
        <div class="card-footer d-flex">
            <button type="button" class="btn btn-success ms-auto" wire:loading.attr="disabled" wire:target="simpan"
                x-on:click="konfirmasi({ title: 'Simpan perubahan?', text: 'Stok barang akan disesuaikan dengan perubahan item.', confirmButtonText: 'Ya, Simpan' }).then(ok => ok && $wire.simpan())">
                <span wire:loading wire:target="simpan" class="spinner-border spinner-border-sm me-2"></span>
                <i wire:loading.remove wire:target="simpan" class="fas fa-save me-2"></i>Update Barang Keluar
            </button>
        </div>
    </div>
</div>
