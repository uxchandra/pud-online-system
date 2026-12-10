@php
    // Ikon arah urutan untuk header kolom yang bisa diklik
    $ikonUrut = fn ($field) => $sortField === $field ? '<i class="fas fa-sort-' . ($sortDir === 'asc' ? 'up' : 'down') . ' ms-1"></i>' : '';
@endphp

<div>
    <x-ui.page-header judul="Laporan Barang Keluar" pretitle="Laporan">
        <x-slot:aksi>
            <a href="{{ url('/laporan-barang-keluar/export-excel') . ($queryFilter ? '?' . $queryFilter : '') }}" class="btn btn-success">
                <i class="fas fa-file-excel me-2"></i> Export Excel
            </a>
            <a href="{{ url('/laporan-barang-keluar/print-barang-keluar') . ($queryFilter ? '?' . $queryFilter : '') }}" target="_blank" class="btn btn-primary">
                <i class="fas fa-print me-2"></i> Print PDF
            </a>
        </x-slot:aksi>
    </x-ui.page-header>

    @include('livewire.partials.filter-laporan-transaksi')

    <x-ui.tabel-card :paginator="$rows" target="terapkanFilter, resetFilter, search, perPage, sortBy, gotoPage, nextPage, previousPage">
        <x-slot:toolbar>
            <x-ui.toolbar :opsi="[10, 25, 50, 100, 500]" :semua="true" cari="Cari nama barang / department..." />
        </x-slot:toolbar>

        <table class="table card-table table-vcenter table-app">
            <thead>
                <tr>
                    <th class="w-1">No</th>
                    <th class="bisa-urut" wire:click="sortBy('tanggal')">Tanggal Keluar {!! $ikonUrut('tanggal') !!}</th>
                    <th class="bisa-urut" wire:click="sortBy('department')">Department {!! $ikonUrut('department') !!}</th>
                    <th class="bisa-urut" wire:click="sortBy('nama')">Nama Barang {!! $ikonUrut('nama') !!}</th>
                    <th class="text-end">Jumlah Keluar</th>
                    @if ($isApd)
                        <th>Keterangan</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr wire:key="lbk-{{ $row->id }}">
                        <td class="text-secondary">{{ $rows->firstItem() + $loop->index }}</td>
                        <td class="text-nowrap">{{ \Carbon\Carbon::parse($row->tanggal_keluar)->translatedFormat('d M Y') }}</td>
                        <td class="fw-medium">{{ $row->department_kode ?? '-' }}</td>
                        <td>{{ $row->nama_barang }}</td>
                        <td class="col-angka text-nowrap">{{ $row->jumlah_keluar }} {{ $row->uom }}</td>
                        @if ($isApd)
                            <td>{{ $keterangan[$row->order_id . '-' . $row->barang_id] ?? '-' }}</td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="{{ $isApd ? 6 : 5 }}" class="text-center text-secondary py-5">Tidak ada data yang sesuai</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-ui.tabel-card>
</div>
