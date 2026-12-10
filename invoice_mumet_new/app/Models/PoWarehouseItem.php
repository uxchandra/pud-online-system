<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PoWarehouseItem extends Model
{
    protected $fillable = [
        'po_warehouse_id', 'pb_warehouse_item_id', 'kode_barang', 'nama_barang', 'satuan', 'qty', 'unit_price', 'amount',
    ];

    protected $casts = [
        'qty'        => 'integer',
        'unit_price' => 'float',
        'amount'     => 'float',
    ];

    public function po()
    {
        return $this->belongsTo(PoWarehouse::class, 'po_warehouse_id');
    }

    public function pbItem()
    {
        return $this->belongsTo(PbWarehouseItem::class, 'pb_warehouse_item_id');
    }

    public function deliveryItems()
    {
        return $this->hasMany(DeliveryItem::class);
    }

    /*
     * Rekap pengiriman per item (butuh deliveryItems.delivery dimuat). SJ batal diabaikan;
     * SJ yang sudah diterima dihitung qty diterimanya, jadi kekurangan bisa dikirim ulang.
     */

    public function qtyDalamPengiriman(): int
    {
        return (int) $this->deliveryItems->filter(fn ($d) => $d->delivery->status === Delivery::STATUS_SHIPPED)->sum('qty_kirim');
    }

    public function qtyDiterima(): int
    {
        return (int) $this->deliveryItems->filter(fn ($d) => $d->delivery->sudahDiterima())->sum('qty_terima');
    }

    public function sisaKirim(): int
    {
        return max(0, $this->qty - $this->qtyDalamPengiriman() - $this->qtyDiterima());
    }
}
