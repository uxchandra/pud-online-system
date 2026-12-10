<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Kategori barang untuk PO warehouse; kode_po dipakai di nomor PO, contoh APD -> 0043-APD/STEP/X/26.
 * Dikelola di menu Purchase Order > Category.
 */
class Kategori extends Model
{
    protected $table = 'kategori';

    protected $fillable = ['nama', 'kode_po', 'deskripsi'];

    public function barang(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Barang::class);
    }

    // Kode yang sudah dipakai PO tidak boleh diubah/dihapus supaya penomoran tetap konsisten
    public function sudahDipakai(): bool
    {
        return PoWarehouse::where('kode_po', $this->getOriginal('kode_po'))->exists();
    }
}
