{{-- dashboard/partials/division_stats.blade.php --}}
@php $banyakDept = isset($userDepartments) && $userDepartments->count() > 1; @endphp

<div class="row row-cards mb-3">
    <div class="col-sm-6 col-lg-3">
        <x-ui.stat judul="Total Permintaan" :nilai="$permintaanPending + $permintaanProses + $permintaanSelesai" ikon="fas fa-file-alt" warna="primary" :href="route('orders.index')">
            @if ($banyakDept)
                <i class="fas fa-building me-1"></i>{{ $userDepartments->pluck('kode')->join(', ') }}
            @endif
        </x-ui.stat>
    </div>
    <div class="col-sm-6 col-lg-3">
        <x-ui.stat judul="Pending" :nilai="$permintaanPending" ikon="fas fa-clock" warna="yellow" :href="route('orders.index')" />
    </div>
    <div class="col-sm-6 col-lg-3">
        <x-ui.stat judul="Diproses" :nilai="$permintaanProses" ikon="fas fa-spinner" warna="azure" :href="route('orders.index')" />
    </div>
    <div class="col-sm-6 col-lg-3">
        <x-ui.stat judul="Selesai" :nilai="$permintaanSelesai" ikon="fas fa-check" warna="green" :href="route('orders.index')" />
    </div>
</div>
