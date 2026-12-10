<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\StoEvent;
use App\Models\Token;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login', [
            'expiryDate' => Token::expiryLabel(),
        ]);
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        // Cek expiry sistem & blokir STO di sini, bukan lewat AJAX terpisah sebelum submit,
        // supaya login cukup satu request. Hasilnya ditampilkan sebagai modal di halaman login.
        if (Token::systemExpired()) {
            return back()->withInput($request->only('username', 'remember'))
                ->with('login_modal', 'token');
        }

        if ($stoEvent = $this->stoBlockingEventFor($request->input('username'))) {
            return back()->withInput($request->only('username', 'remember'))
                ->with('login_modal', 'sto')
                ->with('sto_event_name', $stoEvent->nama_event);
        }

        $request->authenticate();

        $request->session()->regenerate();

        // Cek apakah pengguna memiliki role "user scan"
        if (Auth::user() && Auth::user()->role && Auth::user()->role->role === 'admin scanner') {
            return redirect()->route('mobile.dashboard');
        }

        // Get intended URL atau default ke dashboard
        $intendedUrl = $request->session()->get('url.intended', route('dashboard', absolute: false));
        
        // Hapus intended URL dari session
        $request->session()->forget('url.intended');
        
        // Cegah redirect loop - jika intended adalah login page, redirect ke dashboard
        if (str_contains($intendedUrl, '/login') || str_contains($intendedUrl, '/register')) {
            return redirect()->route('dashboard');
        }

        return redirect($intendedUrl);
    }

    /**
     * Event STO aktif yang memblokir user ini (hanya admin divisi & kepala divisi), atau null.
     */
    private function stoBlockingEventFor(?string $username): ?StoEvent
    {
        // Logika yang sama dipakai form login Livewire
        return \App\Livewire\LoginForm::stoBlockingEventFor($username);
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
