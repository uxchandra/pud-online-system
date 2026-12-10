<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Surat jalan supplier untuk PO warehouse. Dibuat supplier di SIS, diterima gudang lewat Scan SJ
 * (qty diterima masuk lewat event delivery.received, lihat App\Services\WarehouseSync).
 */
class Delivery extends Model
{
    public const STATUS_SHIPPED = 'shipped';
    public const STATUS_RECEIVED = 'received';
    public const STATUS_PARTIAL = 'partial';
    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_LABEL = [
        'shipped'   => 'Open',
        'received'  => 'Received',
        'partial'   => 'Partially Received',
        'cancelled' => 'Cancelled',
    ];

    public const STATUS_BADGE = [
        'shipped'   => 'warning',
        'received'  => 'success',
        'partial'   => 'danger',
        'cancelled' => 'default',
    ];

    protected $fillable = [
        'uuid', 'nomor_sj', 'po_warehouse_id', 'supplier_id', 'tanggal_kirim', 'driver', 'no_kendaraan',
        'catatan', 'status', 'invoice_id', 'tanggal_terima', 'diterima_oleh', 'created_by',
    ];

    protected $casts = [
        'tanggal_kirim'  => 'date',
        'tanggal_terima' => 'datetime',
    ];

    public function items()
    {
        return $this->hasMany(DeliveryItem::class);
    }

    public function po()
    {
        return $this->belongsTo(PoWarehouse::class, 'po_warehouse_id');
    }

    public function supplier()
    {
        return $this->belongsTo(User::class, 'supplier_id');
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function namaSupplier(): string
    {
        return $this->supplier?->company?->name ?? $this->supplier?->name ?? '-';
    }

    public function sudahDiterima(): bool
    {
        return in_array($this->status, [self::STATUS_RECEIVED, self::STATUS_PARTIAL], true);
    }

    // SJ yang sudah diterima gudang dan belum masuk invoice (PO closed tidak bisa diinvoice lagi)
    public function scopeSiapDitagih($query, int $supplierId)
    {
        return $query->where('supplier_id', $supplierId)
            ->whereIn('status', [self::STATUS_RECEIVED, self::STATUS_PARTIAL])
            ->whereNull('invoice_id')
            ->whereHas('po.purchaseOrder', fn ($po) => $po->where('status', '!=', PurchaseOrder::STATUS_CLOSED));
    }

    /**
     * Nilai barang yang diterima gudang, sebelum pajak (butuh items.poItem & po dimuat).
     */
    public function nilaiDiterima(): float
    {
        $nilai = $this->items->sum(fn (DeliveryItem $item) => (int) $item->qty_terima * (float) $item->poItem?->unit_price);

        return round($nilai * (1 - (float) $this->po->discount_percent / 100), 2);
    }

    /**
     * Nomor SJ: SJ/STEP/BULAN-ROMAWI/YY/urutan per tahun. Dipanggil di dalam transaksi.
     */
    public static function nomorBaru(Carbon $tanggal): string
    {
        $romawi = [null, 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'][$tanggal->month];
        $tahun = $tanggal->format('y');

        $terakhir = self::where('nomor_sj', 'like', "SJ/STEP/%/{$tahun}/%")->lockForUpdate()->pluck('nomor_sj')
            ->map(fn ($n) => (int) last(explode('/', $n)))->max() ?? 0;

        return "SJ/STEP/{$romawi}/{$tahun}/" . str_pad($terakhir + 1, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Antrekan SJ untuk diambil gudang: delivery.created (supaya bisa di-Scan SJ) atau delivery.cancelled.
     */
    public function kirimKeGudang(string $type): void
    {
        DB::table('sync_outbox')->insert([
            'type'       => $type,
            'payload'    => json_encode($type === 'delivery.created' ? $this->payloadGudang() : ['uuid' => $this->uuid, 'nomor_sj' => $this->nomor_sj]),
            'created_at' => now(),
        ]);
    }

    /**
     * Data SJ untuk gudang (event delivery.created & GET /api/sync/deliveries).
     */
    public function payloadGudang(): array
    {
        $this->loadMissing('items.poItem.pbItem.pb', 'po', 'supplier.company');

        return [
            'uuid'          => $this->uuid,
            'nomor_sj'      => $this->nomor_sj,
            'status'        => $this->status,
            'nomor_po'      => $this->po->nomor_po,
            'tanggal_kirim' => $this->tanggal_kirim->toDateString(),
            'supplier'      => $this->namaSupplier(),
            'driver'        => $this->driver,
            'no_kendaraan'  => $this->no_kendaraan,
            'items'         => $this->items->map(fn (DeliveryItem $item) => [
                'uuid'         => $item->uuid,
                // uuid PB & item PB = uuid pb_in & pb_detail di gudang
                'pb_uuid'      => $item->poItem?->pbItem?->pb?->uuid,
                'pb_item_uuid' => $item->poItem?->pbItem?->uuid,
                'kode_barang'  => $item->kode_barang,
                'nama_barang'  => $item->nama_barang,
                'satuan'       => $item->satuan,
                'qty_kirim'    => $item->qty_kirim,
            ])->values()->all(),
        ];
    }
}
