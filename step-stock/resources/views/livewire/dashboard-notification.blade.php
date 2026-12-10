<div wire:poll.5000ms class="col-12">
    @if (auth()->user()->role->role === 'kepala gudang')
        @if ($ordersCount == 0)
            <div class="alert alert-info d-flex align-items-center" role="alert">
                <i class="fas fa-info-circle mr-2"></i>
                Tidak ada permintaan barang yang perlu Anda approve saat ini.
            </div>
        @else
            <div class="alert alert-info d-flex align-items-center" role="alert">
                <i class="fas fa-info-circle mr-2"></i>
                Terdapat {{ $ordersCount }} permintaan barang menunggu persetujuan Anda
                <a href="{{ route('orders.index') }}" class="ml-1" style="color: #0000e6; text-decoration: underline;">Lihat Detail</a>
            </div>
        @endif

    @elseif (auth()->user()->role->role === 'kepala divisi')
        @if ($ordersKadivCount == 0 && $ordersReadyCount == 0)
            <div class="alert alert-info d-flex align-items-center" role="alert">
                <i class="fas fa-info-circle mr-2"></i>
                Tidak ada permintaan barang yang perlu Anda approve saat ini.
            </div>
        @else
            @if ($ordersKadivCount > 0)
                <div class="alert alert-info d-flex align-items-center" role="alert">
                    <i class="fas fa-info-circle mr-2"></i>
                    Terdapat {{ $ordersKadivCount }} permintaan barang menunggu persetujuan Anda
                    <a href="{{ route('orders.index') }}" class="ml-1" style="color: #0000e6; text-decoration: underline;">Lihat Detail</a>
                </div>
            @endif
        @endif

    @elseif (auth()->user()->role->role === 'admin divisi')
        @if ($ordersReadyCount == 0)
            <div class="alert alert-info d-flex align-items-center" role="alert">
                <i class="fas fa-info-circle mr-2"></i>
                Tidak ada barang yang siap diambil saat ini.
            </div>
        @else
            <div class="alert alert-success d-flex align-items-center" role="alert">
                <i class="fas fa-check-circle mr-2"></i>
                Terdapat {{ $ordersReadyCount }} permintaan barang siap diambil. Silakan ambil di gudang.
                <a href="{{ route('orders.index') }}" class="ml-1" style="color: #0000e6; text-decoration: underline;">Lihat Detail</a>
            </div>
        @endif

    @elseif (auth()->user()->role->role === 'admin gudang')
        @if ($ordersAdminCount == 0)
            <div class="alert alert-info d-flex align-items-center" role="alert">
                <i class="fas fa-info-circle mr-2"></i>
                Tidak ada permintaan barang yang perlu diproses
            </div>
        @else
            <div class="alert alert-info d-flex align-items-center" role="alert">
                <i class="fas fa-info-circle mr-2"></i>
                Terdapat {{ $ordersAdminCount }} permintaan barang siap untuk diproses
                <a href="{{ route('orders.index') }}" class="ml-1" style="color: #0000e6; text-decoration: underline;">Lihat Detail</a>
            </div>
        @endif
    @endif
</div>