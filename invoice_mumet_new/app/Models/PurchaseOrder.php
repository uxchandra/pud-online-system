<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseOrder extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_OPEN = 'open';
    public const STATUS_INVOICED = 'invoiced';
    public const STATUS_CLOSED = 'closed';
    public const STATUS_CANCELLED = 'cancelled';

    // Status yang masih bisa ditagih supplier (draft belum dirilis, cancelled/closed tidak bisa)
    public const STATUS_BISA_DITAGIH = [self::STATUS_OPEN, self::STATUS_INVOICED];

    protected $fillable = [
        'po_number',
        'po_date',
        'supplier_id',
        'pb_general_id',
        'notes',
        'status',
    ];

    protected $casts = [
        'po_date' => 'date',
    ];

    public function supplier()
    {
        return $this->belongsTo(User::class, 'supplier_id');
    }

    public function invoices()
    {
        return $this->belongsToMany(Invoice::class);
    }

    /** Barang PO General (disalin dari PB General). */
    public function items()
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    /** Surat jalan PO General dari supplier. */
    public function generalDeliveries()
    {
        return $this->hasMany(GeneralDelivery::class);
    }

    /**
     * PO General yang boleh dilihat user: semua (izin po.view_all) atau hanya PO dari PB department user.
     */
    public function scopeTerlihatOleh($query, User $user)
    {
        if ($user->can('po.view_all')) {
            return $query;
        }

        return $query->whereHas('pbGeneral', fn ($pb) => $pb->where('department_id', $user->department_id ?? 0));
    }

    /**
     * Salin barang PB yang belum dibuatkan PO ke PO ini. Mengembalikan jumlah baris yang disalin.
     * Dipanggil di dalam transaksi.
     */
    public function salinItemDariPb(PbGeneral $pb): int
    {
        $jumlah = 0;
        foreach ($pb->items()->orderBy('line_no')->get() as $pbItem) {
            $sisa = PurchaseOrderItem::sisaPb($pbItem, $this->id);
            if ($sisa <= 0) {
                continue;
            }
            $this->items()->create([
                'pb_general_item_id' => $pbItem->id,
                'kode_barang'        => $pbItem->kode_barang,
                'nama_barang'        => $pbItem->nama_barang,
                'satuan'             => $pbItem->satuan,
                'qty'                => $sisa,
            ]);
            $jumlah++;
        }

        return $jumlah;
    }

    /** PB General asal PO general; department PO ikut PB ini. */
    public function pbGeneral()
    {
        return $this->belongsTo(PbGeneral::class);
    }

    /** PO general saja (bukan PO yang didaftarkan otomatis dari PO Warehouse). */
    public function scopeGeneral($query)
    {
        return $query->whereDoesntHave('poWarehouse');
    }

    // PO dari menu Purchase Order > Warehouse (item, harga & dokumen bertanda tangan)
    public function poWarehouse()
    {
        return $this->hasOne(PoWarehouse::class);
    }

    /* ---------- Tahap PO general (menu PO List, sama seperti PO Warehouse) ---------- */

    /**
     * Tahap = tahap paling awal yang masih ada pekerjaannya:
     *  draft     : belum dirilis ke supplier
     *  open      : sudah dirilis, belum ada invoice
     *  delivery  : ada invoice yang tiketnya belum diterima reception (dokumen/barang dalam pengiriman)
     *  invoice   : semua tiket sudah diterima, masih ada invoice yang belum dibayar
     *  completed : semua invoice sudah dibayar, atau PO di-close tanpa tagihan tersisa
     *  cancelled : dibatalkan
     */
    public const TAHAP = [
        'draft'     => 'Draft',
        'open'      => 'Open',
        'delivery'  => 'Delivery',
        'invoice'   => 'Invoice',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ];

    // Urutan langkah untuk stepper di tab All (cancelled tidak termasuk)
    public const LANGKAH = ['draft', 'open', 'delivery', 'invoice', 'completed'];

    public const TAHAP_BADGE = [
        'draft'     => 'warning',
        'open'      => 'default',
        'delivery'  => 'brand',
        'invoice'   => 'warning',
        'completed' => 'success',
        'cancelled' => 'danger',
    ];

    public function scopeTahap($query, string $tahap)
    {
        $aktif = [self::STATUS_OPEN, self::STATUS_INVOICED, self::STATUS_CLOSED];

        // Invoice yang tiketnya belum diterima reception
        $tiketBelumDiterima = fn ($i) => $i->whereHas('ticket', fn ($t) => $t->where('status', '!=', 'received'));
        // Invoice yang belum dibayar
        $belumDibayar = fn ($i) => $i->where(fn ($i) => $i->whereNull('invoices.status')->orWhere('invoices.status', '!=', Invoice::STATUS_PAID));

        return match ($tahap) {
            'draft'     => $query->where('status', self::STATUS_DRAFT),
            'cancelled' => $query->where('status', self::STATUS_CANCELLED),
            'open'      => $query->whereIn('status', self::STATUS_BISA_DITAGIH)
                ->whereDoesntHave('invoices'),
            'delivery'  => $query->whereIn('status', $aktif)
                ->whereHas('invoices', $tiketBelumDiterima),
            'invoice'   => $query->whereIn('status', $aktif)
                ->whereDoesntHave('invoices', $tiketBelumDiterima)
                ->whereHas('invoices', $belumDibayar),
            'completed' => $query->whereIn('status', $aktif)
                ->whereDoesntHave('invoices', $tiketBelumDiterima)
                ->whereDoesntHave('invoices', $belumDibayar)
                ->where(fn ($q) => $q->whereHas('invoices')->orWhere('status', self::STATUS_CLOSED)),
            default     => $query,
        };
    }

    // Tahap PO ini (lihat scopeTahap)
    public function tahapSekarang(): ?string
    {
        foreach (array_keys(self::TAHAP) as $tahap) {
            if (static::tahap($tahap)->whereKey($this->getKey())->exists()) {
                return $tahap;
            }
        }

        return null;
    }

    public function scopeBisaDitagih($query)
    {
        return $query->whereIn('status', self::STATUS_BISA_DITAGIH);
    }

    public function bisaDitagih(): bool
    {
        return in_array($this->status, self::STATUS_BISA_DITAGIH, true);
    }

    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function isClosed(): bool
    {
        return $this->status === self::STATUS_CLOSED;
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    /**
     * Recompute open/invoiced status from current invoice count.
     * Draft, closed & cancelled are left untouched — those are manual admin decisions.
     */
    public function syncStatus(): void
    {
        if (! $this->bisaDitagih()) {
            return;
        }

        $this->update([
            'status' => $this->invoices()->exists() ? self::STATUS_INVOICED : self::STATUS_OPEN,
        ]);
    }
}
