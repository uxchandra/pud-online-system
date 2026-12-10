<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Master barang lokal SIS, dikelola di menu Data Master > Item List.
 */
class Barang extends Model
{
    protected $table = 'barang';

    protected $fillable = ['kode_barang', 'nama_barang', 'kategori_id', 'satuan', 'harga', 'keterangan', 'is_active'];

    protected $casts = [
        'harga'     => 'decimal:3',
        'is_active' => 'boolean',
    ];

    /**
     * Setiap harga diisi / berubah dicatat ke barang_harga_histories, dari mana pun perubahannya.
     */
    protected static function booted(): void
    {
        static::saved(function (Barang $barang) {
            if ($barang->wasRecentlyCreated) {
                if ($barang->harga === null) {
                    return;
                }
                $lama = null;
            } elseif ($barang->wasChanged('harga')) {
                $lama = $barang->getOriginal('harga');
            } else {
                return;
            }

            $barang->hargaHistories()->create([
                'harga_lama' => $lama,
                'harga_baru' => $barang->harga,
                'user_id'    => auth()->id(),
            ]);
        });
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class);
    }

    public function hargaHistories(): HasMany
    {
        return $this->hasMany(BarangHargaHistory::class);
    }

    /** Perubahan harga terakhir, untuk penanda naik/turun di tabel. */
    public function hargaTerakhir(): HasOne
    {
        return $this->hasOne(BarangHargaHistory::class)->latestOfMany();
    }
}
