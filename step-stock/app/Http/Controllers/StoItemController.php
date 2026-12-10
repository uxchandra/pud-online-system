<?php

namespace App\Http\Controllers;

use App\Models\StoEvent;
use App\Exports\StoItemsExport;
use App\Exports\StoItemsSummaryExport;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Http\Request;

class StoItemController extends Controller
{
    public function index()
    {
        // Filter, tabel, edit & hapus hasil scan ditangani komponen Livewire StoItemTable
        return view('sto.items.index');
    }

    public function export(Request $request)
    {
        $eventId = $request->get('event_id');
        $filters = [
            'status' => $request->get('status_filter'),
            'discrepancy' => $request->get('discrepancy_filter'),
        ];

        // Generate filename
        $filename = 'sto-items-' . date('Y-m-d-H-i-s') . '.xlsx';
        
        // Jika ada event_id, tambahkan nama event ke filename
        if ($eventId) {
            $event = StoEvent::find($eventId);
            if ($event) {
                $eventName = preg_replace('/[^a-zA-Z0-9\-_]/', '-', $event->nama_event);
                $filename = 'sto-items-' . $eventName . '-' . '.xlsx';
            }
        }

        try {
            return Excel::download(new StoItemsExport($eventId, $filters), $filename);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengexport data: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Export STO Items Summary (hanya items dengan discrepancy)
     */
    public function exportSummary(Request $request)
    {
        $eventId = $request->get('event_id');
        
        $filters = [
            'status' => $request->get('status_filter'),
            'discrepancy' => 'all_except_sesuai', // Hanya yang ada selisih
        ];

        $filename = 'sto-items-summary-' . date('Y-m-d-H-i-s') . '.xlsx';
        
        if ($eventId) {
            $event = StoEvent::find($eventId);
            if ($event) {
                $eventName = preg_replace('/[^a-zA-Z0-9\-_]/', '-', $event->nama_event);
                $filename = 'sto-items-summary-' . $eventName . '-' . '.xlsx';
            }
        }

        try {
            return Excel::download(new StoItemsSummaryExport($eventId, $filters), $filename);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengexport summary: ' . $e->getMessage()
            ], 500);
        }
    }
}
