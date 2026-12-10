@php
    $userRole = auth()->user()->role->role;
    $peranGudang = in_array($userRole, ['kepala gudang', 'admin gudang', 'superadmin', 'manager', 'staff']);
    $peranDivisi = in_array($userRole, ['admin divisi', 'kepala divisi']);

    // Pemberitahuan per role: [jenis alert, [[teks, url], ...]]
    $pemberitahuan = [];
    if ($userRole === 'kepala gudang') {
        if ($orders->count() > 0) {
            $pemberitahuan[] = ["Terdapat {$orders->count()} permintaan barang menunggu persetujuan Anda", route('orders.index')];
        }
        if (isset($pendingPbIns) && $pendingPbIns->count() > 0) {
            $pemberitahuan[] = ["Terdapat {$pendingPbIns->count()} PB gudang menunggu persetujuan Anda", route('pb-in.index')];
        }
    } elseif ($userRole === 'kepala divisi' && $ordersKadiv->count() > 0) {
        $pemberitahuan[] = ["Terdapat {$ordersKadiv->count()} permintaan barang menunggu persetujuan Anda", route('orders.index')];
    } elseif ($userRole === 'admin divisi' && $ordersReady->count() > 0) {
        $pemberitahuan[] = ["Terdapat {$ordersReady->count()} permintaan barang siap diambil. Silakan ambil di gudang.", route('orders.index')];
    } elseif ($userRole === 'admin gudang' && $ordersAdmin->count() > 0) {
        $pemberitahuan[] = ["Terdapat {$ordersAdmin->count()} permintaan barang siap untuk diproses", route('orders.index')];
    }
    $jenisAlert = $userRole === 'admin divisi' ? 'success' : 'info';
@endphp

<div>
    <x-ui.page-header :judul="$peranGudang ? 'Inventory Overview' : 'Dashboard'" pretitle="Selamat datang, {{ auth()->user()->name }}" />

    @if ($pemberitahuan)
        <div class="alert alert-{{ $jenisAlert }} mb-3" role="alert">
            <div class="d-flex">
                <div><i class="fas fa-{{ $jenisAlert === 'success' ? 'check' : 'bell' }} me-2"></i></div>
                <div>
                    @foreach ($pemberitahuan as [$teks, $url])
                        <div>{{ $teks }} — <a href="{{ $url }}" class="alert-link">Lihat Detail</a></div>
                    @endforeach
                </div>
            </div>
        </div>
    @elseif ($userRole === 'kepala gudang')
        <div class="alert alert-info mb-3" role="alert">
            <i class="fas fa-check-circle me-2"></i> Tidak ada permintaan barang yang perlu Anda approve saat ini.
        </div>
    @endif

    @if ($peranGudang)
        @include('dashboard.partials.warehouse_admin_stats')
        @include('dashboard.partials.warehouse_charts')
    @endif

    @if ($peranDivisi)
        @include('dashboard.partials.division_stats')
        @include('dashboard.partials.division_charts')
    @endif

    @if ($userRole === 'supplier')
        @include('dashboard.partials.supplier_stats')
    @endif
</div>

{{-- Library grafik dimuat sekali lewat @assets; Livewire menunggu library siap sebelum menjalankan @script
     (juga saat dibuka lewat wire:navigate) --}}
@if ($peranGudang)
    @assets
        <script src="{{ asset('assets/vendor/chartjs/chart.umd.min.js') }}"></script>
    @endassets
@elseif ($peranDivisi)
    @assets
        <script src="{{ asset('assets/vendor/apexcharts/apexcharts.min.js') }}"></script>
    @endassets
@endif

@if ($peranGudang || $peranDivisi)
    @script
        @if ($peranGudang)
            @include('dashboard.scripts.warehouse_charts')
        @else
            @include('dashboard.scripts.division_charts')
        @endif
    @endscript
@endif
