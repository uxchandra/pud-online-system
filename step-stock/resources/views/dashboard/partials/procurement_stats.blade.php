{{-- dashboard/partials/procurement_stats.blade.php --}}
@php
    // [judul, kunci status (null = total), ikon, warna, keterangan]
    $kartuPb = [
        ['Total PB', null, 'fas fa-shopping-cart', 'dark', 'Total permintaan barang'],
        ['Pending', 'pending', 'fas fa-clock', 'yellow', 'Menunggu persetujuan Manager'],
        ['Approved', 'approved', 'fas fa-check', 'azure', 'Menunggu konfirmasi supplier'],
        ['Open', 'open', 'fas fa-folder-open', 'primary', 'Menunggu detail pengiriman'],
        ['Partial', 'partial', 'fas fa-truck', 'orange', 'Pengiriman sebagian'],
        ['Completed', 'completed', 'fas fa-check-circle', 'green', 'Permintaan selesai'],
    ];
@endphp

<div class="row row-cards">
    @foreach ($kartuPb as [$judul, $status, $ikon, $warna, $keterangan])
        <div class="col-sm-6 col-xl-4">
            <x-ui.stat :judul="$judul" :nilai="$status ? $pbStatusCounts[$status] : $totalPb" :ikon="$ikon" :warna="$warna" :href="route('pb-in.index')">
                @if ($status)
                    {{ $pbStatusPercentages[$status] }}% dari total PB ·
                @endif
                {{ $keterangan }}
            </x-ui.stat>
        </div>
    @endforeach
</div>
