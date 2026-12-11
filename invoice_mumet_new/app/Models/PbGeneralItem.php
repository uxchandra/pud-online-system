<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PbGeneralItem extends Model
{
    protected $fillable = [
        'pb_general_id', 'line_no', 'mesin_barang_id', 'mesin', 'kode_account', 'barang_id', 'kode_barang',
        'nama_barang', 'qty', 'satuan', 'tanggal_pemakaian', 'keterangan',
    ];

    protected $casts = [
        'qty'               => 'decimal:2',
        'tanggal_pemakaian' => 'date',
    ];

    public function pb(): BelongsTo
    {
        return $this->belongsTo(PbGeneral::class, 'pb_general_id');
    }

    /** Baris PO General yang memesan item PB ini. */
    public function poItems(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class, 'pb_general_item_id');
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class);
    }

    public function mesinBarang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'mesin_barang_id');
    }
}
