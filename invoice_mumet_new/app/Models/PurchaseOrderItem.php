<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Barang di PO General (disalin dari item PB General, tanpa harga).
 */
class PurchaseOrderItem extends Model
{
    protected $fillable = ['purchase_order_id', 'pb_general_item_id', 'kode_barang', 'nama_barang', 'satuan', 'qty'];

    protected $casts = [
        'qty' => 'float',
    ];

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function pbItem(): BelongsTo
    {
        return $this->belongsTo(PbGeneralItem::class, 'pb_general_item_id');
    }

    public function deliveryItems(): HasMany
    {
        return $this->hasMany(GeneralDeliveryItem::class);
    }

    /*
     * Rekap pengiriman (butuh deliveryItems.delivery dimuat). SJ batal & ditolak diabaikan,
     * jadi barangnya bisa dikirim ulang; SJ diterima dihitung qty diterimanya.
     */
    public function qtyDalamPengiriman(): float
    {
        return (float) $this->deliveryItems
            ->filter(fn (GeneralDeliveryItem $i) => $i->delivery?->status === GeneralDelivery::STATUS_SHIPPED)
            ->sum('qty_kirim');
    }

    public function qtyDiterima(): float
    {
        return (float) $this->deliveryItems
            ->filter(fn (GeneralDeliveryItem $i) => $i->delivery?->sudahDiterima())
            ->sum('qty_terima');
    }

    public function sisaKirim(): float
    {
        return max(0, round($this->qty - $this->qtyDalamPengiriman() - $this->qtyDiterima(), 2));
    }

    /**
     * Qty item PB yang belum dibuatkan PO (PO cancelled tidak dihitung).
     */
    public static function sisaPb(PbGeneralItem $pbItem, ?int $kecualiPoId = null): float
    {
        $dipesan = self::where('pb_general_item_id', $pbItem->id)
            ->when($kecualiPoId, fn ($q) => $q->where('purchase_order_id', '!=', $kecualiPoId))
            ->whereHas('purchaseOrder', fn ($q) => $q->where('status', '!=', PurchaseOrder::STATUS_CANCELLED))
            ->sum('qty');

        return max(0, round((float) $pbItem->qty - (float) $dipesan, 2));
    }
}
