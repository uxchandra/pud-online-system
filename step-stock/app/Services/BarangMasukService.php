<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\BarangMasuk;
use App\Models\BarangMasukItem;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;

class BarangMasukService
{
    /**
     * Simpan transaksi barang masuk: header + item, stok barang bertambah, satu activity log per transaksi.
     *
     * @param  array  $items  [['barang_id' => int, 'qty' => int], ...]
     */
    public function simpan(string $tanggal, array $items, int $userId, ?string $nomorSuratJalan = null, ?int $pbInId = null): BarangMasuk
    {
        return DB::transaction(function () use ($tanggal, $items, $userId, $nomorSuratJalan, $pbInId) {
            $bm = BarangMasuk::create([
                'tanggal_masuk'     => $tanggal,
                'user_id'           => $userId,
                'nomor_surat_jalan' => $nomorSuratJalan,
                'pb_in_id'          => $pbInId,
            ]);

            $detail = [];
            // Perubahan stok dicatat sekali di log transaksi, bukan per barang
            Barang::withoutActivityLogging(function () use ($items, $bm, &$detail) {
                foreach ($items as $it) {
                    $barang = Barang::lockForUpdate()->findOrFail($it['barang_id']);
                    $qty = (int) $it['qty'];
                    $sebelum = (int) $barang->stok;

                    BarangMasukItem::create(['barang_masuk_id' => $bm->id, 'barang_id' => $barang->id, 'quantity' => $qty]);
                    $barang->increment('stok', $qty);

                    $detail[] = [
                        'kode'        => $barang->kode,
                        'nama_barang' => $barang->nama_barang,
                        'stok'        => ['before' => $sebelum, 'jumlah_masuk' => $qty, 'after' => $sebelum + $qty],
                    ];
                }
            });

            activity()
                ->performedOn($bm)
                ->withProperties(['items' => $detail, 'item_count' => count($detail), 'action_type' => 'create'])
                ->tap(fn (Activity $a) => $a->event_type = 'barang-masuk')
                ->log('Menambahkan barang masuk tanggal ' . date('d/m/Y', strtotime($bm->tanggal_masuk)));

            return $bm;
        });
    }
}
