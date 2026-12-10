<?php

namespace App\Http\Controllers\Admin;

use App\Exports\LaporanExport;
use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class LaporanController extends Controller
{
    public function index()
    {
        // Tabel, filter, pagination & ringkasan total ditangani komponen Livewire App\Livewire\Admin\LaporanList.
        return view('admin.laporan.index');
    }

    /**
     * Export Excel semua data laporan sesuai filter yang sedang aktif (bukan hanya halaman yang tampil).
     */
    public function export(Request $request)
    {
        return Excel::download(
            new LaporanExport(self::filteredQuery($request->only(['search', 'date_from', 'date_to', 'company_id']))->get()),
            'laporan-' . now()->format('Y-m-d_H-i') . '.xlsx'
        );
    }

    /**
     * Serve file invoice / faktur pajak lewat route (bukan symlink /storage).
     * Aman di shared hosting (Rumahweb) & wajib login admin.
     */
    public function file(Invoice $invoice, string $type)
    {
        $path = $type === 'faktur'
            ? $invoice->faktur_pajak_file_path
            : $invoice->invoice_file_path;

        abort_if(! $path || ! Storage::disk('public')->exists($path), 404);

        // Tampilkan inline di browser (PDF/gambar); download kalau tak didukung.
        return Storage::disk('public')->response($path);
    }

    /**
     * Query laporan + filter (dipakai tabel Livewire & export supaya hasilnya selalu sama).
     *
     * @param  array{search?: ?string, date_from?: ?string, date_to?: ?string, company_id?: mixed}  $filters
     */
    public static function filteredQuery(array $filters): Builder
    {
        $query = Invoice::with('ticket.company', 'purchaseOrders');

        if (filled($filters['company_id'] ?? null)) {
            $query->whereHas('ticket', fn ($q) => $q->where('company_id', $filters['company_id']));
        }

        // Filter tanggal memakai tanggal terima aktual barang (tickets.received_at), bukan tanggal invoice.
        if (filled($filters['date_from'] ?? null)) {
            $query->whereHas('ticket', fn ($q) => $q->whereDate('received_at', '>=', $filters['date_from']));
        }

        if (filled($filters['date_to'] ?? null)) {
            $query->whereHas('ticket', fn ($q) => $q->whereDate('received_at', '<=', $filters['date_to']));
        }

        if (filled($search = trim((string) ($filters['search'] ?? '')))) {
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                    ->orWhere('tax_invoice_number', 'like', "%{$search}%")
                    ->orWhereHas('purchaseOrders', fn ($q) => $q->where('po_number', 'like', "%{$search}%"))
                    ->orWhereHas('ticket.company', fn ($q) => $q->where('name', 'like', "%{$search}%"));
            });
        }

        // Urut tanggal terima; tiket yang belum di-scan (received_at NULL) memakai planned_delivery_date
        // supaya tidak menumpuk di halaman terakhir.
        return $query->orderByDesc(
            Ticket::selectRaw('COALESCE(received_at, planned_delivery_date)')->whereColumn('tickets.id', 'invoices.ticket_id')
        )->latest('id');
    }
}
