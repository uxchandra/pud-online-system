<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvoiceCorrection extends Model
{
    protected $fillable = ['invoice_id', 'status_lama', 'alasan', 'detail', 'user_id'];

    protected $casts = [
        'detail' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
