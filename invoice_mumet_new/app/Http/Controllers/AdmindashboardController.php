<?php

namespace App\Http\Controllers;
use App\Exports\TicketsExport;
use App\Models\Ticket;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
class AdminDashboardController extends Controller
{
    public function index()
    {
        // Statistik dihitung komponen Livewire App\Livewire\Admin\AdminDashboard (auto-refresh via wire:poll).
        return view('admin.dashboard');
    }

    public function tickets()
    {
        // Daftar, filter, pagination & modal detail ditangani komponen Livewire App\Livewire\Admin\TicketList.
        return view('admin.tickets.index');
    }

    public function show(Ticket $ticket)
    {
        // Draft belum dikirim supplier
        abort_if($ticket->isDraft(), 404);

        $ticket->load(['company', 'user', 'invoices.purchaseOrders']);

        return view('admin.tickets.show', compact('ticket'));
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