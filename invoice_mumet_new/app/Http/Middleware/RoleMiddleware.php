<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * Mendukung multiple role dipisah pipe, contoh: role:admin|supervisor
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, string $roles): Response
    {
        if (!auth()->check()) {
            return redirect()->route('login');
        }

        $userRoleName = auth()->user()->role->name;

        // Pecah jika ada multiple role yang diizinkan (misal: role:admin|supervisor)
        $allowedRoles = array_map('trim', explode('|', $roles));

        if (in_array($userRoleName, $allowedRoles)) {
            return $next($request);
        }

        abort(403, 'Unauthorized action.');
    }
}