{{-- dashboard/partials/warehouse_admin_stats.blade.php --}}
<div class="row row-cards mb-3">
    <div class="col-sm-6 col-lg-3">
        <x-ui.stat judul="Total Barang" :nilai="$barang" ikon="fas fa-cubes" warna="primary" :href="route('barang.index')" />
    </div>
    <div class="col-sm-6 col-lg-3">
        <x-ui.stat judul="Barang Masuk" :nilai="$barangMasuk" ikon="fas fa-file-import" warna="green" :href="route('barang-masuk.index')" />
    </div>
    <div class="col-sm-6 col-lg-3">
        <x-ui.stat judul="Barang Keluar" :nilai="$barangKeluar" ikon="fas fa-file-export" warna="orange" :href="route('barang-keluar.index')" />
    </div>
    <div class="col-sm-6 col-lg-3">
        <x-ui.stat judul="Pengguna" :nilai="$userCount" ikon="fas fa-user" warna="azure" :href="auth()->user()->role->role === 'superadmin' ? route('data-pengguna.index') : null" />
    </div>
</div>
