<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * PO untuk PB gudang (menu Purchase Order > Warehouse). Lihat App\Livewire\Admin\PoWarehouseForm.
 */
class PoWarehouse extends Model
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_SENT = 'sent';
    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_LABEL = [
        'draft'     => 'Waiting for Signature',
        'sent'      => 'Signed',
        'cancelled' => 'Cancelled',
    ];

    public const STATUS_BADGE = [
        'draft'     => 'warning',
        'sent'      => 'success',
        'cancelled' => 'danger',
    ];

    protected $table = 'po_warehouse';

    protected $fillable = [
        'nomor_po', 'kode_po', 'supplier_id', 'tanggal_po', 'discount_percent', 'vat_percent',
        'total_amount', 'discount_amount', 'subtotal_amount', 'vat_amount', 'grand_total',
        'catatan', 'department_id', 'status', 'file_signed', 'purchase_order_id', 'created_by',
    ];

    protected $casts = [
        'tanggal_po'       => 'date',
        'discount_percent' => 'float',
        'vat_percent'      => 'float',
        'total_amount'     => 'float',
        'discount_amount'  => 'float',
        'subtotal_amount'  => 'float',
        'vat_amount'       => 'float',
        'grand_total'      => 'float',
    ];

    public function items()
    {
        return $this->hasMany(PoWarehouseItem::class);
    }

    public function supplier()
    {
        return $this->belongsTo(User::class, 'supplier_id');
    }

    // Department pemohon; pejabatnya tanda tangan di kolom "Checked by"
    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function deliveries()
    {
        return $this->hasMany(Delivery::class, 'po_warehouse_id');
    }

    /* ---------- Tahap PO (menu Purchase Order Warehouse, tab Control PO) ---------- */

    /**
     * Tahap = tahap paling awal yang masih ada pekerjaannya:
     *  draft     : belum ditandatangani
     *  open      : sudah TTD, belum ada surat jalan (dan PO belum di-close)
     *  delivery  : ada SJ, tapi masih ada SJ dalam perjalanan atau qty diterima belum lengkap (PO belum di-close)
     *  invoice   : pengiriman selesai, masih ada SJ diterima yang belum ditagih atau invoice yang belum dibayar
     *  completed : pengiriman selesai dan semua tagihan sudah dibayar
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

    public function scopeTahap($query, string $tahap)
    {
        $sjAktif = fn ($q) => $q->where('status', '!=', Delivery::STATUS_CANCELLED);
        $sjDiterima = fn ($q) => $q->whereIn('status', [Delivery::STATUS_RECEIVED, Delivery::STATUS_PARTIAL]);
        $poClosed = fn ($q) => $q->where('status', PurchaseOrder::STATUS_CLOSED);

        // Total qty diterima gudang sudah >= total qty PO
        $qtyLengkap = '(select coalesce(sum(i.qty), 0) from po_warehouse_items i where i.po_warehouse_id = po_warehouse.id)
            <= (select coalesce(sum(di.qty_terima), 0) from delivery_items di join deliveries d on d.id = di.delivery_id
                where d.po_warehouse_id = po_warehouse.id and d.status in (?, ?))';
        $statusDiterima = [Delivery::STATUS_RECEIVED, Delivery::STATUS_PARTIAL];

        // Tidak ada SJ dalam perjalanan, dan barang sudah lengkap atau PO sudah di-close
        $pengirimanSelesai = fn ($q) => $q
            ->whereDoesntHave('deliveries', fn ($d) => $d->where('status', Delivery::STATUS_SHIPPED))
            ->where(fn ($q) => $q->whereRaw($qtyLengkap, $statusDiterima)->orWhereHas('purchaseOrder', $poClosed));

        // Masih ada SJ diterima yang belum ditagih, atau invoice yang belum dibayar
        $tagihanBelumSelesai = fn ($q) => $q->where(fn ($q) => $q
            ->whereHas('deliveries', fn ($d) => $sjDiterima($d)->whereNull('invoice_id'))
            ->orWhereHas('deliveries.invoice', fn ($i) => $i->where(fn ($i) => $i->whereNull('status')->orWhere('status', '!=', Invoice::STATUS_PAID)))
        );

        return match ($tahap) {
            'draft'     => $query->where('status', self::STATUS_DRAFT),
            'cancelled' => $query->where('status', self::STATUS_CANCELLED),
            'open'      => $query->where('status', self::STATUS_SENT)
                ->whereDoesntHave('deliveries', $sjAktif)
                ->whereDoesntHave('purchaseOrder', $poClosed),
            'delivery'  => $query->where('status', self::STATUS_SENT)
                ->whereHas('deliveries', $sjAktif)
                ->where(fn ($q) => $q
                    ->whereHas('deliveries', fn ($d) => $d->where('status', Delivery::STATUS_SHIPPED))
                    ->orWhere(fn ($q) => $q->whereRaw("not {$qtyLengkap}", $statusDiterima)->whereDoesntHave('purchaseOrder', $poClosed))),
            'invoice'   => $query->where('status', self::STATUS_SENT)->where($pengirimanSelesai)->where($tagihanBelumSelesai),
            'completed' => $query->where('status', self::STATUS_SENT)->where($pengirimanSelesai)->whereNot($tagihanBelumSelesai),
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

    public function namaSupplier(): string
    {
        return $this->supplier?->company?->name ?? $this->supplier?->name ?? '-';
    }

    /**
     * Tanggal kirim di dokumen PO: 5 hari kerja setelah tanggal PO (sama dengan step-stock).
     */
    public function tanggalKirim(): Carbon
    {
        $tanggal = Carbon::parse($this->tanggal_po);
        for ($hari = 0; $hari < 5;) {
            $tanggal->addDay();
            if (! $tanggal->isWeekend()) {
                $hari++;
            }
        }

        return $tanggal;
    }
}
