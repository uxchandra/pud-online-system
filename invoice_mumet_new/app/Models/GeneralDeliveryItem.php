<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GeneralDeliveryItem extends Model
{
    protected $fillable = [
        'general_delivery_id', 'purchase_order_item_id', 'kode_barang', 'nama_barang', 'satuan', 'qty_kirim', 'qty_terima',
    ];

    protected $casts = [
        'qty_kirim'  => 'float',
        'qty_terima' => 'float',
    ];

    public function delivery(): BelongsTo
    {
        return $this->belongsTo(GeneralDelivery::class, 'general_delivery_id');
    }

    public function poItem(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrderItem::class, 'purchase_order_item_id');
    }
}
