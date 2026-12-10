<?php

namespace App\Http\Controllers;

use App\Exports\TicketInvoicesTemplateExport;
use App\Imports\TicketInvoicesImport;
use App\Models\Delivery;
use App\Models\Ticket;
use App\Models\Invoice;
use App\Models\PoWarehouse;
use App\Models\PurchaseOrder;
use App\Models\GuestRegistration;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class TicketController extends Controller
{
    public function index()
    {
        $tickets = Ticket::where('user_id', auth()->id())
            ->with(['invoices.purchaseOrders', 'company', 'user'])
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('tickets.index', compact('tickets'));
    }

    public function poRelease()
    {
        $purchaseOrders = PurchaseOrder::with('poWarehouse:id,purchase_order_id,file_signed')
            ->where('supplier_id', auth()->id())
            ->whereNotIn('status', [PurchaseOrder::STATUS_DRAFT, PurchaseOrder::STATUS_CANCELLED])
            ->orderBy('po_date', 'desc')
            ->paginate(20);

        $ticketCounts = Ticket::where('user_id', auth()->id())
            ->selectRaw("count(*) as total, sum(status = 'submitted') as submitted, sum(status = 'received') as received")
            ->first();

        return view('po-release.index', compact('purchaseOrders', 'ticketCounts'));
    }

    public function poReleaseShow(PurchaseOrder $purchaseOrder)
    {
        abort_unless((int) $purchaseOrder->supplier_id === (int) auth()->id(), 404);

        $purchaseOrder->load('invoices.ticket', 'poWarehouse.items.deliveryItems.delivery', 'poWarehouse.deliveries.items');

        return view('po-release.show', ['po' => $purchaseOrder, 'poWarehouse' => $purchaseOrder->poWarehouse]);
    }

    // Dokumen PO bertanda tangan (disk privat), hanya untuk supplier pemilik PO
    public function poReleaseSigned(PurchaseOrder $purchaseOrder)
    {
        $poWarehouse = $purchaseOrder->poWarehouse;
        abort_unless((int) $purchaseOrder->supplier_id === (int) auth()->id() && $poWarehouse?->file_signed, 404);
        abort_unless(Storage::disk('local')->exists($poWarehouse->file_signed), 404);

        return Storage::disk('local')->response($poWarehouse->file_signed);
    }

    public function create()
    {
        $purchaseOrders = PurchaseOrder::where('supplier_id', auth()->id())
            ->bisaDitagih()
            ->orderBy('po_date', 'desc')
            ->get(['id', 'po_number', 'po_date']);

        return view('tickets.create', array_merge(compact('purchaseOrders'), $this->dataSuratJalan()));
    }

    /**
     * Pilihan SJ di form tiket. Saat edit, SJ yang sudah dipakai invoice tiket ini ikut ditampilkan.
     */
    private function dataSuratJalan(?Ticket $ticket = null): array
    {
        $suratJalan = Delivery::with('po', 'items.poItem')
            ->where(function ($query) use ($ticket) {
                $query->siapDitagih(auth()->id());
                if ($ticket) {
                    $query->orWhereIn('invoice_id', $ticket->invoices->pluck('id'));
                }
            })
            ->orderBy('tanggal_terima')
            ->get();

        return [
            'suratJalanSiap' => $suratJalan->map(fn (Delivery $sj) => [
                'id' => $sj->id,
                'nomor_sj' => $sj->nomor_sj,
                'nomor_po' => $sj->po->nomor_po,
                'purchase_order_id' => $sj->po->purchase_order_id,
                'qty' => (int) $sj->items->sum('qty_terima'),
                'nilai' => $sj->nilaiDiterima(),
            ])->values(),
            'poWajibSj' => PoWarehouse::where('supplier_id', auth()->id())
                ->where('status', PoWarehouse::STATUS_SENT)
                ->whereNotNull('purchase_order_id')
                ->pluck('purchase_order_id')
                ->values(),
        ];
    }

    /**
     * Hubungkan invoice ke SJ yang ditagih. PO warehouse wajib punya minimal satu SJ yang sudah
     * diterima gudang; PO lama tanpa PO warehouse tetap diinvoice langsung.
     */
    private function hubungkanSuratJalan(Invoice $invoice, $pos, array $deliveryIds): void
    {
        $poWarehouse = $pos->pluck('poWarehouse')->filter(fn ($po) => $po?->status === PoWarehouse::STATUS_SENT)->keyBy('id');
        $suratJalan = Delivery::whereIn('id', array_unique(array_map('intval', $deliveryIds)))->lockForUpdate()->get();

        if ($suratJalan->count() !== count(array_unique($deliveryIds))) {
            throw new \Exception('Surat jalan tidak valid!');
        }

        foreach ($suratJalan as $sj) {
            if ((int) $sj->supplier_id !== (int) auth()->id() || !$poWarehouse->has($sj->po_warehouse_id)) {
                throw new \Exception("Surat jalan {$sj->nomor_sj} bukan milik PO yang dipilih.");
            }
            if (!$sj->sudahDiterima()) {
                throw new \Exception("Surat jalan {$sj->nomor_sj} belum diterima gudang.");
            }
            if ($sj->invoice_id) {
                throw new \Exception("Surat jalan {$sj->nomor_sj} sudah ditagih di invoice lain.");
            }
        }

        foreach ($poWarehouse as $po) {
            if (!$suratJalan->contains('po_warehouse_id', $po->id)) {
                throw new \Exception("PO {$po->nomor_po} wajib memilih surat jalan yang sudah diterima gudang.");
            }
        }

        Delivery::whereIn('id', $suratJalan->pluck('id'))->update(['invoice_id' => $invoice->id]);
    }

    /**
     * Download template Excel untuk import invoice di form Buat Tiket.
     */
    public function importTemplate()
    {
        return Excel::download(new TicketInvoicesTemplateExport(), 'template_import_invoice.xlsx');
    }

    /**
     * Baca file Excel dan kembalikan baris invoice untuk mengisi form (tidak menyimpan apa pun).
     */
    public function importExcel(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:5120',
        ]);

        try {
            $sheets = Excel::toArray(new TicketInvoicesImport(), $request->file('file'));
        } catch (\Throwable $e) {
            return response()->json(['message' => 'File Excel tidak dapat dibaca.'], 422);
        }

        // Termasuk PO closed supaya keterangannya jelas ("sudah closed" vs "belum ada di PO List").
        $purchaseOrders = PurchaseOrder::where('supplier_id', auth()->id())->get(['id', 'po_number', 'status']);

        $result = TicketInvoicesImport::parse($sheets[0] ?? [], $purchaseOrders);

        if (empty($result['rows']) && empty($result['errors'])) {
            return response()->json(['message' => 'Tidak ada data invoice di file tersebut.'], 422);
        }

        return response()->json($result);
    }

    /**
     * Store and submit ticket
     */
    public function store(Request $request)
    {
        $data = $request->validate($this->ticketRules());

        $storedFiles = [];

        try {
            DB::beginTransaction();

            $user = auth()->user();

            $ticket = Ticket::create([
                'user_id' => $user->id,
                'company_id' => $user->company_id ?? null,
                'planned_delivery_date' => $data['delivery_date'],
                'planned_arrival_time' => $data['delivery_time'] ?? null,
                'has_invoice' => $data['has_invoice'] ?? false,
                'has_faktur_pajak' => $data['has_faktur_pajak'] ?? false,
                'has_surat_jalan' => $data['has_surat_jalan'] ?? false,
                'has_po' => $data['has_po'] ?? false,
                'document_notes' => $data['document_notes'] ?? null,
                'status' => 'submitted',
            ]);

            $this->storeInvoicesForTicket($ticket, $data['po_invoices'], $request, $storedFiles);

            $this->createGuestRegistrationForTicket($ticket);

            DB::commit();

            return redirect()->route('tickets.index')
                ->with('swal_success', 'Tiket berhasil disubmit!');

        } catch (\Exception $e) {
            DB::rollBack();
            Storage::disk('public')->delete($storedFiles);
            \Log::error('Ticket store error: ' . $e->getMessage());
            return redirect()->route('tickets.create')
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    /**
     * Helper: create one Invoice per po_invoices row, storing uploaded files.
     *
     * On edit ($reusedFiles passed by reference) a row may omit the file inputs
     * and instead carry the previously stored path in existing_invoice_file /
     * existing_faktur_file, which is then kept as-is.
     */
    private function storeInvoicesForTicket(Ticket $ticket, array $poInvoices, Request $request, array &$storedFiles, ?array &$reusedFiles = null): void
    {
        $usedPoIds = [];

        foreach ($poInvoices as $i => $row) {
            $poIds = array_unique(array_map('intval', $row['purchase_order_ids']));

            // PO yang sama boleh dipakai di beberapa invoice dalam satu tiket.
            // $usedPoIds hanya dikumpulkan untuk sync status PO di akhir.
            $usedPoIds = array_values(array_unique(array_merge($usedPoIds, $poIds)));

            $pos = PurchaseOrder::with('poWarehouse')->whereIn('id', $poIds)->get();
            if ($pos->count() !== count($poIds) || $pos->contains(fn ($po) => $po->supplier_id != auth()->id())) {
                throw new \Exception('PO tidak valid!');
            }
            if ($pos->contains(fn ($po) => $po->isClosed())) {
                throw new \Exception('PO sudah closed dan tidak bisa diinvoice lagi!');
            }
            if ($pos->contains(fn ($po) => ! $po->bisaDitagih())) {
                throw new \Exception('PO belum dirilis atau sudah dibatalkan, tidak bisa diinvoice!');
            }

            $newInvoiceFile = $request->file("po_invoices.$i.invoice_file");
            if ($newInvoiceFile) {
                $invoicePath = $newInvoiceFile->store("invoices/{$ticket->ticket_number}", 'public');
                $storedFiles[] = $invoicePath;
            } else {
                $invoicePath = $row['existing_invoice_file'] ?? null;
                if (!$invoicePath) {
                    throw new \Exception('File invoice wajib diupload!');
                }
                if ($reusedFiles !== null) {
                    $reusedFiles[] = $invoicePath;
                }
            }

            $newFakturFile = $request->file("po_invoices.$i.faktur_pajak_file");
            if ($newFakturFile) {
                $fakturPath = $newFakturFile->store("faktur-pajak/{$ticket->ticket_number}", 'public');
                $storedFiles[] = $fakturPath;
            } else {
                $fakturPath = $row['existing_faktur_file'] ?? null;
                if (!$fakturPath) {
                    throw new \Exception('File faktur pajak wajib diupload!');
                }
                if ($reusedFiles !== null) {
                    $reusedFiles[] = $fakturPath;
                }
            }

            $invoice = Invoice::create([
                'ticket_id' => $ticket->id,
                'invoice_number' => $row['invoice_number'],
                'invoice_date' => $row['invoice_date'],
                'currency' => 'IDR',
                'tax_invoice_number' => $row['tax_invoice_number'],
                'faktur_pajak_date' => $row['faktur_pajak_date'],
                'dpp' => $row['dpp'],
                'pph' => $row['pph'],
                'grand_total' => $row['amount'] + $row['dpp'] - $row['pph'],
                'invoice_file_path' => $invoicePath,
                'faktur_pajak_file_path' => $fakturPath,
            ]);

            $invoice->purchaseOrders()->attach($poIds);
            $this->hubungkanSuratJalan($invoice, $pos, $row['delivery_ids'] ?? []);
        }

        PurchaseOrder::whereIn('id', $usedPoIds)->get()->each->syncStatus();
    }

    /**
     * Auto-create guest registration for invoice type when ticket is created
     */
    private function createGuestRegistrationForTicket(Ticket $ticket)
    {
        try {
            $user = $ticket->user;
            $company = $ticket->company;

            GuestRegistration::create([
                'type' => 'invoice',
                'ticket_id' => $ticket->id,
                'register' => null, // No karyawan for invoice type
                'date' => $ticket->planned_delivery_date,
                'time' => $ticket->planned_arrival_time,
                'check_in' => null,
                'check_out' => null,
                'company' => $company ? $company->name : ($user->name ?? 'Unknown'),
                'total_person' => 1,
                'purpose' => 'Invoice Delivery - Ticket #' . $ticket->id,
                'genba' => 'no',
            ]);
        } catch (\Exception $e) {
            \Log::error('Failed to create guest registration for ticket: ' . $e->getMessage());
            // Don't throw exception, just log it
        }
    }

    private function ticketRules(bool $isUpdate = false): array
    {
        // On edit an unchanged row may keep its previously uploaded file, so the
        // file inputs become optional and a hidden existing_* path stands in.
        $fileRule = ($isUpdate ? 'nullable' : 'required') . '|file|mimes:pdf,jpg,jpeg,png|max:5120';

        return [
            'delivery_date' => $this->deliveryDateRules(),
            'delivery_time' => 'required|date_format:H:i|after_or_equal:08:00|before_or_equal:15:00',
            'has_po' => 'boolean',
            'has_invoice' => 'boolean',
            'has_faktur_pajak' => 'boolean',
            'has_surat_jalan' => 'boolean',
            'document_notes' => 'nullable|string',
            'po_invoices' => 'required|array|min:1',
            'po_invoices.*.purchase_order_ids' => 'required|array|min:1',
            'po_invoices.*.purchase_order_ids.*' => 'integer|exists:purchase_orders,id',
            'po_invoices.*.delivery_ids' => 'nullable|array',
            'po_invoices.*.delivery_ids.*' => 'integer',
            'po_invoices.*.invoice_number' => 'required|string|max:255',
            'po_invoices.*.invoice_date' => 'required|date',
            'po_invoices.*.invoice_file' => $fileRule,
            'po_invoices.*.existing_invoice_file' => 'nullable|string',
            'po_invoices.*.tax_invoice_number' => 'required|string|max:255',
            'po_invoices.*.faktur_pajak_date' => 'required|date',
            'po_invoices.*.faktur_pajak_file' => $fileRule,
            'po_invoices.*.existing_faktur_file' => 'nullable|string',
            'po_invoices.*.amount' => 'required|numeric|min:0',
            'po_invoices.*.dpp' => 'required|numeric|min:0',
            'po_invoices.*.pph' => 'required|numeric|min:0',
        ];
    }

    /**
     * Only allow Tuesday and Thursday for delivery date.
     */
    private function deliveryDateRules(): array
    {
        return [
            'required',
            'date',
            function ($attribute, $value, $fail) {
                try {
                    $dayOfWeek = \Carbon\Carbon::parse($value)->dayOfWeekIso;
                } catch (\Exception $e) {
                    $fail('Tanggal kirim tidak valid.');
                    return;
                }

                if (!in_array($dayOfWeek, [2, 4], true)) {
                    $fail('Tanggal kirim hanya boleh hari Selasa dan Kamis.');
                }
            },
        ];
    }

    public function show(Ticket $ticket)
    {
        if ($ticket->user_id != auth()->id()) {
            abort(403);
        }

        $ticket->load(['invoices', 'company', 'user']);
        return view('tickets.show', compact('ticket'));
    }

    public function print(Ticket $ticket)
    {
        if ($ticket->user_id != auth()->id()) {
            abort(403);
        }

        $ticket->load(['invoices', 'company', 'user']);
        return view('tickets.print', ['ticket' => $ticket, 'forPdf' => false]);
    }

    public function download(Ticket $ticket)
    {
        if ($ticket->user_id != auth()->id()) {
            abort(403);
        }

        $ticket->load(['invoices', 'company', 'user']);
        $pdf = Pdf::loadView('tickets.print', ['ticket' => $ticket, 'forPdf' => true]);

        return $pdf->download("Tiket-{$ticket->ticket_number}.pdf");
    }

    public function edit(Ticket $ticket)
    {
        if ($ticket->user_id != auth()->id()) {
            abort(403);
        }

        if ($ticket->status === 'received') {
            return redirect()->route('tickets.index')
                ->with('error', 'Tiket yang sudah received tidak bisa diedit.');
        }

        $ticket->load('invoices.purchaseOrders', 'invoices.deliveries');

        // Include POs already attached to this ticket even if they are no longer
        // "open", so the current selection can be preserved on save.
        $lockedPoIds = $ticket->invoices
            ->flatMap(fn ($invoice) => $invoice->purchaseOrders->pluck('id'))
            ->unique()
            ->all();

        $purchaseOrders = PurchaseOrder::where('supplier_id', auth()->id())
            ->where(function ($query) use ($lockedPoIds) {
                $query->whereIn('status', PurchaseOrder::STATUS_BISA_DITAGIH)
                    ->orWhereIn('id', $lockedPoIds);
            })
            ->orderBy('po_date', 'desc')
            ->get(['id', 'po_number', 'po_date']);

        return view('tickets.edit', array_merge(compact('ticket', 'purchaseOrders'), $this->dataSuratJalan($ticket)));
    }

    public function update(Request $request, Ticket $ticket)
    {
        if ($ticket->user_id != auth()->id()) {
            abort(403);
        }

        if ($ticket->status === 'received') {
            return redirect()->route('tickets.index')
                ->with('error', 'Tiket yang sudah received tidak bisa diedit.');
        }

        $data = $request->validate($this->ticketRules(true));

        $storedFiles = [];

        $oldFiles = $ticket->invoices
            ->flatMap(fn ($invoice) => [$invoice->invoice_file_path, $invoice->faktur_pajak_file_path])
            ->filter()
            ->values()
            ->all();

        // Guard against a tampered hidden field pointing at someone else's file.
        foreach ($data['po_invoices'] as $row) {
            foreach (['existing_invoice_file', 'existing_faktur_file'] as $key) {
                if (!empty($row[$key]) && !in_array($row[$key], $oldFiles, true)) {
                    return back()->withInput()->with('error', 'Referensi file dokumen tidak valid.');
                }
            }
        }

        try {
            DB::beginTransaction();

            $oldPoIds = $ticket->invoices()->with('purchaseOrders')->get()
                ->flatMap(fn ($invoice) => $invoice->purchaseOrders->pluck('id'))
                ->unique()
                ->all();

            foreach ($ticket->invoices as $invoice) {
                $invoice->purchaseOrders()->detach();
                $invoice->delete();
            }

            $ticket->update([
                'planned_delivery_date' => $data['delivery_date'],
                'planned_arrival_time' => $data['delivery_time'] ?? null,
                'has_invoice' => $data['has_invoice'] ?? false,
                'has_faktur_pajak' => $data['has_faktur_pajak'] ?? false,
                'has_surat_jalan' => $data['has_surat_jalan'] ?? false,
                'has_po' => $data['has_po'] ?? false,
                'document_notes' => $data['document_notes'] ?? null,
            ]);

            $reusedFiles = [];
            $this->storeInvoicesForTicket($ticket, $data['po_invoices'], $request, $storedFiles, $reusedFiles);

            PurchaseOrder::whereIn('id', $oldPoIds)->get()->each->syncStatus();

            DB::commit();

            // Drop only the old files that are no longer referenced.
            Storage::disk('public')->delete(array_values(array_diff($oldFiles, $reusedFiles)));

            return redirect()->route('tickets.index')
                ->with('swal_success', 'Tiket berhasil diperbarui!');

        } catch (\Exception $e) {
            DB::rollBack();
            Storage::disk('public')->delete($storedFiles);
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function destroy(Ticket $ticket)
    {
        if ($ticket->user_id != auth()->id()) {
            abort(403);
        }

        if ($ticket->status !== 'submitted') {
            return redirect()->route('tickets.index')
                ->with('error', 'Hanya tiket dengan status submitted yang bisa dihapus.');
        }

        try {
            DB::beginTransaction();

            $invoices = $ticket->invoices()->with('purchaseOrders')->get();

            $poIds = $invoices
                ->flatMap(fn ($invoice) => $invoice->purchaseOrders->pluck('id'))
                ->unique()
                ->all();

            $files = $invoices
                ->flatMap(fn ($invoice) => [$invoice->invoice_file_path, $invoice->faktur_pajak_file_path])
                ->filter()
                ->values()
                ->all();

            foreach ($invoices as $invoice) {
                $invoice->purchaseOrders()->detach();
                $invoice->delete();
            }

            $ticket->delete();

            PurchaseOrder::whereIn('id', $poIds)->get()->each->syncStatus();

            DB::commit();

            Storage::disk('public')->delete($files);

            return redirect()->route('tickets.index')
                ->with('swal_success', 'Tiket berhasil dihapus!');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', $e->getMessage());
        }
    }
}
