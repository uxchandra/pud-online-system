<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Sinkronisasi PB dengan sistem invoice (hosting) tiap 10 detik supaya persetujuan Manager cepat sampai.
// Lokal: php artisan schedule:work. Server Windows: Task Scheduler menjalankan php artisan schedule:run tiap 1 menit
// (untuk jadwal di bawah 1 menit, schedule:run tetap berjalan sepanjang menit itu).
Schedule::command('sync:invoice')->everyTenSeconds()->withoutOverlapping(1);
