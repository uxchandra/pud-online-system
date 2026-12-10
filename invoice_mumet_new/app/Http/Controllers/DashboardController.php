<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Models\Karyawan;
use App\Models\GuestRegistration;
use Illuminate\Http\Request;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $date = $request->input('date', Carbon::today()->format('Y-m-d'));
        $today = Carbon::parse($date);
        
        // Get invoice visitors for selected date (from guest_registrations with type='invoice')
        $invoiceVisitors = GuestRegistration::with(['ticket.company', 'ticket.user'])
            ->where('type', 'invoice')
            ->whereDate('date', $today)
            ->orderBy('time', 'asc')
            ->get();

        // Get general guests for selected date (type='general')
        $otherVisitors = GuestRegistration::with('karyawan.department')
            ->where('type', 'general')
            ->whereDate('date', $today)
            ->orderBy('time', 'asc')
            ->get();
        
        // Get all karyawan for select dropdown
        $karyawans = Karyawan::orderBy('nama', 'asc')->get();

        return view('public.dashboard', compact('invoiceVisitors', 'otherVisitors', 'today', 'karyawans'));
    }

    public function getData(Request $request)
    {
        $date = $request->input('date', Carbon::today()->format('Y-m-d'));
        $today = Carbon::parse($date);
        
        // Get invoice visitors for selected date (from guest_registrations with type='invoice')
        $invoiceVisitors = GuestRegistration::with(['ticket.company', 'ticket.user'])
            ->where('type', 'invoice')
            ->whereDate('date', $today)
            ->orderBy('time', 'asc')
            ->get()
            ->map(function($visitor) {
                $ticket = $visitor->ticket;
                return [
                    'id' => $visitor->id,
                    'ticket_id' => $ticket ? $ticket->id : null,
                    'name' => $ticket && $ticket->user ? $ticket->user->name : '-',
                    'company' => $ticket && $ticket->company ? $ticket->company->name : ($visitor->company ?? '-'),
                    'planned_arrival_time' => $visitor->time ? \Carbon\Carbon::parse($visitor->time)->format('H:i') : '--:--',
                    'check_in' => $visitor->check_in ? Carbon::parse($visitor->check_in)->format('H:i') : null,
                    'check_out' => $visitor->check_out ? Carbon::parse($visitor->check_out)->format('H:i') : null,
                    'initials' => substr($visitor->company ?? 'N/A', 0, 2),
                ];
            });

        // Get general guests for selected date (type='general')
        $otherVisitors = GuestRegistration::with('karyawan.department')
            ->where('type', 'general')
            ->whereDate('date', $today)
            ->orderBy('time', 'asc')
            ->get()
            ->map(function($visitor) {
                return [
                    'id' => $visitor->id,
                    'time' => Carbon::parse($visitor->time)->format('H:i'),
                    'karyawan_name' => $visitor->karyawan->nama ?? 'N/A',
                    'karyawan_department' => $visitor->karyawan->department->name ?? '-',
                    'company' => $visitor->company,
                    'total_person' => $visitor->total_person,
                    'purpose' => $visitor->purpose,
                    'check_in' => $visitor->check_in ? Carbon::parse($visitor->check_in)->format('H:i') : null,
                    'check_out' => $visitor->check_out ? Carbon::parse($visitor->check_out)->format('H:i') : null,
                ];
            });
        
        return response()->json([
            'invoiceVisitors' => $invoiceVisitors,
            'otherVisitors' => $otherVisitors,
            'invoiceCount' => $invoiceVisitors->count(),
            'guestCount' => $otherVisitors->count(),
        ]);
    }
}
