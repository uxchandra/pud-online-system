<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PoDetail extends Model
{
    protected $table = 'po_detail';
    protected $fillable = [
        'purchase_order_id',
        'pb_detail_id', 
        'barang_id',
        'jumlah',
        'jumlah_dikirim',
        'status',
        // New price fields
        'unit_price',
        'amount',
    ];

    protected $casts = [
        'unit_price' => 'decimal:2',
        'amount' => 'decimal:2',
        'jumlah' => 'integer',
        'jumlah_dikirim' => 'integer',
    ];

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class, 'purchase_order_id');
    }

    public function pbDetail()
    {
        return $this->belongsTo(PbDetail::class, 'pb_detail_id');
    }

    public function barang()  
    {
        return $this->belongsTo(Barang::class);
    }

    public function deliveries()
    {
        return $this->hasMany(PoDelivery::class, 'po_detail_id');
    }

    // Helper method to calculate amount
    public function calculateAmount()
    {
        return $this->unit_price * $this->jumlah;
    }

    // Accessor for formatted unit price
    public function getFormattedUnitPriceAttribute()
    {
        return number_format($this->unit_price, 2, ',', '.');
    }

    // Accessor for formatted amount
    public function getFormattedAmountAttribute()
    {
        return number_format($this->amount, 2, ',', '.');
    }
}