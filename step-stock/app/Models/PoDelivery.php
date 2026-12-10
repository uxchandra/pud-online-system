<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PoDelivery extends Model
{
    protected $table = 'po_deliveries';
    protected $fillable = [
        'po_detail_id',
        'nomor_surat_jalan',
        'jumlah_dikirim', 
        'tanggal_pengiriman',
        'status',
        'file_surat_jalan',
    ];

    protected $dates = [
        'tanggal_pengiriman',
    ];

    public function poDetail()
    {
        return $this->belongsTo(PoDetail::class, 'po_detail_id');
    }
}