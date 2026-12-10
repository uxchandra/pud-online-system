<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PbSupplierPo extends Model
{
    protected $table = 'pb_supplier_po';

    protected $fillable = [
        'pb_in_id',
        'supplier_id',
        'no_po',
    ];

    public function pbIn()
    {
        return $this->belongsTo(PbIn::class , 'pb_in_id');
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class , 'supplier_id');
    }
}
