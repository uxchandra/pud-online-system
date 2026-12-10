<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Invoice System') }} - Reception</title>

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:300,400,500,600,700,800&display=swap" rel="stylesheet" />

    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        :root {
            --primary: #304442;
            --primary-light: #3d5654;
            --primary-dark: #243533;
            --primary-50: #f0f5f4;
            --primary-100: #d9e5e4;
            --primary-200: #b3cbc8;
        }
    </style>
    @livewireStyles
</head>
<body class="font-sans antialiased bg-gray-50" style="font-family: 'Inter', sans-serif;">
    <div class="h-screen flex flex-col overflow-hidden">
        <!-- Professional Header -->
        <header style="background: var(--primary);" class="shadow-lg">
            <div class="w-full px-6 lg:px-10 py-4">
                <div class="flex items-center justify-between">
                    <!-- Left: Logo + Title -->
                    <div class="flex items-center space-x-4">
                        <img src="{{ asset('images/logo.png') }}" alt="Logo" class="h-12 w-auto object-contain">
                        <div class="border-l border-white/30 pl-4">
                            <h1 class="text-2xl font-extrabold text-white tracking-wide uppercase ml-2">STEP INVOICE SYSTEM</h1>
                        </div>
                    </div>

                    <!-- Right: Date & Time -->
                    <div class="text-right">
                        <div class="text-sm font-medium text-white/80" id="header-date"></div>
                        <div class="text-3xl font-bold text-white tracking-wider" id="clock" style="font-variant-numeric: tabular-nums;"></div>
                    </div>
                </div>
            </div>
        </header>

        <!-- Page Content -->
        <main class="flex-1 py-6 overflow-auto">
            @if(session('success'))
                <div class="w-full px-6 lg:px-10 mb-4">
                    <div class="border-l-4 px-4 py-3 rounded-r-lg shadow-sm" style="background: var(--primary-50); border-color: var(--primary);">
                        <div class="flex items-center">
                            <svg class="w-5 h-5 mr-2" style="color: var(--primary);" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                            </svg>
                            <span class="font-semibold" style="color: var(--primary);">{{ session('success') }}</span>
                        </div>
                    </div>
                </div>
            @endif

            @if(session('error'))
                <div class="w-full px-6 lg:px-10 mb-4">
                    <div class="bg-red-50 border-l-4 border-red-500 text-red-800 px-4 py-3 rounded-r-lg shadow-sm">
                        <div class="flex items-center">
                            <svg class="w-5 h-5 mr-2 text-red-500" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                            </svg>
                            <span class="font-semibold">{{ session('error') }}</span>
                        </div>
                    </div>
                </div>
            @endif

            {{ $slot }}
        </main>

        <!-- Footer -->
        <footer style="background: var(--primary);" class="mt-auto">
            <div class="w-full px-6 lg:px-10 py-3">
                <p class="text-center text-sm text-white">
                    © {{ date('Y') }} Invoice System - PT. STEP | Lobby Reception Terminal
                </p>
            </div>
        </footer>
    </div>

    <!-- Real-time Clock & Date Script -->
    <script>
        const hariIndonesia = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        const bulanIndonesia = [
            'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
        ];

        function updateClock() {
            const now = new Date();
            const hours = String(now.getHours()).padStart(2, '0');
            const minutes = String(now.getMinutes()).padStart(2, '0');
            const seconds = String(now.getSeconds()).padStart(2, '0');
            const clockElement = document.getElementById('clock');
            if (clockElement) {
                clockElement.textContent = `${hours}:${minutes}:${seconds}`;
            }
        }

        function updateDate() {
            const now = new Date();
            const hari = hariIndonesia[now.getDay()];
            const tanggal = now.getDate();
            const bulan = bulanIndonesia[now.getMonth()];
            const tahun = now.getFullYear();
            const dateElement = document.getElementById('header-date');
            if (dateElement) {
                dateElement.textContent = `${hari}, ${tanggal} ${bulan} ${tahun}`;
            }
        }

        updateClock();
        updateDate();
        setInterval(updateClock, 1000);
        setInterval(updateDate, 60000);
    </script>

    @stack('scripts')
    @livewireScriptConfig
</body>
</html>