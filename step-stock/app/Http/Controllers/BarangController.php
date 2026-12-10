<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Barang;
use Maatwebsite\Excel\Facades\Excel;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use App\Exports\BarangExport;

class BarangController extends Controller
{
    /**
     * Halaman Data Barang. Tabel, tambah/edit, hapus, dan import ditangani komponen Livewire BarangTable.
     */
    public function index()
    {
        return view('barang.index');
    }

    public function export(Request $request)
    {
        try {
            // Increase memory limit and execution time for large exports
            ini_set('memory_limit', '1024M');
            ini_set('max_execution_time', 300); // 5 minutes
            
            $selectedIds = $request->query('ids');
            
            // Convert string IDs ke array jika ada
            if ($selectedIds) {
                $selectedIds = explode(',', $selectedIds);
                $selectedIds = array_filter($selectedIds); // Remove empty values
            }
            
            // Debug log
            \Illuminate\Support\Facades\Log::info('Export requested', [
                'selectedIds' => $selectedIds,
                'count_selected' => $selectedIds ? count($selectedIds) : 0
            ]);
            
            // Pastikan ada data untuk di-export
            $query = Barang::query();
            if ($selectedIds && !empty($selectedIds)) {
                $query->whereIn('id', $selectedIds);
            }
            $count = $query->count();
            
            if ($count == 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak ada data untuk di-export'
                ], 404);
            }
            
            \Illuminate\Support\Facades\Log::info('Exporting ' . $count . ' records');
            
            // Generate filename dengan timestamp
            $filename = 'data_barang_' . date('Y-m-d_H-i-s') . '.xlsx';
            
            // Use queued export for large datasets
            if ($count > 1000) {
                // For very large datasets, we could use queued exports
                // But for now, let's try with chunked reading
                \Illuminate\Support\Facades\Log::info('Large dataset detected, using chunked export');
            }
            
            // Download file Excel dengan chunked reading
            return Excel::download(new BarangExport($selectedIds), $filename, \Maatwebsite\Excel\Excel::XLSX);
            
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Export error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Error saat export: ' . $e->getMessage()
            ], 500);
        }
    }


    public function printBarcode(Request $request)
    {
        $ids = $request->query('ids');
        
        if (empty($ids)) {
            $barangs = Barang::all();
        } else {
            $idsArray = explode(',', $ids);
            $barangs = Barang::whereIn('id', $idsArray)->get();
        }
        
        // Generate barcode for each item - make QR code even smaller for better layout
        $renderer = new ImageRenderer(
            new RendererStyle(80), // Smaller QR code size
            new SvgImageBackEnd()
        );

        $writer = new Writer($renderer);

        foreach ($barangs as $barang) {
            // Generate QR code with simpler HTML
            $qrCode = $writer->writeString($barang->kode);
            $barang->barcode_html = $qrCode;
            
            // Set default values
            $barang->stok_maximum = $barang->stok_maximum ?? 0;
            $barang->stok_minimum = $barang->stok_minimum ?? 0;
        }
        
        return view('barang.print_barcode', compact('barangs'));
    }


    /**
     * Method untuk menampilkan data barang dengan atribut terbatas untuk admin divisi dan kepala divisi
     */
    public function indexForDivision()
    {
        // Check authorization - hanya admin divisi dan kepala divisi
        if (!in_array(auth()->user()->role->role, ['admin divisi', 'kepala divisi'])) {
            return redirect('/')->with('error', 'Anda tidak memiliki akses ke halaman ini.');
        }

        return view('barang.division');
    }

    
}
