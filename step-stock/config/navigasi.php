<?php

/*
 * Halaman yang boleh dibuka lewat wire:navigate (tanpa reload penuh).
 * Halaman lain (print, dll) selalu dimuat ulang penuh.
 */
return [

    'tabler' => [
        'halaman' => [
            '/dashboard',
            '/spending-dashboard',
            '/procurement-dashboard',
            '/supplier',
            '/barang',
            '/jenis-barang',
            '/department',
            '/budget-dept',
            '/purchase-order',
            '/pb-in',
            '/control-pb',
            '/penerimaan-pb',
            '/barang-masuk',
            '/barang-ng',
            '/barang-keluar',
            '/orders',
            '/laporan-stok',
            '/laporan-barang-masuk',
            '/laporan-barang-keluar',
            '/laporan-permintaan-department',
            '/laporan-budgeting',
            '/laporan-budgeting/detail',
            '/laporan-permintaan',
            '/history-stok',
            '/history-orders',
            '/history-control-pb',
            '/permissions',
            '/barang-division',
            '/data-pengguna',
            '/account-supplier',
            '/hak-akses',
            '/activity-logs',
            '/master-event',
            '/sto-items',
            '/scan-label',
            '/mobile-dashboard',
            '/scan-sj',
            '/scan-sj/scan',
            '/barang-masuk/create',
            '/barang-ng/create',
            '/barang-keluar/create',
            '/orders/create',
            '/purchase-order/create',
            '/delivery',
            '/pb-in/create',
            '/profile',
        ],
        'awalan' => [
            '/laporan-permintaan-department/',
            '/orders/', // edit, scan, tolak item, return ({id} di URL)
        ],
    ],

];
