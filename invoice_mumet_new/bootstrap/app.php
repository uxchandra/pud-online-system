<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Tambahkan ini:
        $middleware->alias([
            'role'          => \App\Http\Middleware\RoleMiddleware::class,
            'admin.or.menu' => \App\Http\Middleware\AdminOrMenuPermission::class,
            'menu'          => \App\Http\Middleware\EnsureMenuAccess::class,
            'sync.token'    => \App\Http\Middleware\VerifySyncToken::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Handler ramah untuk "Page Expired" (419 / CSRF token mismatch).
        // Alih-alih halaman error, kembalikan user ke form sebelumnya dengan pesan.
        $exceptions->render(function (\Illuminate\Session\TokenMismatchException $e, \Illuminate\Http\Request $request) {
            $message = 'Sesi Anda sudah berakhir. Silakan coba lagi.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 419);
            }

            return redirect()->back()
                ->withInput($request->except('_token', 'password', 'password_confirmation'))
                ->with('error', $message)
                ->with('status', $message);
        });
    })->create();