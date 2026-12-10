<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Supplier extends Model
{
    use HasFactory;
    
    protected $fillable = [
        'kode_supplier',
        'badan_usaha',
        'nama',
        'tahun_bergabung',
        'status', 
        'alamat', 
        'email', 
        'telp', 
        'fax', 
        'nama_kontak', 
        'no_kontak', 
        'klasifikasi'
    ];

    // Nama dengan badan usaha, misal "CV Wahana"; badan usaha kosong / "-" diabaikan
    public function getNamaLengkapAttribute(): string
    {
        $badanUsaha = trim((string) $this->badan_usaha);

        return trim(($badanUsaha !== '' && $badanUsaha !== '-' ? $badanUsaha . ' ' : '') . $this->nama);
    }
}
