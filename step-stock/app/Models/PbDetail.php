<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PbDetail extends Model
{
    protected $table = 'pb_detail';
    protected $fillable = [
        'pb_in_id',
        'barang_id',
        'jumlah',
        'qty_diterima',
        'no_po',
        'status',
        'approved_by',
        'approved_at',
        'uuid',
        'jumlah_diminta',
    ];

    protected $casts = [
        'jumlah' => 'integer',
        'qty_diterima' => 'integer',
        'approved_at' => 'datetime',
    ];

    public function getBalanceAttribute(): int
    {
        return max(0, ($this->jumlah ?? 0) - ($this->qty_diterima ?? 0));
    }

    public function pbIn()
    {
        return $this->belongsTo(PbIn::class , 'pb_in_id');
    }

    public function barang()
    {
        return $this->belongsTo(Barang::class);
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class , 'approved_by');
    }

    // Relasi ke PO Detail
    public function poDetails()
    {
        return $this->hasMany(PoDetail::class , 'pb_detail_id');
    }

    // Scope untuk item yang disetujui
    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    // Scope untuk item yang ditolak
    public function scopeRejected($query)
    {
        return $query->where('status', 'rejected');
    }

    // Scope untuk item yang pending
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }
}