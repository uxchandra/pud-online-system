<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\Models\Activity;

class BarangKeluar extends Model
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([]) // Kosongkan, karena kita akan manual logging
            ->dontLogIfAttributesChangedOnly([])
            ->dontSubmitEmptyLogs();
    }

    protected $fillable = [
        'order_id',
        'tanggal_keluar',
        'user_id',
        'catatan'
    ];

    // Relasi ke user yang membuat transaksi
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Relasi ke items barang keluar
    public function items()
    {
        return $this->hasMany(BarangKeluarItem::class);
    }

    // Relasi ke order jika barang keluar terkait dengan order
    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}