<?php

namespace App\Providers;

use Illuminate\Support\Facades\Blade;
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

        // Request update Livewire (/livewire/update) ikut dicek hak akses admin seperti halaman asalnya.
        Livewire::addPersistentMiddleware([
            \App\Http\Middleware\AdminOrMenuPermission::class,
        ]);
    }
    
}
