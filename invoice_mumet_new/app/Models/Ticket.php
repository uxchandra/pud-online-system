<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ticket extends Model
{
    use HasFactory;

    protected $fillable = [
        'ticket_number',
        'user_id',
        'company_id',
        'planned_delivery_date',
        'planned_arrival_time',
        'has_invoice',
        'has_faktur_pajak',
        'has_surat_jalan',
        'has_po',
        'document_notes',
        'status',
        'received_at',
        'received_by',
    ];

    protected $casts = [
        'planned_delivery_date' => 'date',
        'received_at' => 'datetime',
        'has_invoice' => 'boolean',
        'has_faktur_pajak' => 'boolean',
        'has_surat_jalan' => 'boolean',
        'has_po' => 'boolean',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($ticket) {
            if (empty($ticket->ticket_number)) {
                $ticket->ticket_number = self::generateTicketNumber();
            }
        });
    }

    public static function generateTicketNumber(): string
    {
        $prefix = 'TKT-' . now()->format('Ymd') . '-';

        // Ambil nomor terbesar berdasarkan ticket_number (bukan created_at, yang bisa
        // sama persis per detik) dan kunci barisnya agar submit bersamaan tidak bentrok.
        $lastNumber = self::where('ticket_number', 'like', $prefix . '%')
            ->orderByDesc('ticket_number')
            ->lockForUpdate()
            ->value('ticket_number');

        $sequence = $lastNumber ? (int) substr($lastNumber, -4) + 1 : 1;

        return $prefix . str_pad($sequence, 4, '0', STR_PAD_LEFT);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function guestRegistrations(): HasMany
    {
        return $this->hasMany(GuestRegistration::class);
    }

    public function getTotalAmountAttribute(): float
    {
        return $this->invoices->sum('grand_total');
    }

    public function getInvoiceCountAttribute(): int
    {
        return $this->invoices->count();
    }
}