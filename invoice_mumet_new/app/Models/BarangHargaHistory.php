<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu perubahan harga barang. Dicatat otomatis oleh model Barang saat harga berubah.
 */
class BarangHargaHistory extends Model
{
    const UPDATED_AT = null;

    protected $fillable = ['barang_id', 'harga_lama', 'harga_baru', 'user_id'];

    protected $casts = [
        'harga_lama' => 'decimal:3',
        'harga_baru' => 'decimal:3',
    ];

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Selisih harga baru - lama; null kalau salah satunya kosong. */
    public function selisih(): ?float
    {
        return $this->harga_lama === null || $this->harga_baru === null
            ? null
            : (float) $this->harga_baru - (float) $this->harga_lama;
    }

    /** Persentase perubahan terhadap harga lama; null kalau tidak bisa dihitung. */
    public function persen(): ?float
    {
        $selisih = $this->selisih();

        return $selisih === null || (float) $this->harga_lama == 0.0
            ? null
            : $selisih / (float) $this->harga_lama * 100;
    }
}
