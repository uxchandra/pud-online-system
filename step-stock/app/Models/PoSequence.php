<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PoSequence extends Model
{
    protected $table = 'po_sequences';

    protected $fillable = ['jenis_id', 'tahun', 'seq_terakhir'];

    public function jenis()
    {
        return $this->belongsTo(Jenis::class);
    }
}
