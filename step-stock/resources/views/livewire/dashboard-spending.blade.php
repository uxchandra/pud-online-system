@php $peranGudang = in_array(auth()->user()->role->role, ['kepala gudang', 'admin gudang', 'superadmin', 'manager', 'staff']); @endphp

<div>
    <x-ui.page-header judul="Department Spending" pretitle="Dashboard" />

    @if ($peranGudang)
        @include('dashboard.partials.spending_stats')
        @include('dashboard.partials.spending_charts')
    @endif
</div>

{{-- ApexCharts dimuat sekali lewat @assets; Livewire menunggu library siap sebelum menjalankan @script --}}
@if ($peranGudang)
    @assets
        <script src="{{ asset('assets/vendor/apexcharts/apexcharts.min.js') }}"></script>
    @endassets

    @script
        @include('dashboard.scripts.spending_charts')
    @endscript
@endif
