<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Surat jalan supplier dari sistem invoice (SIS), diterima lewat Scan SJ. Lihat App\Services\SupplierDeliveryService.
 */
class SupplierDelivery extends Model
{
    public const STATUS_SHIPPED = 'shipped';
    public const STATUS_RECEIVED = 'received';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'uuid', 'nomor_sj', 'nomor_po', 'supplier', 'tanggal_kirim', 'driver', 'no_kendaraan',
        'status', 'received_at', 'received_by',
    ];

    protected $casts = [
        'tanggal_kirim' => 'date',
        'received_at'   => 'datetime',
    ];

    public function items()
    {
        return $this->hasMany(SupplierDeliveryItem::class);
    }

    public function receivedBy()
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}
