<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Token extends Model
{
    use HasFactory;

    protected $fillable = [
        'next_code',
        'expired_at'
    ];

    protected $casts = [
        'expired_at' => 'date'  // Change from 'datetime' to 'date'
    ];

    // Or add accessor method
    public function getExpiredAtAttribute($value)
    {
        return Carbon::parse($value);
    }

    /**
     * Sistem dianggap expired kalau belum ada token atau masa berlakunya sudah lewat.
     */
    public static function systemExpired(): bool
    {
        $token = static::first();

        return !$token || Carbon::now()->gt($token->expired_at);
    }

    /**
     * Tanggal masa berlaku sistem untuk ditampilkan di halaman login.
     */
    public static function expiryLabel(): string
    {
        $token = static::first();

        return $token ? $token->expired_at->format('d/m/Y') : 'Sistem belum diaktivasi';
    }
}