<div>
    <x-ui.page-header :judul="$pb ? 'Revisi PB ' . $pb->nomor_pb : 'Buat Permintaan Barang (PB)'" pretitle="Transaksi In">
        <x-slot:aksi>
            <a href="{{ route('pb-in.index') }}" class="btn" wire:navigate><i class="fas fa-arrow-left me-2"></i> Kembali</a>
        </x-slot:aksi>
    </x-ui.page-header>

    @if ($pb && $pb->status !== 'pending')
        <div class="alert alert-warning mb-3">
            <i class="fas fa-exclamation-triangle me-2"></i>
            PB ini sudah berstatus <strong>{{ $pb->status }}</strong>. Barang yang ditambahkan mengikuti status tersebut.
        </div>
    @endif

    <div class="card mb-3">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label required">Nomor PB</label>
                    <input type="text" maxlength="50" class="form-control @error('nomor_pb') is-invalid @enderror" wire:model="nomor_pb" placeholder="Contoh: PB NO.0044">
                    @error('nomor_pb') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-8">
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
            <h3 class="card-title">Barang yang Diajukan</h3>
            <div class="card-actions"><span class="badge bg-blue-lt">{{ count($items) }} barang</span></div>
        </div>
        @error('items') <div class="alert alert-danger m-3 mb-0">{{ $message }}</div> @enderror
        <div class="table-responsive">
            <table class="table card-table table-vcenter table-app">
                <thead>
                    <tr>
                        <th>Barang</th>
                        <th class="text-end">Min</th>
                        <th class="text-end">Stok</th>
                        <th class="text-end">Max</th>
                        <th class="text-center" style="width: 180px">Jumlah Diajukan</th>
                        <th class="w-1"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($items as $i => $it)
                        <tr wire:key="pb-item-{{ $it['id'] }}-{{ $i }}">
                            <td>
                                <div class="fw-medium">{{ $it['nama'] }}</div>
                                <div class="small text-secondary">{{ $it['kode'] }}</div>
                            </td>
                            <td class="col-angka text-secondary">{{ $it['min'] }}</td>
                            <td class="col-angka {{ $it['stok'] <= $it['min'] ? 'text-danger fw-bold' : '' }}">{{ $it['stok'] }}</td>
                            <td class="col-angka text-secondary">{{ $it['max'] }}</td>
                            <td>
                                <div class="input-group input-group-sm">
                                    <input type="number" min="1" id="qty_{{ $it['id'] }}" class="form-control text-center @error("items.$i.qty") is-invalid @enderror" wire:model="items.{{ $i }}.qty">
                                    <span class="input-group-text">{{ $it['uom'] ?: '-' }}</span>
                                </div>
                                @error("items.$i.qty") <div class="text-danger small">{{ $message }}</div> @enderror
                            </td>
                            <td>
                                <button type="button" class="btn btn-sm btn-icon btn-ghost-danger" title="Hapus" wire:click="hapusItem({{ $it['id'] }})"><i class="fas fa-trash"></i></button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-secondary py-5">Belum ada barang. Cari atau scan barang di atas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer d-flex">
            <button type="button" class="btn btn-primary ms-auto" wire:click="simpan" wire:loading.attr="disabled" wire:target="simpan">
                <span wire:loading wire:target="simpan" class="spinner-border spinner-border-sm me-2"></span>
                <i wire:loading.remove wire:target="simpan" class="fas fa-save me-2"></i>{{ $pb ? 'Simpan Revisi' : 'Simpan PB' }}
            </button>
        </div>
    </div>
</div>
