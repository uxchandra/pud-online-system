@php
    $rupiah = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
    $ikonUrut = fn ($field) => $sortField === $field ? '<i class="fas fa-sort-' . ($sortDir === 'asc' ? 'up' : 'down') . ' ms-1"></i>' : '';
@endphp

<div>
    <div class="page-header d-print-none mb-3">
        <div class="row g-2 align-items-center">
            <div class="col">
                <ol class="breadcrumb breadcrumb-arrows mb-1">
                    <li class="breadcrumb-item"><a href="/laporan-budgeting" wire:navigate>Laporan Budgeting</a></li>
                    <li class="breadcrumb-item active">Detail</li>
                </ol>
                <h2 class="page-title">Detail Anggaran Departemen{{ $department ? ' — ' . $department->kode : '' }}</h2>
            </div>
            <div class="col-12 col-md-auto ms-md-auto">
                <div class="btn-list">
                    <a href="/laporan-budgeting" class="btn" wire:navigate>
                        <i class="fas fa-arrow-left me-2"></i> Kembali
                    </a>
                    @if ($siap)
                        <a href="{{ url('/laporan-budgeting/export-excel') . '?' . http_build_query(['department_id' => $departmentId, 'periode' => $periode]) }}"
                            class="btn btn-success">
                            <i class="fas fa-file-excel me-2"></i> Export Excel
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <form wire:submit="tampilkan" class="row g-3 align-items-end">
                <div class="col-md-5 col-lg-4">
                    <label class="form-label required">Departemen</label>
                    <select class="form-select" wire:model="departmentInput">
                        <option value="">— Pilih Departemen —</option>
                        @foreach ($departments as $dept)
                            <option value="{{ $dept->id }}">{{ $dept->kode }} – {{ $dept->nama_departemen }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 col-lg-2">
                    <label class="form-label required">Periode (Tahun)</label>
                    <select class="form-select" wire:model="periodeInput">
                        <option value="">— Pilih Tahun —</option>
                        @foreach ($periodes as $p)
                            <option value="{{ $p }}">{{ $p }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-auto">
                    <button type="submit" class="btn btn-primary w-100">
                        <span wire:loading wire:target="tampilkan" class="spinner-border spinner-border-sm me-2"></span>
                        <i wire:loading.remove wire:target="tampilkan" class="fas fa-search me-2"></i>Tampilkan
                    </button>
                </div>
            </form>
        </div>
    </div>

    @if ($siap && !$ringkasan)
        <div class="alert alert-warning">Budget tidak ditemukan untuk department dan periode yang dipilih.</div>
    @elseif ($siap)
        <div class="row row-cards mb-3">
            @foreach ([
                ['Anggaran Awal', $rupiah($ringkasan['saldo_awal']), ''],
                ['Total Pengeluaran', $rupiah($ringkasan['total_spent']), 'text-danger'],
                ['Saldo Tersisa', $rupiah($ringkasan['saldo_sisa']), 'text-success'],
                ['Penyerapan', $ringkasan['persen'] . '%', ''],
            ] as [$judul, $nilai, $kelas])
                <div class="col-sm-6 col-lg-3">
                    <div class="card card-sm">
                        <div class="card-body">
                            <div class="subheader">{{ $judul }}</div>
                            <div class="h2 mb-0 mt-1 {{ $kelas }}">{{ $nilai }}</div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="card mb-3">
            <div class="card-header">
                <h3 class="card-title">
                    Progress Penyerapan — <span class="text-primary">{{ $department->kode }} - {{ $department->nama_departemen }}</span>
                </h3>
                <div class="card-actions text-secondary small">{{ $ringkasan['total_orders'] }} permintaan disetujui</div>
            </div>
            <div class="card-body">
                <div class="d-flex justify-content-between small mb-1">
                    <span class="text-secondary">Rp 0</span>
                    <span class="fw-medium">{{ $rupiah($ringkasan['saldo_awal']) }}</span>
                </div>
                <div class="progress progress-lg mb-3" style="height: 1.25rem">
                    {{-- Label di dalam bar hanya kalau bar cukup lebar --}}
                    <div class="progress-bar {{ $ringkasan['warna'] }}" role="progressbar" style="width: {{ min($ringkasan['persen'], 100) }}%">
                        {{ $ringkasan['persen'] >= 8 ? $ringkasan['persen'] . '%' : '' }}
                    </div>
                </div>
                <div class="row text-center">
                    <div class="col-6">
                        <div class="small text-secondary">Pengeluaran</div>
                        <div class="fw-bold text-danger">{{ $rupiah($ringkasan['total_spent']) }}</div>
                    </div>
                    <div class="col-6">
                        <div class="small text-secondary">Sisa Anggaran</div>
                        <div class="fw-bold text-success">{{ $rupiah($ringkasan['saldo_sisa']) }}</div>
                    </div>
                </div>
            </div>
        </div>

        <h3 class="mb-2">Rincian Permintaan Barang</h3>
        <x-ui.tabel-card :paginator="$rows" target="tampilkan, search, perPage, sortBy, gotoPage, nextPage, previousPage">
            <x-slot:toolbar>
                <x-ui.toolbar :opsi="[10, 25, 50, 100, 500]" :semua="true" cari="Cari nama barang..." />
            </x-slot:toolbar>

            <table class="table card-table table-vcenter table-app">
                <thead>
                    <tr>
                        <th class="w-1">No</th>
                        <th class="bisa-urut" wire:click="sortBy('tanggal')">Tanggal {!! $ikonUrut('tanggal') !!}</th>
                        <th class="bisa-urut" wire:click="sortBy('nama')">Nama Barang {!! $ikonUrut('nama') !!}</th>
                        <th class="bisa-urut text-end" wire:click="sortBy('qty')">Qty {!! $ikonUrut('qty') !!}</th>
                        <th class="bisa-urut text-end" wire:click="sortBy('harga')">Harga Satuan {!! $ikonUrut('harga') !!}</th>
                        <th class="bisa-urut text-end" wire:click="sortBy('total')">Total Harga {!! $ikonUrut('total') !!}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr wire:key="bd-{{ $row->id }}">
                            <td class="text-secondary">{{ $rows->firstItem() + $loop->index }}</td>
                            <td class="text-nowrap">{{ \Carbon\Carbon::parse($row->created_at)->translatedFormat('d M Y') }}</td>
                            <td>{{ $row->nama_barang }}</td>
                            <td class="col-angka">{{ $row->quantity }}</td>
                            <td class="col-angka text-nowrap">{{ $rupiah($row->harga) }}</td>
                            <td class="col-angka text-nowrap fw-medium">{{ $rupiah($row->total_harga) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-secondary py-5">Tidak ada data yang sesuai</td></tr>
                    @endforelse
                </tbody>
            </table>
        </x-ui.tabel-card>
    @endif
</div>

@script
<script>
    $wire.on('budgeting-notify', ({ icon, title, message }) => notifikasi(icon, message, title));
</script>
@endscript
