{{-- dashboard/partials/warehouse_charts.blade.php --}}
<div class="row row-cards">
    {{-- Grafik Barang --}}
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header">
                <h3 class="card-title">Transaksi Barang Masuk & Keluar</h3>
                <div class="card-actions small text-secondary">6 bulan terakhir</div>
            </div>
            <div class="card-body">
                <div style="height: 300px"><canvas id="summaryChart"></canvas></div>
            </div>
        </div>
    </div>

    {{-- Tabel Stok Minimum --}}
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header">
                <h3 class="card-title">Stok Mencapai Batas Minimum</h3>
                <div class="card-actions">
                    <a href="{{ url('/laporan-stok?filter=minimum') }}" class="btn btn-sm">Lihat Semua</a>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table card-table table-vcenter table-app">
                    <thead>
                        <tr>
                            <th>Barang</th>
                            <th class="text-end">Stok</th>
                            <th class="text-end">Min</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($barangMinimum as $item)
                            <tr>
                                <td>
                                    <div class="fw-medium">{{ $item->nama_barang }}</div>
                                    <div class="small text-secondary">{{ $item->kode }}</div>
                                </td>
                                <td class="text-end">
                                    <span class="badge {{ $item->status_stok === 'danger' ? 'bg-red-lt' : 'bg-yellow-lt' }}">{{ $item->stok }}</span>
                                </td>
                                <td class="col-angka text-secondary">{{ $item->stok_minimum }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="text-center text-secondary py-5">Semua stok di atas batas minimum</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
