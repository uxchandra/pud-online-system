<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\StoEvent;
use App\Models\StoItem;
use App\Models\StoStockSnapshot;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class StoService
{
    /**
     * Tutup event STO: simpan snapshot stok semua barang, samakan stok sistem dengan stok aktual hasil scan,
     * tutup semua item STO dan ubah status event menjadi closed.
     *
     * @throws RuntimeException bila event tidak bisa direset (pesan siap ditampilkan)
     */
    public function resetStok(StoEvent $event): void
    {
        if ($event->status !== 'active') {
            throw new RuntimeException('Hanya event dengan status active yang dapat direset stoknya.');
        }

        $minusTanpaReason = StoItem::where('sto_event_id', $event->id)
            ->where('selisih', '<', 0)
            ->where(fn ($q) => $q->whereNull('reason')->orWhereRaw('TRIM(reason) = ""'))
            ->count();

        if ($minusTanpaReason > 0) {
            throw new RuntimeException("Reset stok tidak dapat dilakukan. Masih terdapat {$minusTanpaReason} item dengan selisih minus yang belum diisi reason.");
        }

        DB::transaction(function () use ($event) {
            $stoItems = StoItem::where('sto_event_id', $event->id)->get();
            $scanned = $stoItems->keyBy('barang_id');
            $waktu = now();

            // Snapshot semua barang (yang di-STO maupun tidak)
            $rows = Barang::select('id', 'kode', 'nama_barang', 'stok')->get()->map(function ($b) use ($scanned, $event, $waktu) {
                $s = $scanned->get($b->id);
                return [
                    'sto_event_id' => $event->id,
                    'barang_id'    => $b->id,
                    'kode_barang'  => $b->kode,
                    'nama_barang'  => $b->nama_barang,
                    'stok_sistem'  => $b->stok,
                    'stok_aktual'  => $s?->stok_aktual,
                    'selisih'      => $s?->selisih,
                    'reason'       => $s?->reason,
                    'is_scanned'   => (bool) $s,
                    'scanned_by'   => $s?->scanned_by,
                    'waktu_scan'   => $s ? $s->waktu_scan : $waktu,
                    'created_at'   => $waktu,
                    'updated_at'   => $waktu,
                ];
            })->all();

            foreach (array_chunk($rows, 500) as $chunk) {
                StoStockSnapshot::insert($chunk);
            }

            // Stok sistem = stok aktual hasil STO (lewat model supaya tercatat di activity log), item STO ditutup
            $barangs = Barang::whereIn('id', $stoItems->pluck('barang_id'))->get()->keyBy('id');
            foreach ($stoItems as $item) {
                if ($barang = $barangs->get($item->barang_id)) {
                    $barang->stok = $item->stok_aktual;
                    $barang->save();
                }
                $item->update(['status' => 'close']);
            }

            $event->forceFill(['status' => 'closed', 'reset_date' => $waktu])->save();
        });
    }
}
