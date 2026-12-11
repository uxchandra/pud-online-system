<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Halaman hanya bisa dibuka bila role user punya akses ke salah satu menu yang disebut.
 * Pemakaian di route: ->middleware('menu:admin_po_list') atau 'menu:admin_delivery_outstanding,admin_delivery_list'.
 * Admin selalu lolos. Didaftarkan juga sebagai persistent middleware Livewire.
 */
class EnsureMenuAccess
{
    public function handle(Request $request, Closure $next, string ...$menuKeys): Response
    {
        $role = $request->user()?->role;

        abort_unless($role, 403);

        foreach ($menuKeys as $key) {
            if ($role->hasMenuAccess($key)) {
                return $next($request);
            }
        }

        abort(403, 'Anda tidak memiliki akses ke menu ini.');
    }
}
