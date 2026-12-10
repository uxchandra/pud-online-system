<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'requester_id', 'requester_name', 'department_id', 'status', 'tanggal_approve_kadiv', 'tanggal_approve_kagud',
        'approved_by_kadiv', 'approved_by_kagud', 'catatan', 'tanggal_order', 'total_cost', 'source_system', 'external_source'
    ];

    protected $casts = [
        'tanggal_order' => 'datetime',
        'tanggal_approve_kadiv' => 'datetime',
        'tanggal_approve_kagud' => 'datetime',
    ];

    public function barangKeluar()
    {
        return $this->hasMany(BarangKeluar::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    // In Order.php model
    public function approvedByKadiv()
    {
        return $this->belongsTo(User::class, 'approved_by_kadiv');
    }

    public function approvedByKagud()
    {
        return $this->belongsTo(User::class, 'approved_by_kagud');
    }

    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($order) {
            $order->keterangan = static::getKeteranganByStatus($order->status);
        });
        
        static::updating(function ($order) {
            if ($order->isDirty('status')) {
                $order->keterangan = static::getKeteranganByStatus($order->status);
            }
        });
    }

    protected static function getKeteranganByStatus($status)
    {
        return match($status) {
            'Pending' => 'Menunggu approval Kepala Dept.',
            'Approved by Kadiv' => 'Menunggu approval PUD',
            'Approved by Kagud' => 'Barang sedang disiapkan',
            'Rejected' => 'PB Ditolak',
            'Ready' => 'Barang siap diambil',
            'Completed' => 'Barang sudah diambil',
            default => ''
        };
    }
}