<?php

namespace App\Http\Controllers;

use App\Models\PurchaseOrder;
use App\Models\PbIn;
use App\Models\PoDelivery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\Storage;

class PurchaseOrderController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        // Tabel, pencarian, detail & upload PO ditangani komponen Livewire PurchaseOrderTable
        return view('purchase-order.index');
    }

    // Buat PO dari PB approved (?pb_id=&suppliers=): komponen Livewire PurchaseOrderForm
    public function create(Request $request)
    {
        $pb = PbIn::where('status', 'approved')->find($request->query('pb_id'));
        if (!$pb) {
            return redirect()->route('pb-in.index')->with('error', 'PB tidak ditemukan atau belum disetujui.');
        }

        return view('purchase-order.create', ['pbId' => $pb->id, 'suppliers' => $request->query('suppliers')]);
    }

    /**
     * Print PO
     */
    public function print($id)
    {
        $purchaseOrder = PurchaseOrder::with(['supplier', 'details.barang', 'createdBy'])
            ->findOrFail($id);

        // Calculate delivery date (5 business days after PO date)
        $deliveryDate = $this->calculateBusinessDays($purchaseOrder->tanggal_po, 5);

        // Get approval signatures
        $approvalSignatures = $purchaseOrder->getApprovalSignatures();

        return view('purchase-order.print', compact('purchaseOrder', 'deliveryDate', 'approvalSignatures'));
    }

    /**
     * Calculate business days (exclude weekends)
     */
    private function calculateBusinessDays($startDate, $businessDays)
    {
        $date = Carbon::parse($startDate);
        $addedDays = 0;
        
        while ($addedDays < $businessDays) {
            $date->addDay();
            
            // Skip weekends (Saturday = 6, Sunday = 0)
            if ($date->dayOfWeek !== Carbon::SATURDAY && $date->dayOfWeek !== Carbon::SUNDAY) {
                $addedDays++;
            }
        }
        
        return $date->format('l, j F Y'); // Example: "Monday, 8 May 2025"
    }

    /**
     * Show delivery form for supplier
     */
    public function showDeliveryForm($id)
    {
        $user = Auth::user();
        
        // Check if user is supplier
        if ($user->role->role !== 'supplier') {
            abort(403, 'Unauthorized');
        }
        
        $purchaseOrder = PurchaseOrder::with(['supplier', 'details.barang'])
            ->where('supplier_id', $user->supplier_id)
            ->whereIn('status', ['sent', 'open', 'partial'])
            ->findOrFail($id);
        
        // Auto update status from 'sent' to 'open' for supplier view
        if ($purchaseOrder->status === 'sent') {
            $purchaseOrder->status = 'open';
            $purchaseOrder->save();
        }
        
        return view('purchase-order.supplier-delivery', compact('purchaseOrder'));
    }

    /**
     * Print delivery note (surat jalan)
     */
    public function printDeliveryNote($id, $deliveryNumber)
    {
        $deliveryNumber = base64_decode($deliveryNumber);
        $user = Auth::user();
        
        // Check if user is supplier
        // if ($user->role->role !== 'supplier') {
        //     abort(403, 'Unauthorized');
        // }
        
        // Jika user adalah supplier, batasi hanya PO milik supplier tersebut
        if ($user->role->role === 'supplier') {
            $purchaseOrder = PurchaseOrder::with(['supplier', 'details.barang', 'details.deliveries'])
                ->where('supplier_id', $user->supplier_id)
                ->findOrFail($id);
        } else {
            // Jika user bukan supplier (admin, manager, dll), bisa akses semua PO
            $purchaseOrder = PurchaseOrder::with(['supplier', 'details.barang', 'details.deliveries'])
                ->findOrFail($id);
        }
        
        // Get deliveries for this delivery number
        $deliveries = PoDelivery::with(['poDetail.barang'])
            ->whereHas('poDetail', function($query) use ($id) {
                $query->where('purchase_order_id', $id);
            })
            ->where('nomor_surat_jalan', $deliveryNumber)
            ->get();
        
        if ($deliveries->isEmpty()) {
            abort(404, 'Surat jalan tidak ditemukan');
        }
        
        $deliveryInfo = $deliveries->first();
        
        // Generate QR code using BaconQrCode (sama seperti printBarcode)
        $renderer = new ImageRenderer(
            new RendererStyle(65), // QR code size
            new SvgImageBackEnd()
        );

        $writer = new Writer($renderer);

        // Generate QR code dengan nomor surat jalan
        $qrCodeHtml = $writer->writeString($deliveryInfo->nomor_surat_jalan);
        
        return view('purchase-order.delivery-note-print', compact(
            'purchaseOrder', 
            'deliveries', 
            'deliveryInfo', 
            'qrCodeHtml'
        ));
    }

    /**
     * Show all deliveries for PO
     */
    public function deliveries($id)
    {
        $user = Auth::user();
        
        $purchaseOrder = PurchaseOrder::with(['supplier', 'details.barang', 'details.deliveries'])
            ->findOrFail($id);
        
        // Check access based on role
        if ($user->role->role === 'supplier' && $purchaseOrder->supplier_id !== $user->supplier_id) {
            abort(403, 'Unauthorized');
        }
        
        // Group deliveries by delivery number
        $deliveryGroups = $purchaseOrder->details
            ->flatMap->deliveries
            ->groupBy('nomor_surat_jalan')
            ->map(function ($deliveries) {
                return [
                    'nomor_surat_jalan' => $deliveries->first()->nomor_surat_jalan,
                    'tanggal_pengiriman' => $deliveries->first()->tanggal_pengiriman,
                    'status' => $deliveries->first()->status,
                    'total_items' => $deliveries->count(),
                    'total_qty' => $deliveries->sum('jumlah_dikirim'),
                    'deliveries' => $deliveries
                ];
            });
        
        return view('purchase-order.deliveries', compact('purchaseOrder', 'deliveryGroups'));
    }

    /**
     * View uploaded signed PO
     */
    public function viewSigned($id)
    {
        $purchaseOrder = PurchaseOrder::findOrFail($id);
        
        // Check if signed PO exists
        if (!$purchaseOrder->file_po_signed || !Storage::disk('public')->exists($purchaseOrder->file_po_signed)) {
            abort(404, 'File PO yang ditandatangani tidak ditemukan');
        }
        
        $filePath = storage_path('app/public/' . $purchaseOrder->file_po_signed);
        $fileExtension = pathinfo($filePath, PATHINFO_EXTENSION);
        
        // For PDF files, display in browser
        if (strtolower($fileExtension) === 'pdf') {
            return response()->file($filePath, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="' . basename($filePath) . '"'
            ]);
        }
        
        // For image files, display in browser
        $mimeTypes = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png'
        ];
        
        $mimeType = $mimeTypes[strtolower($fileExtension)] ?? 'application/octet-stream';
        
        return response()->file($filePath, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline; filename="' . basename($filePath) . '"'
        ]);
    }

    /**
     * Print signed PO document (redirect to view for printing)
     */
    public function printSigned($id)
    {
        // Untuk file scan, cukup redirect ke viewSigned dengan parameter print
        return redirect()->route('purchase-order.view-signed', $id);
    }

    // Riwayat PO selesai milik supplier: komponen Livewire SupplierPoHistoryTable
    public function history()
    {
        abort_unless(Auth::user()->role->role === 'supplier', 403);

        return view('purchase-order.history');
    }
}
