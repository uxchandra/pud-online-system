<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Delivery;
use App\Services\WarehouseSync;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * API sinkronisasi untuk sistem gudang (step-stock). Dilindungi middleware VerifySyncToken.
 */
class SyncController extends Controller
{
    /**
     * Terima kumpulan event dari gudang. Tiap event diproses terpisah: yang gagal dilaporkan
     * di "results" supaya gudang mencoba lagi nanti, yang berhasil tidak diproses dua kali.
     */
    public function events(Request $request, WarehouseSync $sync)
    {
        $data = $request->validate([
            'events'           => 'required|array|max:100',
            'events.*.uuid'    => 'required|uuid',
            'events.*.type'    => 'required|string|max:50',
            'events.*.payload' => 'required|array',
        ]);

        $results = [];
        foreach ($data['events'] as $event) {
            try {
                $sync->terima($event['uuid'], $event['type'], $event['payload']);
                $results[] = ['uuid' => $event['uuid'], 'ok' => true];
            } catch (Throwable $e) {
                Log::warning('Sync event gagal', ['uuid' => $event['uuid'], 'type' => $event['type'], 'error' => $e->getMessage()]);
                $results[] = ['uuid' => $event['uuid'], 'ok' => false, 'error' => $e->getMessage()];
            }
        }

        return response()->json(['results' => $results]);
    }

    /**
     * Perubahan untuk gudang setelah id tertentu (gudang menyimpan id terakhir yang sudah diproses).
     */
    public function changes(Request $request)
    {
        $after = max(0, (int) $request->query('after', 0));

        $changes = DB::table('sync_outbox')
            ->where('id', '>', $after)
            ->orderBy('id')
            ->limit(100)
            ->get()
            ->map(fn ($row) => ['id' => $row->id, 'type' => $row->type, 'payload' => json_decode($row->payload, true)]);

        return response()->json(['changes' => $changes]);
    }

    /**
     * Surat jalan yang belum diterima gudang (dan yang dibatalkan 60 hari terakhir), untuk mengisi
     * SJ yang terlewat di gudang. Lihat `php artisan sync:invoice --ambil-sj` di step-stock.
     */
    public function deliveries()
    {
        $deliveries = Delivery::where('status', Delivery::STATUS_SHIPPED)
            ->orWhere(fn ($q) => $q->where('status', Delivery::STATUS_CANCELLED)->where('updated_at', '>=', now()->subDays(60)))
            ->orderBy('id')
            ->get()
            ->map(fn (Delivery $delivery) => $delivery->payloadGudang());

        return response()->json(['deliveries' => $deliveries]);
    }
}
