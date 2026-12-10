<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PbWarehouseItem extends Model
{
    protected $fillable = [
        'pb_warehouse_id', 'uuid', 'kode_barang', 'nama_barang', 'satuan', 'supplier_gudang',
        'harga_gudang', 'jenis_barang', 'kode_po',
        'qty_diminta', 'qty_disetujui', 'qty_diterima', 'status', 'purchase_order_id',
    ];

    protected $casts = [
        'qty_diminta'   => 'integer',
        'qty_disetujui' => 'integer',
        'qty_diterima'  => 'integer',
    ];

    public function pb()
    {
        return $this->belongsTo(PbWarehouse::class, 'pb_warehouse_id');
    }

    // Baris PO warehouse (SIS) yang memuat item ini, termasuk PO yang dibatalkan
    public function poItems()
    {
        return $this->hasMany(PoWarehouseItem::class);
    }

    /**
     * Item yang bisa dibuatkan PO: disetujui manager, PB-nya masih berjalan, belum punya PO
     * (baik PO warehouse yang aktif maupun PO yang dipasang manual di detail PB).
     */
    public function scopeSiapPo($query)
    {
        return $query->where('status', 'approved')
            ->whereNull('purchase_order_id')
            ->whereHas('pb', fn ($q) => $q->whereIn('status', [PbWarehouse::STATUS_APPROVED, PbWarehouse::STATUS_PARTIAL]))
            ->whereDoesntHave('poItems.po', fn ($q) => $q->where('status', '!=', PoWarehouse::STATUS_CANCELLED));
    }

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class);
    }
}
