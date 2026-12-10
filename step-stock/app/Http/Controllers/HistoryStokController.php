<?php

namespace App\Http\Controllers;

use App\Models\StoEvent;
use App\Exports\HistoryStokExport;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Http\Request;

class HistoryStokController extends Controller
{
    /**
     * Tampilkan halaman History Stok.
     */
    public function index()
    {
        // Pilihan event, filter & tabel ditangani komponen Livewire HistoryStokTable
        return view('history-stok.index');
    }

    /**
     * Export data snapshot ke Excel.
     */
    public function export(Request $request)
    {
        $eventId = $request->get('event_id');
        $scanFilter = $request->get('scan_filter', 'all');

        if (!$eventId) {
            return back()->with('error', 'Pilih event STO terlebih dahulu.');
        }

        $event = StoEvent::find($eventId);
        $eventName = $event ? preg_replace('/[^a-zA-Z0-9\-_]/', '-', $event->nama_event) : 'event';
        $filename = 'history-stok-' . $eventName . '-' . date('Ymd-His') . '.xlsx';

        try {
            return Excel::download(new HistoryStokExport($eventId, $scanFilter), $filename);
        }
        catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengexport data: ' . $e->getMessage()
            ], 500);
        }
    }
}
