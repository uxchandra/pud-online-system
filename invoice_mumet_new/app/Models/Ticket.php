<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ticket extends Model
{
    use HasFactory;

    // Baru dicicil supplier, belum dikirim (isi invoice di draft_invoices)
    public const STATUS_DRAFT = 'draft';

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
        'draft_invoices',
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
        'draft_invoices' => 'array',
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

    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    // Tiket yang sudah disubmit supplier; draft hanya terlihat oleh supplier pemiliknya
    public function scopeSudahDisubmit($query)
    {
        return $query->where('status', '!=', self::STATUS_DRAFT);
    }

    /**
     * Path file yang sudah diupload di draft ini.
     */
    public function fileDraft(): array
    {
        return collect($this->draft_invoices)
            ->flatMap(fn ($row) => [$row['existing_invoice_file'] ?? null, $row['existing_faktur_file'] ?? null])
            ->filter()
            ->values()
            ->all();
    }

    public function getTotalAmountAttribute(): float
    {
        if ($this->isDraft()) {
            return (float) collect($this->draft_invoices)
                ->sum(fn ($row) => (float) ($row['amount'] ?? 0) + (float) ($row['dpp'] ?? 0) - (float) ($row['pph'] ?? 0));
        }

        return $this->invoices->sum('grand_total');
    }

    public function getInvoiceCountAttribute(): int
    {
        if ($this->isDraft()) {
            return count($this->draft_invoices ?? []);
        }

        return $this->invoices->count();
    }
}