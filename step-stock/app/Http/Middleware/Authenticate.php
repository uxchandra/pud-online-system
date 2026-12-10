<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Http\Request;

class Authenticate extends Middleware
{
    /**
     * Get the path the user should be redirected to when they are not authenticated.
     */
    protected function redirectTo(Request $request): ?string
    {
        // Clear intended URL jika sudah expired
        if (!$request->expectsJson()) {
            // Simpan URL yang diminta untuk redirect setelah login
            $request->session()->put('url.intended', $request->fullUrl());
        }
        
        return $request->expectsJson() ? null : route('login');
    }
}
