<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class OrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'barang_id',
        'quantity',
        'price',
        'keterangan',
        'is_approved',   
        'reject_reason' 
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function barang()
    {
        return $this->belongsTo(Barang::class);
    }

    public function item()
    {
        return $this->belongsTo(Barang::class);
    }

    // Scope untuk item yang diapprove
    public function scopeApproved($query)
    {
        return $query->where('is_approved', true);
    }

    // Scope untuk item yang tidak diapprove
    public function scopeRejected($query)
    {
        return $query->where('is_approved', false);
    }

    public function markAsReturned($reason)
    {
        $this->reject_reason = 'RETURNED: ' . $reason;
        $this->is_approved = true; // Optionally mark as not approved
        $this->save();
    }
}
