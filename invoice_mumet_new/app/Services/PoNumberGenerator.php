<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Nomor PO warehouse, format sama dengan step-stock: 0043-APD/STEP/X/26.
 * Urutan terpisah per kode PO dan reset tiap tahun. Selama masa transisi PO lama masih bisa dibuat
 * di step-stock, jadi nomor yang sudah terpakai di SIS (PO warehouse / PO List) dilewati.
 */
class PoNumberGenerator
{
    private const BULAN_ROMAWI = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];

    public function generate(string $kodePo, ?Carbon $tanggal = null): string
    {
        $tanggal ??= now();

        return DB::transaction(function () use ($kodePo, $tanggal) {
            DB::table('po_sequences')->insertOrIgnore([
                'kode_po' => $kodePo, 'tahun' => $tanggal->year, 'seq_terakhir' => 0,
                'created_at' => now(), 'updated_at' => now(),
            ]);

            // Kunci baris supaya dua request bersamaan tidak dapat nomor yang sama
            $seq = (int) DB::table('po_sequences')->where('kode_po', $kodePo)->where('tahun', $tanggal->year)
                ->lockForUpdate()->value('seq_terakhir');

            do {
                $nomor = $this->format(++$seq, $kodePo, $tanggal);
            } while ($this->sudahDipakai($nomor));

            DB::table('po_sequences')->where('kode_po', $kodePo)->where('tahun', $tanggal->year)
                ->update(['seq_terakhir' => $seq, 'updated_at' => now()]);

            return $nomor;
        });
    }

    /**
     * Perkiraan nomor berikutnya untuk ditampilkan di form (final saat disimpan).
     */
    public function preview(string $kodePo, ?Carbon $tanggal = null): string
    {
        $tanggal ??= now();
        $seq = (int) DB::table('po_sequences')->where('kode_po', $kodePo)->where('tahun', $tanggal->year)->value('seq_terakhir');

        return $this->format($seq + 1, $kodePo, $tanggal);
    }

    private function sudahDipakai(string $nomor): bool
    {
        return DB::table('po_warehouse')->where('nomor_po', $nomor)->exists()
            || DB::table('purchase_orders')->where('po_number', $nomor)->exists();
    }

    private function format(int $seq, string $kodePo, Carbon $tanggal): string
    {
        return sprintf('%04d-%s/STEP/%s/%s', $seq, $kodePo, self::BULAN_ROMAWI[$tanggal->month - 1], $tanggal->format('y'));
    }
}
