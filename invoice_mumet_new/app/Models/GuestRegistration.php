<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GuestRegistration extends Model
{
    use HasFactory;

    protected $fillable = [
        'type',
        'ticket_id',
        'register',
        'date',
        'time',
        'check_in',
        'check_out',
        'company',
        'total_person',
        'purpose',
        'genba',
    ];

    protected $casts = [
        'date' => 'date',
        'check_in' => 'datetime',
        'check_out' => 'datetime',
    ];

    public function karyawan()
    {
        return $this->belongsTo(Karyawan::class, 'register');
    }

    public function ticket()
    {
        return $this->belongsTo(Ticket::class);
    }
}
