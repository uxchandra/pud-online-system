<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Invoice System') }}</title>

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet" />

    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        .batik-pattern {
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='56' height='56' viewBox='0 0 56 56'%3E%3Cg fill='none' stroke='%23364e4c' stroke-width='1' stroke-opacity='0.14'%3E%3Ccircle cx='28' cy='28' r='20'/%3E%3Ccircle cx='0' cy='0' r='20'/%3E%3Ccircle cx='56' cy='0' r='20'/%3E%3Ccircle cx='0' cy='56' r='20'/%3E%3Ccircle cx='56' cy='56' r='20'/%3E%3C/g%3E%3Ccircle cx='28' cy='28' r='2.5' fill='%23364e4c' fill-opacity='0.2'/%3E%3C/svg%3E");
            background-size: 56px 56px;
        }
    </style>
    @livewireStyles
</head>

<body class="font-sans antialiased bg-slate-100 text-slate-800">
    <div class="min-h-screen relative overflow-hidden bg-gradient-to-br from-[#f7f4ec] via-[#eef1ec] to-[#e3ebe6]">
        <!-- Batik-inspired kawung pattern -->
        <div class="fixed inset-0 batik-pattern pointer-events-none"></div>

        <!-- Corner ornament: sulur vine, top-left -->
        <svg class="fixed -top-8 -left-8 w-56 h-56 sm:w-80 sm:h-80 text-[#364e4c] opacity-[0.10] pointer-events-none" viewBox="0 0 200 200" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M0 0 C 40 10, 60 40, 55 80 C 50 115, 20 130, 40 160 C 55 182, 90 185, 100 200" stroke="currentColor" stroke-width="2.5"/>
            <path d="M55 80 C 75 75, 90 55, 85 35 C 82 20, 65 15, 55 25 C 47 33, 50 55, 55 80 Z" fill="currentColor"/>
            <path d="M40 160 C 20 155, 5 165, 0 185 C -3 197, 15 205, 30 198 C 42 192, 45 175, 40 160 Z" fill="currentColor"/>
            <path d="M100 200 C 120 195, 140 205, 145 190" stroke="currentColor" stroke-width="2"/>
            <circle cx="55" cy="80" r="4" fill="currentColor"/>
            <circle cx="40" cy="160" r="3" fill="currentColor"/>
        </svg>

        <!-- Corner ornament: sulur vine, bottom-right (mirrored) -->
        <svg class="fixed -bottom-8 -right-8 w-56 h-56 sm:w-80 sm:h-80 text-[#364e4c] opacity-[0.10] pointer-events-none rotate-180" viewBox="0 0 200 200" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M0 0 C 40 10, 60 40, 55 80 C 50 115, 20 130, 40 160 C 55 182, 90 185, 100 200" stroke="currentColor" stroke-width="2.5"/>
            <path d="M55 80 C 75 75, 90 55, 85 35 C 82 20, 65 15, 55 25 C 47 33, 50 55, 55 80 Z" fill="currentColor"/>
            <path d="M40 160 C 20 155, 5 165, 0 185 C -3 197, 15 205, 30 198 C 42 192, 45 175, 40 160 Z" fill="currentColor"/>
            <path d="M100 200 C 120 195, 140 205, 145 190" stroke="currentColor" stroke-width="2"/>
            <circle cx="55" cy="80" r="4" fill="currentColor"/>
            <circle cx="40" cy="160" r="3" fill="currentColor"/>
        </svg>

        <div class="relative z-10 min-h-screen flex flex-col justify-center items-center pt-6 sm:pt-0 p-6">
            <!-- Logo -->
            <div class="mb-8 text-center">
                <a href="/" class="flex flex-col items-center group">
                    <div
                        class="bg-white p-3 rounded-xl shadow-sm mb-4 group-hover:scale-105 transition-transform duration-300">
                        <img src="{{ asset('images/logo.png') }}" alt="PT STEP" class="h-16 w-auto">
                    </div>
                    <h1 class="text-sm sm:text-2xl font-bold text-primary tracking-wide uppercase whitespace-nowrap">PT Sari Takagi Elok Produk</h1>
                    <p class="text-xs text-slate-500 uppercase tracking-widest mt-2 font-medium">STEP Invoice System
                    </p>
                </a>
            </div>

            <!-- Content Card -->
            <div class="w-full sm:max-w-md bg-white shadow-2xl rounded-2xl overflow-hidden border border-slate-100">
                <!-- Decorative Header Line -->
                <div class="h-2 bg-primary w-full"></div>

                <div class="px-8 py-10">
                    {{ $slot }}
                </div>
            </div>

            <!-- Footer -->
            <div class="mt-8 text-center">
                <p class="text-xs text-slate-400">
                    &copy; {{ date('Y') }} STEP Invoice System | PT Sari Takagi Elok Produk
                </p>
            </div>
        </div>
    </div>
    @livewireScriptConfig
</body>

</html>