<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Models\Karyawan;
use App\Models\GuestRegistration;
use Illuminate\Http\Request;
use Carbon\Carbon;

class SecurityController extends Controller
{
    public function index(Request $request)
    {
        $date = $request->input('date', Carbon::today()->format('Y-m-d'));
        $today = Carbon::parse($date);
        
        // Get invoice visitors for selected date (from guest_registrations with type='invoice')
        $invoiceVisitors = GuestRegistration::where('type', 'invoice')
            ->with(['ticket.company', 'ticket.user'])
            ->whereDate('date', $today)
            ->orderBy('date', 'asc')
            ->get();

        // Get general guests for selected date (type='general')
        $otherVisitors = GuestRegistration::where('type', 'general')
            ->with('karyawan.department')
            ->whereDate('date', $today)
            ->orderBy('time', 'asc')
            ->get();
        
        // Calculate stats
        $totalGuestsAll = $invoiceVisitors->count() + $otherVisitors->count();
        $totalPersonAll = $invoiceVisitors->count() + $otherVisitors->sum('total_person');
        
        // Currently inside: invoice visitors with check_in but no check_out + general guests with check_in but no check_out
        $currentlyInside = $invoiceVisitors->whereNotNull('check_in')->whereNull('check_out')->count() 
                         + $otherVisitors->whereNotNull('check_in')->whereNull('check_out')->count();
        
        // Completed: both invoice and general guests with check_out
        $completedToday = $invoiceVisitors->whereNotNull('check_out')->count() 
                        + $otherVisitors->whereNotNull('check_out')->count();
        
        // Get all karyawan for select dropdown
        $karyawans = Karyawan::orderBy('nama', 'asc')->get();

        return view('security.dashboard', compact('invoiceVisitors', 'otherVisitors', 'today', 'karyawans', 'totalGuestsAll', 'totalPersonAll', 'currentlyInside', 'completedToday'));
    }

    public function tapIn($id)
    {
        $guest = GuestRegistration::findOrFail($id);
        
        if ($guest->check_in) {
            return redirect()->back()->with('error', 'Guest already tapped in at ' . Carbon::parse($guest->check_in)->format('H:i'));
        }
        
        $guest->check_in = Carbon::now();
        $guest->save();
        
        return redirect()->back()->with('success', 'Guest ' . $guest->company . ' tapped in successfully at ' . Carbon::now()->format('H:i'));
    }

    public function tapOut($id)
    {
        $guest = GuestRegistration::findOrFail($id);
        
        if (!$guest->check_in) {
            return redirect()->back()->with('error', 'Guest must tap in first before tapping out');
        }
        
        if ($guest->check_out) {
            return redirect()->back()->with('error', 'Guest already tapped out at ' . Carbon::parse($guest->check_out)->format('H:i'));
        }
        
        $guest->check_out = Carbon::now();
        $guest->save();
        
        return redirect()->back()->with('success', 'Guest ' . $guest->company . ' tapped out successfully at ' . Carbon::now()->format('H:i'));
    }

    public function tapInInvoice($id)
    {
        $guest = GuestRegistration::findOrFail($id);
        
        if ($guest->check_in) {
            return redirect()->back()->with('error', 'Invoice delivery already tapped in at ' . Carbon::parse($guest->check_in)->format('H:i'));
        }
        
        $guest->check_in = Carbon::now();
        $guest->save();
        
        // Also update the related ticket if exists
        if ($guest->ticket) {
            $guest->ticket->received_at = Carbon::now();
            $guest->ticket->status = 'received';
            $guest->ticket->save();
        }
        
        return redirect()->back()->with('success', 'Invoice delivery tapped in successfully at ' . Carbon::now()->format('H:i'));
    }

    public function tapOutInvoice($id)
    {
        $guest = GuestRegistration::findOrFail($id);
        
        if (!$guest->check_in) {
            return redirect()->back()->with('error', 'Invoice delivery must tap in first before tapping out');
        }
        
        if ($guest->check_out) {
            return redirect()->back()->with('error', 'Invoice delivery already tapped out at ' . Carbon::parse($guest->check_out)->format('H:i'));
        }
        
        $guest->check_out = Carbon::now();
        $guest->save();
        
        return redirect()->back()->with('success', 'Invoice delivery tapped out successfully at ' . Carbon::now()->format('H:i'));
    }

    public function getData(Request $request)
    {
        $date = $request->input('date', Carbon::today()->format('Y-m-d'));
        $today = Carbon::parse($date);
        
        // Get invoice visitors for selected date (from guest_registrations with type='invoice')
        $invoiceVisitorsRaw = GuestRegistration::where('type', 'invoice')
            ->with(['ticket.company', 'ticket.user'])
            ->whereDate('date', $today)
            ->orderBy('date', 'asc')
            ->get();
            
        $invoiceVisitors = $invoiceVisitorsRaw->map(function($visitor) {
                return [
                    'id' => $visitor->id,
                    'company' => $visitor->ticket && $visitor->ticket->company ? $visitor->ticket->company->name : ($visitor->company ?? '-'),
                    'planned_arrival_time' => $visitor->time ? \Carbon\Carbon::parse($visitor->time)->format('H:i') : '--:--',
                    'check_in' => $visitor->check_in ? Carbon::parse($visitor->check_in)->format('H:i') : null,
                    'check_out' => $visitor->check_out ? Carbon::parse($visitor->check_out)->format('H:i') : null,
                ];
            });

        // Get general guests for selected date (type='general')
        $otherVisitorsRaw = GuestRegistration::where('type', 'general')
            ->with('karyawan.department')
            ->whereDate('date', $today)
            ->orderBy('time', 'asc')
            ->get();
            
        $otherVisitors = $otherVisitorsRaw->map(function($visitor) {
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
        
        // Calculate stats from raw collections before mapping
        $totalGuestsAll = $invoiceVisitorsRaw->count() + $otherVisitorsRaw->count();
        $totalPersonAll = $invoiceVisitorsRaw->count() + $otherVisitorsRaw->sum('total_person');
        
        // Currently inside: both invoice and general with check_in but no check_out
        $currentlyInside = $invoiceVisitorsRaw->whereNotNull('check_in')->whereNull('check_out')->count()
                         + $otherVisitorsRaw->whereNotNull('check_in')->whereNull('check_out')->count();
        
        // Completed: both invoice and general with check_out
        $completedToday = $invoiceVisitorsRaw->whereNotNull('check_out')->count()
                        + $otherVisitorsRaw->whereNotNull('check_out')->count();
        
        return response()->json([
            'invoiceVisitors' => $invoiceVisitors,
            'otherVisitors' => $otherVisitors,
            'invoiceCount' => $invoiceVisitors->count(),
            'guestCount' => $otherVisitors->count(),
            'totalGuestsAll' => $totalGuestsAll,
            'totalPersonAll' => $totalPersonAll,
            'currentlyInside' => $currentlyInside,
            'completedToday' => $completedToday,
        ]);
    }
}
