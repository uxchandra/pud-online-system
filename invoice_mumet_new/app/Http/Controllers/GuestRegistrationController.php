<?php

namespace App\Http\Controllers;

use App\Models\GuestRegistration;
use Illuminate\Http\Request;

class GuestRegistrationController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'register' => 'required|exists:karyawans,id',
            'date' => 'required|date',
            'time' => 'required',
            'company' => 'required|string|max:255',
            'total_person' => 'required|integer|min:1',
            'purpose' => 'required|string',
            'genba' => 'required|in:yes,no',
        ]);

        // Set type to 'general' for manually created registrations
        $validated['type'] = 'general';

        GuestRegistration::create($validated);

        return redirect()->route('home')
            ->with('success', 'Guest registration completed successfully!');
    }
}
