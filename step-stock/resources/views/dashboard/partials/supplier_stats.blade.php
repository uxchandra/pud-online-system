{{-- dashboard/partials/supplier_stats.blade.php --}}
<div class="alert alert-warning mb-3" role="alert">
    <div class="d-flex">
        <div><i class="fas fa-exclamation-triangle me-2"></i></div>
        <div>
            <h4 class="alert-title">Perhatian</h4>
            <div class="text-secondary">Setelah melakukan pengiriman barang, mohon segera melakukan proses penagihan/invoice.</div>
        </div>
    </div>
</div>

<div class="row row-cards">
    <div class="col-sm-6 col-lg-3">
        <x-ui.stat judul="Total PO" :nilai="$supplierStats['total'] ?? 0" ikon="fas fa-file-invoice" warna="azure" :href="route('purchase-order.index')" />
    </div>
    <div class="col-sm-6 col-lg-3">
        <x-ui.stat judul="Open" :nilai="$supplierStats['sent'] ?? 0" ikon="fas fa-clock" warna="green" :href="route('purchase-order.index', ['status' => 'open'])" />
    </div>
    <div class="col-sm-6 col-lg-3">
        <x-ui.stat judul="Partial" :nilai="$supplierStats['partial'] ?? 0" ikon="fas fa-clipboard-list" warna="orange" :href="route('purchase-order.index', ['status' => 'partial'])" />
    </div>
    <div class="col-sm-6 col-lg-3">
        <x-ui.stat judul="Completed" :nilai="$supplierStats['completed'] ?? 0" ikon="fas fa-check-circle" warna="primary" :href="route('purchase-order.index', ['status' => 'completed'])" />
    </div>
</div>
