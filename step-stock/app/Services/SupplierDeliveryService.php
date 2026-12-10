<?php

namespace App\Services;

use App\Models\BarangMasukItem;
use App\Models\PbDetail;
use App\Models\PbIn;
use App\Models\SupplierDelivery;
use App\Models\SupplierDeliveryItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Surat jalan supplier dari sistem invoice (SIS):
 * - simpanDariInvoice() / batalDariInvoice(): diterapkan dari sinkronisasi (delivery.created / delivery.cancelled)
 * - terima(): Scan SJ -> barang masuk per PB (stok & qty diterima PB bertambah), qty diterima dilaporkan ke SIS
 * - hitungUlang(): barang masuk hasil scan diedit/dihapus -> qty diterima SJ dihitung ulang & dilaporkan lagi
 */
class SupplierDeliveryService
{
    public function __construct(private BarangMasukService $barangMasuk, private InvoiceSync $sync)
    {
    }

    public function simpanDariInvoice(array $data): void
    {
        $sj = SupplierDelivery::where('uuid', $data['uuid'])->lockForUpdate()->first();
        // SJ yang sudah diterima tidak diubah lagi oleh kiriman ulang
        if ($sj && $sj->status !== SupplierDelivery::STATUS_SHIPPED) {
            return;
        }

        $sj ??= new SupplierDelivery(['uuid' => $data['uuid']]);
        $sj->fill([
            'nomor_sj'      => $data['nomor_sj'],
            'nomor_po'      => $data['nomor_po'] ?? null,
            'supplier'      => $data['supplier'] ?? null,
            'tanggal_kirim' => $data['tanggal_kirim'] ?? null,
            'driver'        => $data['driver'] ?? null,
            'no_kendaraan'  => $data['no_kendaraan'] ?? null,
            'status'        => SupplierDelivery::STATUS_SHIPPED,
        ])->save();

        foreach ($data['items'] ?? [] as $item) {
            $pbDetail = ! empty($item['pb_item_uuid']) ? PbDetail::where('uuid', $item['pb_item_uuid'])->first() : null;
            if (! $pbDetail) {
                Log::warning('Item SJ dari invoice tidak cocok dengan item PB gudang', ['nomor_sj' => $data['nomor_sj'], 'item' => $item]);
            }

            SupplierDeliveryItem::updateOrCreate(['uuid' => $item['uuid']], [
                'supplier_delivery_id' => $sj->id,
                'pb_detail_id'         => $pbDetail?->id,
                'kode_barang'          => $item['kode_barang'] ?? null,
                'nama_barang'          => $item['nama_barang'] ?? '-',
                'satuan'               => $item['satuan'] ?? null,
                'qty_kirim'            => (int) $item['qty_kirim'],
            ]);
        }
    }

    public function batalDariInvoice(array $data): void
    {
        SupplierDelivery::where('uuid', $data['uuid'])
            ->where('status', SupplierDelivery::STATUS_SHIPPED)
            ->update(['status' => SupplierDelivery::STATUS_CANCELLED]);
    }

    /**
     * @param  array<int, int>  $qtyTerima  [supplier_delivery_item_id => qty diterima]
     */
    public function terima(SupplierDelivery $sj, array $qtyTerima, int $userId): void
    {
        DB::transaction(function () use ($sj, $qtyTerima, $userId) {
            $sj = SupplierDelivery::with('items.pbDetail')->lockForUpdate()->findOrFail($sj->id);
            if ($sj->status === SupplierDelivery::STATUS_CANCELLED) {
                throw new RuntimeException('Surat Jalan ini sudah dibatalkan supplier.');
            }
            if ($sj->status === SupplierDelivery::STATUS_RECEIVED) {
                throw new RuntimeException('Nomor Surat Jalan sudah pernah discan!');
            }

            $tanpaPb = $sj->items->first(fn ($item) => ! $item->pbDetail?->barang_id);
            if ($tanpaPb) {
                throw new RuntimeException("Barang {$tanpaPb->nama_barang} tidak ditemukan di PB gudang. Hubungi admin.");
            }

            foreach ($sj->items as $item) {
                $qty = (int) ($qtyTerima[$item->id] ?? 0);
                if ($qty < 0 || $qty > $item->qty_kirim) {
                    throw new RuntimeException("Qty diterima {$item->nama_barang} harus 0 sampai {$item->qty_kirim}.");
                }
                $item->qty_terima = $qty;
            }
            if ($sj->items->sum('qty_terima') === 0) {
                throw new RuntimeException('Isi qty diterima minimal untuk satu barang.');
            }

            // Satu barang masuk per PB, supaya edit/hapus barang masuk tetap menyesuaikan PB yang benar
            foreach ($sj->items->filter(fn ($item) => $item->qty_terima > 0)->groupBy('pbDetail.pb_in_id') as $pbInId => $items) {
                $this->barangMasuk->simpan(
                    now()->toDateTimeString(),
                    $items->map(fn ($item) => ['barang_id' => $item->pbDetail->barang_id, 'qty' => $item->qty_terima])->values()->all(),
                    $userId,
                    $sj->nomor_sj,
                    (int) $pbInId
                );

                foreach ($items as $item) {
                    $item->pbDetail->increment('qty_diterima', $item->qty_terima);
                }
                PbIn::find($pbInId)?->updateStatusControl();
            }

            $sj->items->each->save();
            $sj->update(['status' => SupplierDelivery::STATUS_RECEIVED, 'received_at' => now(), 'received_by' => $userId]);

            $this->sync->kirimPenerimaanSj($sj->refresh());
        });
    }

    /**
     * Qty diterima SJ dihitung ulang dari barang masuk hasil scan-nya (setelah diedit/dihapus di menu Barang Masuk).
     */
    public function hitungUlang(?string $nomorSj): void
    {
        $sj = $nomorSj ? SupplierDelivery::with('items.pbDetail')->where('nomor_sj', $nomorSj)->first() : null;
        if (! $sj || $sj->status !== SupplierDelivery::STATUS_RECEIVED) {
            return;
        }

        foreach ($sj->items as $item) {
            $item->update(['qty_terima' => ! $item->pbDetail ? 0 : (int) BarangMasukItem::query()
                ->join('barang_masuks', 'barang_masuks.id', '=', 'barang_masuk_items.barang_masuk_id')
                ->where('barang_masuks.nomor_surat_jalan', $sj->nomor_sj)
                ->where('barang_masuks.pb_in_id', $item->pbDetail->pb_in_id)
                ->where('barang_masuk_items.barang_id', $item->pbDetail->barang_id)
                ->sum('barang_masuk_items.quantity')]);
        }

        $this->sync->kirimPenerimaanSj($sj->refresh());
    }
}
