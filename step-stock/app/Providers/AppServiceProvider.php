<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Carbon\Carbon;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Set lewat locale aplikasi (ikut mengatur Carbon), bukan Carbon saja: tiap request update
        // Livewire memulihkan app()->getLocale() dari render awal, dan itu ikut mereset locale Carbon.
        // Tanpa ini, tanggal kembali ke bahasa Inggris ("May") setelah cari/ganti halaman.
        app()->setLocale('id');
    }
}
