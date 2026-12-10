<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Nomor urut dokumen per jenis dokumen, per department, per tahun.
 */
class DocumentSequence extends Model
{
    protected $fillable = ['document_type', 'department_id', 'tahun', 'last_number'];

    /**
     * Ambil nomor urut berikutnya. Wajib dipanggil di dalam transaksi supaya dua dokumen
     * yang disimpan bersamaan tidak mendapat nomor yang sama.
     */
    public static function berikutnya(string $documentType, int $departmentId, int $tahun): int
    {
        static::query()->insertOrIgnore([
            'document_type' => $documentType, 'department_id' => $departmentId, 'tahun' => $tahun,
            'last_number' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $seq = static::where('document_type', $documentType)->where('department_id', $departmentId)->where('tahun', $tahun)
            ->lockForUpdate()->first();
        $seq->increment('last_number');

        return $seq->last_number;
    }
}
