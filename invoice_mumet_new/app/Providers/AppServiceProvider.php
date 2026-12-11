<?php

namespace App\Providers;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }
    protected $policies = [
        Ticket::class => TicketPolicy::class, // ← TAMBAHKAN INI
    ];
    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Blade::component('layouts.reception', 'reception-layout');

        // Request update Livewire (/livewire/update) ikut dicek hak akses admin & menu seperti halaman asalnya.
        Livewire::addPersistentMiddleware([
            \App\Http\Middleware\AdminOrMenuPermission::class,
            \App\Http\Middleware\EnsureMenuAccess::class,
        ]);

        // Izin aksi dinamis (tabel permissions, diatur per role di Roles → Permission).
        // Admin lolos semua; ability yang tidak dimiliki diteruskan ke policy (null), bukan langsung ditolak.
        Gate::before(function ($user, string $ability) {
            $role = $user->role;
            if (! $role) {
                return null;
            }

            return $role->isAdmin() || $role->hasPermission($ability) ? true : null;
        });
    }
    
}
