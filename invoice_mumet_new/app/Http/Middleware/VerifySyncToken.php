<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * API sinkronisasi hanya untuk sistem gudang: header "Authorization: Bearer <SYNC_TOKEN>".
 */
class VerifySyncToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = (string) config('sync.token');

        if ($token === '' || ! hash_equals($token, (string) $request->bearerToken())) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        return $next($request);
    }
}
