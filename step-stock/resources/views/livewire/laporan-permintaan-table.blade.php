<div>
    <x-ui.page-header judul="Laporan Permintaan Barang" pretitle="Laporan">
        <x-slot:aksi>
            <a href="{{ url('/laporan-permintaan/print') . ($queryFilter ? '?' . $queryFilter : '') }}" target="_blank" class="btn btn-primary">
                <i class="fas fa-print me-2"></i> Print PDF
            </a>
        </x-slot:aksi>
    </x-ui.page-header>

    <div class="card mb-3">
        <div class="card-body">
            <form wire:submit="terapkanFilter" class="row g-3 align-items-end">
                <div class="col-sm-6 col-lg">
                    <label class="form-label">Tanggal Mulai</label>
                    <input type="date" class="form-control" wire:model="tanggalMulai">
                </div>
                <div class="col-sm-6 col-lg">
                    <label class="form-label">Tanggal Selesai</label>
                    <input type="date" class="form-control" wire:model="tanggalSelesai">
                </div>
                @if ($tampilDept)
                    <div class="col-lg-4">
                        <label class="form-label">Department</label>
                        <select class="form-select" wire:model="departmentId">
                            <option value="">Semua Department</option>
                            @foreach ($departments as $department)
                                <option value="{{ $department->id }}">{{ $department->kode }} - {{ $department->nama_departemen }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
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
            </form>
        </div>
    </div>

    <x-ui.tabel-card :paginator="$rows" target="terapkanFilter, resetFilter, search, perPage, urutTanggal, gotoPage, nextPage, previousPage">
        <x-slot:toolbar>
            <x-ui.toolbar :semua="true" cari="Cari nama barang..." />
        </x-slot:toolbar>

        <table class="table card-table table-vcenter table-app">
            <thead>
                <tr>
                    <th class="w-1">No</th>
                    <th class="bisa-urut" wire:click="urutTanggal">
                        Tanggal Permintaan <i class="fas fa-sort-{{ $sortDir === 'asc' ? 'up' : 'down' }} ms-1"></i>
                    </th>
                    @if ($tampilDept)
                        <th>Department</th>
                    @endif
                    <th>Nama Barang</th>
                    <th class="text-end">Jumlah Permintaan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr wire:key="lp-{{ $row->id }}">
                        <td class="text-secondary">{{ $rows->firstItem() + $loop->index }}</td>
                        <td class="text-nowrap">{{ \Carbon\Carbon::parse($row->created_at)->translatedFormat('d M Y') }}</td>
                        @if ($tampilDept)
                            <td class="fw-medium">{{ $row->department_kode }}</td>
                        @endif
                        <td>{{ $row->nama_barang }}</td>
                        <td class="col-angka">{{ $row->quantity }}</td>
                    </tr>
                @empty
                    <tr><td colspan="{{ $tampilDept ? 5 : 4 }}" class="text-center text-secondary py-5">Tidak ada data yang tersedia.</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-ui.tabel-card>
</div>
