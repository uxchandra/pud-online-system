<?php

namespace App\Http\Controllers;

use App\Models\Delivery;
use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Halaman Invoice supplier: SJ yang siap ditagih, status invoice & perbaikan invoice yang ditolak finance.
 * Invoice dibuat lewat form tiket (lihat TicketController).
 */
class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $suratJalan = Delivery::siapDitagih(auth()->id())
            ->with('po', 'items.poItem')
            ->orderBy('tanggal_terima')
            ->get();

        $invoices = Invoice::with('ticket', 'purchaseOrders:id,po_number', 'deliveries:id,invoice_id,nomor_sj')
            ->whereHas('ticket', fn ($query) => $query->where('user_id', auth()->id()))
            ->orderByDesc('id')
            ->paginate($this->perPage($request));

        return view('invoices.index', compact('suratJalan', 'invoices'));
    }

    public function edit(Invoice $invoice)
    {
        $this->pastikanBisaDiperbaiki($invoice);

        return view('invoices.edit', compact('invoice'));
    }

    public function update(Request $request, Invoice $invoice)
    {
        $this->pastikanBisaDiperbaiki($invoice);

        $data = $request->validate([
            'invoice_number'     => 'required|string|max:255',
            'invoice_date'       => 'required|date_format:Y-m-d',
            'tax_invoice_number' => 'required|string|max:255',
            'faktur_pajak_date'  => 'required|date_format:Y-m-d',
            'amount'             => 'required|numeric|min:0',
            'dpp'                => 'required|numeric|min:0',
            'pph'                => 'required|numeric|min:0',
            'invoice_file'       => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'faktur_pajak_file'  => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        $nomorTiket = $invoice->ticket->ticket_number;
        $fileLama = [];
        $perubahan = [];
        if ($request->hasFile('invoice_file')) {
            $fileLama[] = $invoice->invoice_file_path;
            $perubahan['invoice_file_path'] = $request->file('invoice_file')->store("invoices/{$nomorTiket}", 'public');
        }
        if ($request->hasFile('faktur_pajak_file')) {
            $fileLama[] = $invoice->faktur_pajak_file_path;
            $perubahan['faktur_pajak_file_path'] = $request->file('faktur_pajak_file')->store("faktur-pajak/{$nomorTiket}", 'public');
        }

        // Kembali ke antrean verifikasi finance
        $invoice->update($perubahan + [
            'invoice_number'     => $data['invoice_number'],
            'invoice_date'       => $data['invoice_date'],
            'tax_invoice_number' => $data['tax_invoice_number'],
            'faktur_pajak_date'  => $data['faktur_pajak_date'],
            'dpp'                => $data['dpp'],
            'pph'                => $data['pph'],
            'grand_total'        => $data['amount'] + $data['dpp'] - $data['pph'],
            'status'             => null,
            'verified_by'        => null,
            'verified_at'        => null,
            'rejection_reason'   => null,
        ]);

        Storage::disk('public')->delete(array_filter($fileLama));

        return redirect()->route('invoices.index')
            ->with('swal_success', 'Invoice diperbaiki dan dikirim ulang ke finance.');
    }

    // Bukti bayar (disk privat), hanya untuk supplier pemilik invoice
    public function paymentProof(Invoice $invoice)
    {
        abort_unless((int) $invoice->ticket->user_id === (int) auth()->id() && $invoice->payment_proof_path, 404);
        abort_unless(Storage::disk('local')->exists($invoice->payment_proof_path), 404);

        return Storage::disk('local')->response($invoice->payment_proof_path);
    }

    private function pastikanBisaDiperbaiki(Invoice $invoice): void
    {
        abort_unless((int) $invoice->ticket->user_id === (int) auth()->id() && $invoice->status === Invoice::STATUS_REJECTED, 404);
    }
}
