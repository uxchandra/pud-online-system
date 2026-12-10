<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Illuminate\Support\Facades\Log;
use Spatie\Activitylog\Models\Activity;

class BarangMasuk extends Model
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([]) // Kosongkan, karena kita akan manual logging
            ->dontLogIfAttributesChangedOnly([])
            ->dontSubmitEmptyLogs();
    }

    // Hapus booted method karena akan dipindah ke controller

    protected $fillable = [
        'tanggal_masuk',
        'user_id',
        'nomor_surat_jalan',
        'pb_in_id',
    ];

    public function items()
    {
        return $this->hasMany(BarangMasukItem::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class , 'user_id');
    }

    public function barangMasukItems()
    {
        return $this->hasMany(BarangMasukItem::class);
    }

    public function poDelivery()
    {
        return $this->hasOne(\App\Models\PoDelivery::class , 'nomor_surat_jalan', 'nomor_surat_jalan');
    }

    // Surat jalan supplier dari sistem invoice (PO warehouse)
    public function supplierDelivery()
    {
        return $this->hasOne(\App\Models\SupplierDelivery::class , 'nomor_sj', 'nomor_surat_jalan');
    }

    public function purchaseOrder()
    {
        return $this->hasOneThrough(
            \App\Models\PurchaseOrder::class ,
            \App\Models\PoDetail::class ,
            'id', // Foreign key on PoDetail table...
            'id', // Foreign key on PurchaseOrder table...
            null,
            'purchase_order_id'
        );
    }
}