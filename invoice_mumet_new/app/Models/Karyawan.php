<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Karyawan extends Model
{
    use HasFactory;

    protected $table = 'karyawans';

    protected $fillable = [
        'nik',
        'nama',
        'dept',
        'jabatan',
        'status',
        'foto',
        'nopol',
        'sim',
        'stnk',
    ];

    protected $casts = [
        'sim' => 'date',
        'stnk' => 'date',
    ];

    public function department()
    {
        return $this->belongsTo(Department::class, 'dept');
    }

    public function guestRegistrations()
    {
        return $this->hasMany(GuestRegistration::class, 'register');
    }
}
