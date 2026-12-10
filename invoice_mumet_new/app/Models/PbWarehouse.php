<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * PB dari sistem gudang (step-stock). Lihat App\Services\WarehouseSync untuk alur sinkronisasinya.
 */
class PbWarehouse extends Model
{
    public const STATUS_MENUNGGU = 'menunggu';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_PARTIAL = 'partial';
    public const STATUS_CLOSED = 'closed';

    public const STATUS_LABEL = [
        'menunggu' => 'Pending Approval',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
        'partial'  => 'Partially Received',
        'closed'   => 'Completed',
    ];

    protected $table = 'pb_warehouse';

    protected $fillable = [
        'uuid', 'source_id', 'nomor_pb', 'tanggal_pengajuan', 'dibuat_oleh', 'departemen', 'catatan',
        'status', 'catatan_manager', 'approved_by', 'approved_at',
    ];

    protected $casts = [
        'tanggal_pengajuan' => 'datetime',
        'approved_at'       => 'datetime',
    ];

    public function items()
    {
        return $this->hasMany(PbWarehouseItem::class);
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public const STATUS_BADGE = [
        'menunggu' => 'warning',
        'approved' => 'brand',
        'rejected' => 'danger',
        'partial'  => 'warning',
        'closed'   => 'success',
    ];

    /**
     * Setelah disetujui, manager masih bisa mengubah qty/PO sampai barang diterima lengkap.
     */
    public function bisaDiubahManager(): bool
    {
        return in_array($this->status, [self::STATUS_MENUNGGU, self::STATUS_APPROVED, self::STATUS_PARTIAL], true);
    }

    public static function bolehMengelola(?User $user): bool
    {
        return in_array($user?->role?->name, ['manager', 'admin'], true);
    }

    /**
     * Antrekan kondisi terbaru PB untuk diambil gudang (status, qty disetujui, no PO per item).
     */
    public function kirimKeGudang(): void
    {
        $this->loadMissing('items.purchaseOrder', 'approvedBy');

        DB::table('sync_outbox')->insert([
            'type'       => 'pb.updated',
            'payload'    => json_encode([
                'uuid'            => $this->uuid,
                'status'          => $this->status,
                'catatan_manager' => $this->catatan_manager,
                'approved_by'     => $this->approvedBy?->name,
                'approved_at'     => $this->approved_at?->toIso8601String(),
                'items'           => $this->items->map(fn (PbWarehouseItem $item) => [
                    'uuid'          => $item->uuid,
                    'status'        => $item->status,
                    'qty_disetujui' => $item->qty_disetujui,
                    'no_po'         => $item->purchaseOrder?->po_number,
                ])->values()->all(),
            ]),
            'created_at' => now(),
        ]);
    }
}
