<?php

namespace App\Console\Commands;

use App\Services\InvoiceSync;
use Illuminate\Console\Command;
use Throwable;

/**
 * Kirim event PB ke sistem invoice lalu ambil perubahan dari manager. Dijadwalkan tiap menit.
 */
class SyncInvoice extends Command
{
    protected $signature = 'sync:invoice
        {--kirim-ulang : Kirim ulang data semua PB alur baru (mis. setelah ada data barang baru yang ikut disinkronkan)}
        {--ambil-sj : Ambil semua surat jalan supplier yang belum diterima (sekali setelah update fitur Delivery)}';

    protected $description = 'Sinkronisasi PB dengan sistem invoice (kirim antrean & ambil perubahan)';

    public function handle(InvoiceSync $sync): int
    {
        if (! InvoiceSync::aktif()) {
            $this->warn('Sinkronisasi nonaktif: isi INVOICE_SYNC_URL dan SYNC_TOKEN di .env.');
            return self::SUCCESS;
        }

        if ($this->option('kirim-ulang')) {
            $jumlah = 0;
            \App\Models\PbIn::whereNotNull('uuid')->each(function ($pb) use ($sync, &$jumlah) {
                $sync->kirimPb($pb);
                $jumlah++;
            });
            $this->info("Diantrekan ulang: {$jumlah} PB");
        }

        $gagal = false;

        try {
            $this->info('Terkirim: ' . $sync->push() . ' event');
        } catch (Throwable $e) {
            $this->error('Kirim gagal: ' . $e->getMessage());
            $gagal = true;
        }

        try {
            $this->info('Diterapkan: ' . $sync->pull() . ' perubahan dari invoice');
        } catch (Throwable $e) {
            $this->error('Ambil perubahan gagal: ' . $e->getMessage());
            $gagal = true;
        }

        if ($this->option('ambil-sj')) {
            try {
                $this->info('Surat jalan diambil: ' . $sync->ambilSjTerbuka());
            } catch (Throwable $e) {
                $this->error('Ambil surat jalan gagal: ' . $e->getMessage());
                $gagal = true;
            }
        }

        return $gagal ? self::FAILURE : self::SUCCESS;
    }
}
