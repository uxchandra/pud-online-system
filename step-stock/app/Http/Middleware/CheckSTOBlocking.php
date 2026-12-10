<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\StoEvent;
use Illuminate\Support\Facades\Auth;

class CheckSTOBlocking
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Skip jika user belum login
        if (!Auth::check()) {
            return $next($request);
        }

        $user = Auth::user();

        // Cek apakah ada event STO yang aktif dan sedang blocking
        $blockingEvent = StoEvent::where('status', 'active')
            ->where('is_blocking', true)
            ->first();

        // Jika tidak ada event blocking, lanjutkan request
        if (!$blockingEvent) {
            return $next($request);
        }

        // Cek apakah user adalah admin divisi atau kepala divisi
        $blockedRoles = ['admin divisi', 'kepala divisi'];
        $userRole = $user->role?->role;

        if ($userRole && \in_array($userRole, $blockedRoles, true)) {
            // Jika sudah di halaman STO info atau logout, izinkan akses (hindari redirect loop)
            if ($request->is('sto-blocked') || $request->is('logout')) {
                return $next($request);
            }

            // Redirect ke halaman info STO
            return redirect()->route('sto.blocked')->with('sto_event', $blockingEvent);
        }

        return $next($request);
    }
}
