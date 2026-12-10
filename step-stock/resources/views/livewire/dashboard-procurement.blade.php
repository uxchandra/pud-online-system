<div>
    <x-ui.page-header judul="Procurement Overview" pretitle="Dashboard" />

    @if (in_array(auth()->user()->role->role, ['kepala gudang', 'admin gudang', 'superadmin', 'manager', 'staff']))
        @include('dashboard.partials.procurement_stats')
    @endif
</div>
