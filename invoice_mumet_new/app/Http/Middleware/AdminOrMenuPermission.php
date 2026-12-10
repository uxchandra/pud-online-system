<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminOrMenuPermission
{
    /**
     * Izinkan akses ke route admin jika:
     * 1. User adalah 'admin' (full access), ATAU
     * 2. Role user memiliki setidaknya 1 menu admin yang di-assign di role_menu_permissions
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!auth()->check()) {
            return redirect()->route('login');
        }

        $user = auth()->user();
        $roleName = $user->role->name;

        // Admin selalu lolos
        if ($roleName === 'admin') {
            return $next($request);
        }

        // Cek apakah role ini punya setidaknya 1 menu admin di DB
        $hasAdminMenus = $user->role->menus()
            ->where('key', 'like', 'admin_%')
            ->exists();

        if ($hasAdminMenus) {
            return $next($request);
        }

        abort(403, 'Unauthorized action.');
    }
}
