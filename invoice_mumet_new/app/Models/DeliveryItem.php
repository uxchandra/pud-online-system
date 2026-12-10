<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeliveryItem extends Model
{
    protected $fillable = [
        'delivery_id', 'uuid', 'po_warehouse_item_id', 'kode_barang', 'nama_barang', 'satuan', 'qty_kirim', 'qty_terima',
    ];

    protected $casts = [
        'qty_kirim'  => 'integer',
        'qty_terima' => 'integer',
    ];

    public function delivery()
    {
        return $this->belongsTo(Delivery::class);
    }

    public function poItem()
    {
        return $this->belongsTo(PoWarehouseItem::class, 'po_warehouse_item_id');
    }
}
