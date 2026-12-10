{{--
    Form filter laporan transaksi (dipakai komponen yang memakai trait FilterLaporanTransaksi).
    Variabel: $jenisList, $departments (opsional, null = tanpa filter department)
--}}
<div class="card mb-3">
    <div class="card-body">
        <form wire:submit="terapkanFilter">
            <div class="row g-3 align-items-end">
                <div class="col-sm-6 col-lg-2">
                    <label class="form-label">Tanggal Mulai</label>
                    <input type="date" class="form-control @error('tanggalMulai') is-invalid @enderror" wire:model="tanggalMulai">
                </div>
                <div class="col-sm-6 col-lg-2">
                    <label class="form-label">Tanggal Selesai</label>
                    <input type="date" class="form-control" wire:model="tanggalSelesai">
                </div>
                @isset($departments)
                    <div class="col-sm-6 col-lg">
                        <label class="form-label">Department</label>
                        <select class="form-select" wire:model="departmentId">
                            <option value="">Semua Department</option>
                            <option value="null">-</option>
                            @foreach ($departments as $d)
                                <option value="{{ $d->id }}">{{ $d->kode }}</option>
                            @endforeach
                        </select>
                    </div>
                @endisset
                <div class="col-sm-6 col-lg">
                    <label class="form-label">Kategori</label>
                    <select class="form-select" wire:model="jenisId">
                        <option value="">Semua Kategori</option>
                        @foreach ($jenisList as $j)
                            <option value="{{ $j->id }}">{{ $j->jenis_barang }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-lg-auto">
                    <div class="btn-list">
                        <button type="submit" class="btn btn-primary">
                            <span wire:loading wire:target="terapkanFilter" class="spinner-border spinner-border-sm me-2"></span>
                            <i wire:loading.remove wire:target="terapkanFilter" class="fas fa-filter me-2"></i>Terapkan
                        </button>
                        <button type="button" class="btn" wire:click="resetFilter">
                            <i class="fas fa-undo me-2"></i>Reset
                        </button>
                    </div>
                </div>
            </div>
            @error('tanggalMulai') <div class="text-danger small mt-2">{{ $message }}</div> @enderror
        </form>
    </div>
</div>
