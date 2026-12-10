<?php

namespace App\Support;

/**
 * Struktur menu sidebar per role (dipakai layout Tabler).
 * Item: ['label', 'url', 'ikon', 'badge' => id elemen badge notifikasi (opsional)]
 * Grup: ['label', 'ikon', 'id', 'items' => [...]] ; Judul: ['judul' => '...']
 */
class Menu
{
    public static function untuk(string $role): array
    {
        if ($role === 'admin scanner') {
            return [
                ['label' => 'Dashboard', 'url' => '/mobile-dashboard', 'ikon' => 'fa-tachometer-alt'],
                ['judul' => 'Scan'],
                ['label' => 'Barang Masuk', 'url' => '/barang-masuk', 'ikon' => 'fa-file-import'],
                ['label' => 'Barang Keluar', 'url' => '/barang-keluar', 'ikon' => 'fa-file-export'],
                ['label' => 'Barang NG', 'url' => '/barang-ng', 'ikon' => 'fa-exclamation-triangle'],
                ['label' => 'Permintaan', 'url' => '/orders', 'ikon' => 'fa-box'],
                ['label' => 'STO', 'url' => '/scan-label', 'ikon' => 'fa-tag'],
            ];
        }

        if (in_array($role, ['admin divisi', 'kepala divisi'])) {
            return [
                ['label' => 'Dashboard', 'url' => '/dashboard', 'ikon' => 'fa-tachometer-alt'],
                ['judul' => 'Permintaan Barang'],
                ['label' => 'Data Barang', 'url' => '/barang-division', 'ikon' => 'fa-cubes'],
                ['label' => 'Permintaan Barang', 'url' => '/orders', 'ikon' => 'fa-arrow-up', 'badge' => 'pbDivisionBadge'],
                ['label' => 'Laporan Permintaan', 'url' => '/laporan-permintaan', 'ikon' => 'fa-file-alt'],
            ];
        }

        if ($role === 'supplier') {
            return [
                ['label' => 'Dashboard', 'url' => '/dashboard', 'ikon' => 'fa-tachometer-alt'],
                ['judul' => 'Transaksi'],
                ['label' => 'Purchase Order', 'url' => '/purchase-order', 'ikon' => 'fa-file-invoice'],
                ['label' => 'History', 'url' => '/delivery', 'ikon' => 'fa-truck'],
            ];
        }

        if (!in_array($role, ['superadmin', 'kepala gudang', 'admin gudang', 'manager', 'staff'])) {
            return [];
        }

        $menu = [
            ['label' => 'Dashboard', 'ikon' => 'fa-tachometer-alt', 'id' => 'dashboard', 'items' => [
                ['label' => 'Inventory', 'url' => '/dashboard'],
                ['label' => 'Spending', 'url' => '/spending-dashboard'],
                ['label' => 'Procurement', 'url' => '/procurement-dashboard'],
            ]],
            ['label' => 'Data Master', 'ikon' => 'fa-database', 'id' => 'data-master', 'items' => [
                ['label' => 'Data Barang', 'url' => '/barang'],
                ['label' => 'Kategori', 'url' => '/jenis-barang'],
                ['label' => 'Departemen', 'url' => '/department'],
                ['label' => 'Supplier', 'url' => '/supplier'],
                ['label' => 'Budget Dept', 'url' => '/budget-dept'],
            ]],
            ['label' => 'Transaksi In', 'ikon' => 'fa-sign-in-alt', 'id' => 'transaksi-in', 'badge' => 'totalTransaksiInBadge', 'items' => [
                ['label' => 'Purchase Order', 'url' => '/purchase-order'],
                ['label' => 'Permintaan', 'url' => '/pb-in', 'badge' => 'pbInBadge'],
                ['label' => 'Control PB', 'url' => '/control-pb'],
                ['label' => 'Barang Masuk', 'url' => '/penerimaan-pb'],
                ['label' => 'Scan Surat Jalan', 'url' => '/scan-sj'],
                // Dinonaktifkan: diganti menu Barang Masuk di atas. Halaman /barang-masuk tetap dipakai handheld scanner.
                // ['label' => 'Barang Masuk (Lama)', 'url' => '/barang-masuk'],
            ]],
            ['label' => 'Transaksi Out', 'ikon' => 'fa-sign-out-alt', 'id' => 'transaksi-out', 'badge' => 'totalTransaksiOutBadge', 'items' => [
                ['label' => 'Barang NG', 'url' => '/barang-ng'],
                ['label' => 'Barang Keluar', 'url' => '/barang-keluar'],
                ['label' => 'Permintaan', 'url' => '/orders', 'badge' => 'pbOutBadge'],
            ]],
            ['label' => 'STO', 'ikon' => 'fa-warehouse', 'id' => 'sto', 'items' => [
                ['label' => 'Master Event', 'url' => '/master-event'],
                ['label' => 'Scan Label', 'url' => '/scan-label'],
                ['label' => 'STO Items', 'url' => '/sto-items'],
            ]],
            ['label' => 'Laporan', 'ikon' => 'fa-chart-bar', 'id' => 'laporan', 'items' => [
                ['label' => 'Stok', 'url' => '/laporan-stok'],
                ['label' => 'Barang Masuk', 'url' => '/laporan-barang-masuk'],
                ['label' => 'Barang Keluar', 'url' => '/laporan-barang-keluar'],
                ['label' => 'Permintaan', 'url' => '/laporan-permintaan-department'],
                ['label' => 'Budgeting', 'url' => '/laporan-budgeting'],
            ]],
            ['label' => 'History', 'ikon' => 'fa-history', 'id' => 'history', 'items' => [
                ['label' => 'Permintaan Barang', 'url' => '/history-orders'],
                ['label' => 'STO', 'url' => '/history-stok'],
                ['label' => 'Control PB', 'url' => '/history-control-pb'],
            ]],
        ];

        if ($role === 'superadmin') {
            $menu[] = ['label' => 'Manajemen User', 'ikon' => 'fa-user-shield', 'id' => 'manajemen-user', 'items' => [
                ['label' => 'Users', 'url' => '/data-pengguna'],
                ['label' => 'Supplier', 'url' => '/account-supplier'],
                ['label' => 'Roles', 'url' => '/hak-akses'],
                ['label' => 'Activity Log', 'url' => '/activity-logs'],
            ]];
            $menu[] = ['label' => 'Permissions', 'url' => '/permissions', 'ikon' => 'fa-lock'];
        }

        return $menu;
    }

    /**
     * URL menu aktif untuk path saat ini (cocok persis, atau awalan untuk halaman turunan).
     */
    public static function aktif(string $url): bool
    {
        $path = '/' . ltrim(request()->path(), '/');

        return $path === $url || str_starts_with($path, rtrim($url, '/') . '/');
    }
}
