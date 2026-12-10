<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BarangNg extends Model
{
    use HasFactory;

    protected $table = 'barang_ngs';

    protected $fillable = [
        'waktu_scan',
        'barang_id',
        'qty',
        'keterangan',
        'user_id',
    ];

    protected $casts = [
        'waktu_scan' => 'datetime',
        'qty' => 'integer',
    ];

    /**
     * Relasi ke tabel barangs
     */
    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }

    /**
     * Relasi ke tabel users
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Scope untuk filter berdasarkan tanggal scan
     */
    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('waktu_scan', [$startDate, $endDate]);
    }

    /**
     * Scope untuk filter berdasarkan barang tertentu
     */
    public function scopeByBarang($query, $barangId)
    {
        return $query->where('barang_id', $barangId);
    }

    /**
     * Scope untuk filter berdasarkan user tertentu
     */
    public function scopeByUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Scope untuk filter berdasarkan keterangan
     */
    public function scopeByKeterangan($query, $keyword)
    {
        return $query->where('keterangan', 'like', '%' . $keyword . '%');
    }

    /**
     * Accessor untuk format waktu scan yang lebih readable
     */
    public function getFormattedWaktuScanAttribute(): string
    {
        return $this->waktu_scan->format('d/m/Y H:i:s');
    }

    /**
     * Accessor untuk total nilai kerugian (jika ada harga di barang)
     */
    public function getTotalNilaiKerugianAttribute(): float
    {
        return $this->qty * ($this->barang->harga ?? 0);
    }

    /**
     * Accessor untuk keterangan singkat (maksimal 50 karakter)
     */
    public function getKeteranganSingkatAttribute(): string
    {
        if (!$this->keterangan) {
            return '-';
        }
        
        return strlen($this->keterangan) > 50 
            ? substr($this->keterangan, 0, 47) . '...' 
            : $this->keterangan;
    }
}