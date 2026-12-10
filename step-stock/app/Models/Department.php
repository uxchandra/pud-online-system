<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Department extends Model
{
    use HasFactory;

    // name & jabatan = pejabat penanda tangan approval PO dari department ini
    protected $fillable = ['nama_departemen', 'kode', 'name', 'jabatan'];
    protected $guarded = [''];
    protected $ignoreChangedAttributes = ['updated_at'];


    public function orders()
    {
        return $this->hasMany(Order::class);
    }

}


