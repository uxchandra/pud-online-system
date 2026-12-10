<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupplierDeliveryItem extends Model
{
    protected $fillable = [
        'supplier_delivery_id', 'uuid', 'pb_detail_id', 'kode_barang', 'nama_barang', 'satuan', 'qty_kirim', 'qty_terima',
    ];

    protected $casts = [
        'qty_kirim'  => 'integer',
        'qty_terima' => 'integer',
    ];

    public function delivery()
    {
        return $this->belongsTo(SupplierDelivery::class, 'supplier_delivery_id');
    }

    public function pbDetail()
    {
        return $this->belongsTo(PbDetail::class, 'pb_detail_id');
    }
}
