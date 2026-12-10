<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    use HasFactory;

    public const STATUS_VERIFIED = 'verified';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_PAID = 'paid';

    // Kunci submitted & received mengikuti status tiket; sisanya keputusan finance
    public const STATUS_LABEL = [
        'submitted' => 'Submitted',
        'received'  => 'Documents Received',
        'verified'  => 'Verified',
        'rejected'  => 'Rejected',
        'paid'      => 'Paid',
    ];

    public const STATUS_BADGE = [
        'submitted' => 'warning',
        'received'  => 'brand',
        'verified'  => 'success',
        'rejected'  => 'danger',
        'paid'      => 'success',
    ];

    protected $fillable = [
        'ticket_id',
        'tax_invoice_number',
        'invoice_number',
        'invoice_date',
        'currency',
        'faktur_pajak_date',
        'dpp',
        'pph',
        'grand_total',
        'invoice_file_path',
        'faktur_pajak_file_path',
        'status',
        'verified_by',
        'verified_at',
        'rejection_reason',
        'paid_at',
        'paid_amount',
        'payment_proof_path',
        'paid_by',
    ];

    protected $casts = [
        'invoice_date' => 'date',
        'faktur_pajak_date' => 'date',
        'dpp' => 'decimal:2',
        'pph' => 'decimal:2',
        'grand_total' => 'decimal:2',
        'verified_at' => 'datetime',
        'paid_at' => 'date',
        'paid_amount' => 'decimal:2',
    ];

    // Verifikasi & pembayaran hanya untuk finance (AFD) dan admin
    public static function bolehDikelolaOleh(User $user): bool
    {
        return in_array($user->role->name, ['admin', 'AFD'], true);
    }

    public function statusEfektif(): string
    {
        return $this->status ?? $this->ticket->status;
    }

    public function corrections(): HasMany
    {
        return $this->hasMany(InvoiceCorrection::class)->latest('id');
    }

    /**
     * Batalkan Verified/Rejected: invoice kembali menunggu verifikasi. Dipanggil di dalam transaksi.
     */
    public function batalkanKeputusan(string $alasan, int $userId): bool
    {
        if (! in_array($this->status, [self::STATUS_VERIFIED, self::STATUS_REJECTED], true)) {
            return false;
        }

        $this->corrections()->create([
            'status_lama' => $this->status,
            'alasan'      => $alasan,
            'detail'      => [
                'verified_by'      => $this->verified_by,
                'verified_at'      => $this->verified_at?->toDateTimeString(),
                'rejection_reason' => $this->rejection_reason,
            ],
            'user_id'     => $userId,
        ]);

        return $this->update(['status' => null, 'verified_by' => null, 'verified_at' => null, 'rejection_reason' => null]);
    }

    /**
     * Batalkan pembayaran: invoice kembali belum dibayar (Verified bila dulu sempat diverifikasi). File bukti lama tidak dihapus, path-nya tersimpan di riwayat.
     * Dipanggil di dalam transaksi.
     */
    public function batalkanPembayaran(string $alasan, int $userId): bool
    {
        if ($this->status !== self::STATUS_PAID) {
            return false;
        }

        $this->corrections()->create([
            'status_lama' => $this->status,
            'alasan'      => $alasan,
            'detail'      => [
                'paid_at'            => $this->paid_at?->toDateString(),
                'paid_amount'        => $this->paid_amount,
                'payment_proof_path' => $this->payment_proof_path,
                'paid_by'            => $this->paid_by,
            ],
            'user_id'     => $userId,
        ]);

        return $this->update(['status' => $this->verified_at ? self::STATUS_VERIFIED : null, 'paid_at' => null, 'paid_amount' => null, 'payment_proof_path' => null, 'paid_by' => null]);
    }

    /**
     * Invoice yang belum dibayar (verifikasi ditiadakan: invoice tersubmit langsung bisa dibayar).
     * Invoice Rejected dari masa verifikasi tidak termasuk, menunggu diperbaiki supplier.
     */
    public function scopeBelumDibayar($query)
    {
        return $query->where(fn ($q) => $q->whereNull('status')->orWhere('status', self::STATUS_VERIFIED));
    }

    public function bisaDibayar(): bool
    {
        return $this->status === null || $this->status === self::STATUS_VERIFIED;
    }

    // Dokumen fisik sudah diterima reception dan belum diputuskan finance
    public function menungguVerifikasi(): bool
    {
        return $this->status === null && $this->ticket->status === 'received';
    }

    /**
     * Pencocokan invoice dengan barang yang diterima gudang (butuh deliveries.items.poItem & deliveries.po dimuat).
     * Null untuk invoice tanpa surat jalan (PO lama): finance mengecek manual.
     *
     * @return array{nilai: float, ppn: float, selisih_nilai: float, selisih_ppn: float}|null
     */
    public function pencocokan(): ?array
    {
        if ($this->deliveries->isEmpty()) {
            return null;
        }

        $nilai = (float) $this->deliveries->sum(fn (Delivery $sj) => $sj->nilaiDiterima());
        $ppn = (float) $this->deliveries->sum(fn (Delivery $sj) => $sj->nilaiDiterima() * (float) $sj->po->vat_percent / 100);

        return [
            'nilai' => $nilai,
            'ppn' => $ppn,
            'selisih_nilai' => round($this->base_amount - $nilai, 2),
            'selisih_ppn' => round((float) $this->dpp - $ppn, 2),
        ];
    }

    public function paidBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function purchaseOrders(): BelongsToMany
    {
        return $this->belongsToMany(PurchaseOrder::class);
    }

    // Surat jalan yang ditagih invoice ini (hanya untuk PO warehouse)
    public function deliveries(): HasMany
    {
        return $this->hasMany(Delivery::class);
    }

    /**
     * Nilai invoice sebelum pajak. Tidak disimpan terpisah:
     * grand_total = amount + dpp (berisi PPn) - pph, jadi dihitung balik.
     */
    public function getBaseAmountAttribute(): float
    {
        return (float) $this->grand_total - (float) $this->dpp + (float) $this->pph;
    }

    /**
     * Get due date from ticket's planned_delivery_date
     */
    public function getDueDateAttribute()
    {
        return $this->ticket?->planned_delivery_date;
    }
}