<?php

namespace App\Services;

use App\Models\Delivery;
use App\Models\PbWarehouse;
use App\Models\PbWarehouseItem;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Sinkronisasi dengan sistem gudang (step-stock, server lokal kantor).
 *
 * Hosting tidak bisa menghubungi server lokal, jadi semua koneksi dimulai dari gudang:
 * - Gudang mengirim event lewat POST /api/sync/events  -> terima()
 * - Gudang mengambil perubahan lewat GET /api/sync/changes?after=<id> (tabel sync_outbox)
 *
 * Event dari gudang:
 * - pb.submitted : PB baru dibuat di gudang (atau dikirim ulang selama masih menunggu persetujuan)
 * - pb.progress  : qty diterima per item berubah (barang masuk / Control PB di gudang)
 * - delivery.received : surat jalan supplier di-Scan SJ di gudang, berisi qty diterima per item SJ
 *
 * Perubahan untuk gudang (sync_outbox): pb.updated, delivery.created, delivery.cancelled
 */
class WarehouseSync
{
    /**
     * Proses satu event; event yang sudah pernah diproses (uuid sama) dilewati.
     */
    public function terima(string $eventUuid, string $type, array $payload): void
    {
        DB::transaction(function () use ($eventUuid, $type, $payload) {
            if (DB::table('sync_inbox')->where('event_uuid', $eventUuid)->lockForUpdate()->exists()) {
                return;
            }

            match ($type) {
                'pb.submitted' => $this->pbSubmitted($payload),
                'pb.progress'  => $this->pbProgress($payload),
                'delivery.received' => $this->deliveryReceived($payload),
                default        => throw new InvalidArgumentException("Tipe event tidak dikenal: {$type}"),
            };

            DB::table('sync_inbox')->insert(['event_uuid' => $eventUuid, 'type' => $type, 'processed_at' => now()]);
        });
    }

    private function pbSubmitted(array $data): void
    {
        $pb = PbWarehouse::where('uuid', $data['uuid'])->first();

        // Sudah diproses manager: hanya data referensi barang yang diperbarui (kiriman ulang dari gudang),
        // qty, status & PO hasil keputusan manager tidak boleh ditimpa
        if ($pb && $pb->status !== PbWarehouse::STATUS_MENUNGGU) {
            if (! empty($data['departemen'])) {
                $pb->update(['departemen' => $data['departemen']]);
            }
            foreach ($data['items'] as $item) {
                $pb->items()->where('uuid', $item['uuid'])->update($this->referensiBarang($item));
            }
            return;
        }

        if (PbWarehouse::where('nomor_pb', $data['nomor_pb'])->where('uuid', '!=', $data['uuid'])->exists()) {
            throw new InvalidArgumentException("Nomor PB {$data['nomor_pb']} sudah dipakai PB lain.");
        }

        $pb = PbWarehouse::updateOrCreate(['uuid' => $data['uuid']], [
            'source_id'         => $data['source_id'] ?? null,
            'nomor_pb'          => $data['nomor_pb'],
            'tanggal_pengajuan' => $data['tanggal_pengajuan'],
            'dibuat_oleh'       => $data['dibuat_oleh'] ?? null,
            'departemen'        => $data['departemen'] ?? null,
            'catatan'           => $data['catatan'] ?? null,
            'status'            => PbWarehouse::STATUS_MENUNGGU,
        ]);

        $uuidItem = array_column($data['items'], 'uuid');
        $pb->items()->whereNotIn('uuid', $uuidItem)->delete();

        foreach ($data['items'] as $item) {
            $pb->items()->updateOrCreate(['uuid' => $item['uuid']], $this->referensiBarang($item) + [
                'qty_diminta'   => (int) $item['qty_diminta'],
                'qty_disetujui' => (int) $item['qty_diminta'],
                'status'        => 'menunggu',
            ]);
        }
    }

    /**
     * Salinan data barang dari gudang (nama, supplier, harga master, kode PO jenis barang).
     */
    private function referensiBarang(array $item): array
    {
        return [
            'kode_barang'     => $item['kode_barang'] ?? null,
            'nama_barang'     => $item['nama_barang'],
            'satuan'          => $item['satuan'] ?? null,
            'supplier_gudang' => $item['supplier_gudang'] ?? null,
            'harga_gudang'    => isset($item['harga']) ? (float) $item['harga'] : null,
            'jenis_barang'    => $item['jenis_barang'] ?? null,
            'kode_po'         => $item['kode_po'] ?? null,
        ];
    }

    private function pbProgress(array $data): void
    {
        $pb = PbWarehouse::where('uuid', $data['uuid'])->first();
        if (! $pb) {
            throw new InvalidArgumentException("PB {$data['uuid']} belum ada di sistem invoice.");
        }

        foreach ($data['items'] as $item) {
            PbWarehouseItem::where('pb_warehouse_id', $pb->id)->where('uuid', $item['uuid'])
                ->update(['qty_diterima' => max(0, (int) $item['qty_diterima'])]);
        }

        // Status penerimaan hanya berlaku untuk PB yang sudah disetujui
        if (in_array($pb->status, [PbWarehouse::STATUS_APPROVED, PbWarehouse::STATUS_PARTIAL, PbWarehouse::STATUS_CLOSED], true)) {
            $pb->update(['status' => match ($data['status_control'] ?? 'open') {
                'partial' => PbWarehouse::STATUS_PARTIAL,
                'closed'  => PbWarehouse::STATUS_CLOSED,
                default   => PbWarehouse::STATUS_APPROVED,
            }]);
        }
    }

    /**
     * Payload: uuid (SJ), tanggal_terima, diterima_oleh, items: [{uuid, qty_terima}].
     * Berisi kondisi lengkap penerimaan, jadi aman bila dikirim ulang (koreksi dari gudang).
     */
    private function deliveryReceived(array $data): void
    {
        $delivery = Delivery::with('items')->where('uuid', $data['uuid'])->lockForUpdate()->first();
        if (! $delivery) {
            throw new InvalidArgumentException("Surat jalan {$data['uuid']} belum ada di sistem invoice.");
        }

        $terima = collect($data['items'] ?? [])->mapWithKeys(fn ($item) => [$item['uuid'] => max(0, (int) $item['qty_terima'])]);
        foreach ($delivery->items as $item) {
            $item->update(['qty_terima' => $terima[$item->uuid] ?? 0]);
        }

        $kurang = $delivery->items->contains(fn ($item) => $item->qty_terima < $item->qty_kirim);
        $delivery->update([
            'status'         => $kurang ? Delivery::STATUS_PARTIAL : Delivery::STATUS_RECEIVED,
            'tanggal_terima' => isset($data['tanggal_terima']) ? \Carbon\Carbon::parse($data['tanggal_terima']) : now(),
            'diterima_oleh'  => $data['diterima_oleh'] ?? null,
        ]);
    }
}
