<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Surat jalan PO General: dibuat supplier, dikonfirmasi admin department pemilik PB (menu Penerimaan Barang).
 */
class GeneralDelivery extends Model
{
    public const STATUS_SHIPPED = 'shipped';
    public const STATUS_RECEIVED = 'received';
    public const STATUS_PARTIAL = 'partial';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_LABEL = [
        'shipped'   => 'Menunggu Konfirmasi',
        'received'  => 'Diterima',
        'partial'   => 'Diterima Sebagian',
        'rejected'  => 'Ditolak',
        'cancelled' => 'Dibatalkan',
    ];

    public const STATUS_BADGE = [
        'shipped'   => 'warning',
        'received'  => 'success',
        'partial'   => 'brand',
        'rejected'  => 'danger',
        'cancelled' => 'default',
    ];

    protected $fillable = [
        'nomor_sj', 'purchase_order_id', 'supplier_id', 'tanggal_kirim', 'catatan', 'status',
        'tanggal_terima', 'diterima_oleh', 'catatan_terima', 'foto_sj', 'created_by',
    ];

    protected $casts = [
        'tanggal_kirim'  => 'date',
        'tanggal_terima' => 'datetime',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(GeneralDeliveryItem::class);
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'supplier_id');
    }

    public function penerima(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diterima_oleh');
    }

    public function namaSupplier(): string
    {
        return $this->supplier?->company?->name ?? $this->supplier?->name ?? '-';
    }

    public function sudahDiterima(): bool
    {
        return in_array($this->status, [self::STATUS_RECEIVED, self::STATUS_PARTIAL], true);
    }

    public function menungguKonfirmasi(): bool
    {
        return $this->status === self::STATUS_SHIPPED;
    }

    /**
     * SJ yang boleh dilihat user di Penerimaan Barang: semua (izin penerimaan.view_all)
     * atau hanya untuk PO dari PB department user.
     */
    public function scopeTerlihatOleh(Builder $query, User $user): Builder
    {
        if ($user->can('penerimaan.view_all')) {
            return $query;
        }

        return $query->whereHas('purchaseOrder.pbGeneral', fn ($pb) => $pb->where('department_id', $user->department_id ?? 0));
    }

    /**
     * Nomor SJ berurutan per tahun, satu urutan dengan SJ PO Warehouse (tabel deliveries).
     * Dipanggil di dalam transaksi.
     */
    public static function nomorBaru(Carbon $tanggal): string
    {
        $romawi = [null, 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'][$tanggal->month];
        $tahun = $tanggal->format('y');
        $pola = "SJ/STEP/%/{$tahun}/%";
        $urutan = fn ($nomor) => (int) last(explode('/', $nomor));

        $terakhir = max(
            Delivery::where('nomor_sj', 'like', $pola)->lockForUpdate()->pluck('nomor_sj')->map($urutan)->max() ?? 0,
            self::where('nomor_sj', 'like', $pola)->lockForUpdate()->pluck('nomor_sj')->map($urutan)->max() ?? 0,
        );

        return "SJ/STEP/{$romawi}/{$tahun}/" . str_pad($terakhir + 1, 4, '0', STR_PAD_LEFT);
    }
}
