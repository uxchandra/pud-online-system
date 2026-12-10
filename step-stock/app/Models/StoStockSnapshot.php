<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StoStockSnapshot extends Model
{
    use HasFactory;

    protected $fillable = [
        'sto_event_id',
        'barang_id',
        'kode_barang',
        'nama_barang',
        'stok_sistem',
        'stok_aktual',
        'selisih',
        'reason',
        'is_scanned',
        'scanned_by',
        'waktu_scan',
    ];

    protected $casts = [
        'stok_sistem' => 'integer',
        'stok_aktual' => 'integer',
        'selisih' => 'integer',
        'is_scanned' => 'boolean',
        'waktu_scan' => 'datetime',
    ];

    public function stoEvent()
    {
        return $this->belongsTo(StoEvent::class , 'sto_event_id');
    }

    public function barang()
    {
        return $this->belongsTo(Barang::class , 'barang_id');
    }

    public function scannedByUser()
    {
        return $this->belongsTo(User::class , 'scanned_by');
    }
}
