<?php

return [
    /*
    | Sinkronisasi PB dengan sistem invoice (hosting Rumahweb). Lihat App\Services\InvoiceSync.
    | Kosongkan INVOICE_SYNC_URL untuk mematikan: PB baru kembali memakai alur lama (approval di gudang).
    */
    'invoice_url' => rtrim((string) env('INVOICE_SYNC_URL', ''), '/'),

    // Harus sama dengan SYNC_TOKEN di .env sistem invoice
    'token' => env('SYNC_TOKEN'),

    // Detik; kirim langsung saat PB dibuat dibatasi singkat supaya user tidak menunggu lama bila internet lambat
    'timeout' => (int) env('INVOICE_SYNC_TIMEOUT', 10),
];
