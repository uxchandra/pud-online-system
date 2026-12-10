<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Services\ImportPembayaran;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Menu Invoice untuk finance. Daftar, pembayaran & import ditangani komponen Livewire Admin\InvoiceList.
 */
class InvoiceController extends Controller
{
    public function index()
    {
        abort_unless(Invoice::bolehDikelolaOleh(auth()->user()), 403);

        return view('admin.invoices.index');
    }

    // Template import pembayaran, berisi invoice yang belum dibayar
    public function paymentTemplate()
    {
        abort_unless(Invoice::bolehDikelolaOleh(auth()->user()), 403);

        $writer = new Xlsx(app(ImportPembayaran::class)->template());

        return response()->streamDownload(fn () => $writer->save('php://output'),
            'template-import-pembayaran-' . now()->format('Ymd') . '.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    // Bukti bayar (disk privat)
    public function paymentProof(Invoice $invoice)
    {
        abort_unless(Invoice::bolehDikelolaOleh(auth()->user()), 403);
        abort_unless($invoice->payment_proof_path && Storage::disk('local')->exists($invoice->payment_proof_path), 404);

        return Storage::disk('local')->response($invoice->payment_proof_path);
    }
}
