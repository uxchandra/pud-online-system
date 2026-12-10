<?php

namespace App\Services;

use App\Models\Jenis;
use App\Models\PoSequence;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PoNumberGenerator
{
    private const BULAN_ROMAWI = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];

    /**
     * Generate nomor PO berikutnya untuk sebuah jenis, contoh: 0001-C/STEP/X/26.
     * Urutan terpisah per jenis dan reset tiap tahun.
     */
    public function generate(int $jenisId, ?Carbon $tanggal = null): string
    {
        $tanggal ??= now();

        $jenis = Jenis::findOrFail($jenisId);
        if (blank($jenis->kode_po)) {
            throw new RuntimeException("Jenis \"{$jenis->jenis_barang}\" belum memiliki Kode PO.");
        }

        $seq = DB::transaction(function () use ($jenis, $tanggal) {
            // Pastikan baris counter tahun ini ada (aman dari race karena unique jenis_id+tahun)
            PoSequence::insertOrIgnore([
                'jenis_id'     => $jenis->id,
                'tahun'        => $tanggal->year,
                'seq_terakhir' => 0,
                'created_at'   => now(),
                'updated_at'   => now(),
            ]);

            // Kunci baris supaya dua request bersamaan tidak dapat nomor yang sama
            $sequence = PoSequence::where('jenis_id', $jenis->id)
                ->where('tahun', $tanggal->year)
                ->lockForUpdate()
                ->first();

            $sequence->increment('seq_terakhir');

            return $sequence->seq_terakhir;
        });

        return $this->format($seq, $jenis->kode_po, $tanggal);
    }

    /**
     * Perkiraan nomor PO berikutnya (tanpa menaikkan counter), untuk ditampilkan di form.
     * Nomor final bisa berbeda kalau ada PO lain yang disimpan lebih dulu.
     */
    public function preview(Jenis $jenis, ?Carbon $tanggal = null): string
    {
        $tanggal ??= now();

        $seq = PoSequence::where('jenis_id', $jenis->id)
            ->where('tahun', $tanggal->year)
            ->value('seq_terakhir') ?? 0;

        return $this->format($seq + 1, $jenis->kode_po, $tanggal);
    }

    private function format(int $seq, string $kodePo, Carbon $tanggal): string
    {
        return sprintf(
            '%04d-%s/STEP/%s/%s',
            $seq,
            $kodePo,
            self::BULAN_ROMAWI[$tanggal->month - 1],
            $tanggal->format('y')
        );
    }
}
