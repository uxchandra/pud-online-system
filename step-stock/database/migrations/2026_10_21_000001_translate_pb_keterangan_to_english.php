<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Keterangan status PB yang sudah tersimpan ikut diganti ke bahasa Inggris
 * (sama dengan PbIn::getKeteranganByStatus / getKeteranganControl).
 */
return new class extends Migration
{
    private array $teks = [
        'Menunggu persetujuan Manager'   => 'Waiting for Manager approval',
        'Siap dibuat Purchase Order'     => 'Ready for Purchase Order',
        'Permintaan ditolak'             => 'Request rejected',
        'Menunggu kedatangan barang'     => 'Waiting for delivery',
        'Barang terkirim belum complete' => 'Partially received',
        'Barang terkirim sudah complete' => 'Fully received',
    ];

    public function up(): void
    {
        foreach ($this->teks as $lama => $baru) {
            DB::table('pb_in')->where('keterangan', $lama)->update(['keterangan' => $baru]);
        }
    }

    public function down(): void
    {
        foreach ($this->teks as $lama => $baru) {
            DB::table('pb_in')->where('keterangan', $baru)->update(['keterangan' => $lama]);
        }
    }
};
