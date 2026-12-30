<?php

namespace App\Http\Controllers;
use App\Exports\TicketsExport;
use App\Models\Ticket;
use App\Models\Company;
use App\Models\Invoice;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
class AdminDashboardController extends Controller
{
    public function index(Request $request)
    {
        // Summary statistics
        $stats = [
            'total_suppliers' => Company::where('is_active', true)->count(),
            'total_tickets' => Ticket::whereIn('status', ['submitted', 'received'])->count(),
            'submitted_tickets' => Ticket::where('status', 'submitted')->count(),
            'received_tickets' => Ticket::where('status', 'received')->count(),
            'total_invoices' => Invoice::count(),
            'total_amount' => Invoice::sum('grand_total'),
        ];

        $stats['received_rate'] = $stats['total_tickets'] > 0
            ? round(($stats['received_tickets'] / $stats['total_tickets']) * 100)
            : 0;

        // Month-over-month ticket trend
        $now = now();
        $lastMonth = $now->copy()->subMonthNoOverflow();

        $monthTickets = Ticket::whereIn('status', ['submitted', 'received'])
            ->whereMonth('created_at', $now->month)
            ->whereYear('created_at', $now->year)
            ->count();

        $lastMonthTickets = Ticket::whereIn('status', ['submitted', 'received'])
            ->whereMonth('created_at', $lastMonth->month)
            ->whereYear('created_at', $lastMonth->year)
            ->count();

        $ticketTrend = $lastMonthTickets > 0
            ? round((($monthTickets - $lastMonthTickets) / $lastMonthTickets) * 100, 1)
            : ($monthTickets > 0 ? 100 : 0);

        // Today's tickets
        $todayTickets = Ticket::with(['company', 'user'])
            ->whereDate('created_at', today())
            ->whereIn('status', ['submitted', 'received'])
            ->latest()
            ->get();

        // Delivery slot statistics — grouped by planned_delivery_date (operational
        // deliveries only land on certain weekdays), showing planned vs received
        // for the 6 most recent slots within a rolling window.
        $deliverySlots = Ticket::select(
            DB::raw('planned_delivery_date as slot'),
            DB::raw('COUNT(*) as planned'),
            DB::raw('SUM(CASE WHEN status = "received" THEN 1 ELSE 0 END) as received')
        )
            ->whereNotNull('planned_delivery_date')
            ->whereBetween('planned_delivery_date', [
                now()->subDays(28)->toDateString(),
                now()->addDays(7)->toDateString(),
            ])
            ->whereIn('status', ['submitted', 'received'])
            ->groupBy('planned_delivery_date')
            ->orderBy('planned_delivery_date', 'asc')
            ->get()
            ->take(-6)
            ->map(function ($row) {
                $date = \Carbon\Carbon::parse($row->slot);

                return (object) [
                    'date' => $date->toDateString(),
                    'planned' => (int) $row->planned,
                    'received' => (int) $row->received,
                    'is_upcoming' => $date->isFuture(),
                ];
            })
            ->values();

        // Top 5 suppliers this month
        $topSuppliers = Ticket::select('company_id', DB::raw('COUNT(*) as ticket_count'), DB::raw('COUNT(DISTINCT id) as invoice_count'))
            ->with('company')
            ->sudahDisubmit()
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->groupBy('company_id')
            ->orderByDesc('ticket_count')
            ->limit(5)
            ->get();

        return view('admin.dashboard', compact(
            'stats',
            'deliverySlots',
            'topSuppliers',
            'todayTickets',
            'monthTickets',
            'lastMonthTickets',
            'ticketTrend'
        ));
    }

    public function tickets(Request $request)
    {
        // Recent tickets with filters
        $query = Ticket::with(['company', 'user', 'invoices'])->sudahDisubmit();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('company_id')) {
            $query->where('company_id', $request->company_id);
        }

        if ($request->filled('delivery_date')) {
            $query->whereDate('planned_delivery_date', $request->delivery_date);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('ticket_number', 'like', "%{$search}%")
                    ->orWhereHas('company', function ($q) use ($search) {
                        $q->where('name', 'like', "%{$search}%");
                    });
            });
        }

        $tickets = $query->latest()->paginate($this->perPage($request));

        if ($request->ajax()) {
            return view('admin.tickets.table', compact('tickets'));
        }

        return view('admin.tickets.index', compact('tickets'));
    }

    public function show(Request $request, Ticket $ticket)
    {
        // Draft belum dikirim supplier
        abort_if($ticket->isDraft(), 404);

        $ticket->load(['company', 'user', 'invoices.purchaseOrders']);

        if ($request->has('modal')) {
            return view('admin.tickets._detail', compact('ticket'));
        }

        return view('admin.tickets.show', compact('ticket'));
    }

    /**
     * Set tanggal terima tiket secara manual, untuk tiket yang dulu diterima dengan
     * catatan tulis tangan karena scan di reception sempat bermasalah.
     */
    public function updateReceived(Request $request, Ticket $ticket)
    {
        if (! in_array($ticket->status, ['submitted', 'received'], true)) {
            return back()->with('error', 'Hanya tiket submitted / received yang bisa di-set tanggal terimanya.');
        }

        // Error dikirim ke bag "receive" supaya modal di halaman daftar tiket terbuka lagi
        $data = $request->validateWithBag('receive', [
            'received_at' => 'required|date_format:d/m/Y H:i|before_or_equal:now',
            'received_by' => 'required|string|max:255',
        ], [
            'received_at.date_format' => 'Format tanggal terima harus dd/mm/yyyy hh:mm, mis. 25/10/2026 09:30.',
            'received_at.before_or_equal' => 'Tanggal terima tidak boleh melebihi waktu sekarang.',
        ], [
            'received_at' => 'tanggal terima',
            'received_by' => 'diterima oleh',
        ]);

        $ticket->update([
            'status' => 'received',
            'received_at' => Carbon::createFromFormat('d/m/Y H:i', $data['received_at']),
            'received_by' => trim($data['received_by']),
        ]);

        return back()->with('success', "Tanggal terima tiket {$ticket->ticket_number} berhasil disimpan.");
    }

    public function export(Request $request)
    {
        return Excel::download(
            new TicketsExport($request->only([
            'status',
            'company_id',
            'date_from',
            'date_to'
        ])),
            'tickets-' . now()->format('Y-m-d_H-i') . '.xlsx'
        );
    }
}
