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
        [x-cloak] { display: none !important; }
        .sidebar-collapsed {
            width: 5rem;
        }
        .sidebar-expanded {
            width: 16rem;
        }
    </style>
    @livewireStyles
</head>
@php
    $userAdminMenus = auth()->user()->role->menus()->get();
    $hasSidebar = $userAdminMenus->count() > 0;
    // Halaman supplier (top-nav) memakai latar krem untuk body & navbar atas; kartu tetap putih
    $latarHalaman = (! $hasSidebar && auth()->user()->role->name === 'supplier') ? 'bg-[#f7f2e8]' : 'bg-white';
@endphp
<body class="font-sans antialiased {{ $latarHalaman }}">
    @php
        // Menu yang sudah kompatibel SPA (wire:navigate). Tambahkan route lain setelah halamannya bebas DOMContentLoaded/jQuery.
        $spaRoutes = [
            'admin.dashboard', 'admin.purchase-orders.index', 'admin.tickets.index', 'admin.guests.index',
            'admin.users.index', 'admin.karyawan.index', 'admin.departments.index', 'admin.roles.index',
            'admin.companies.index', 'admin.laporan.index',
            'admin.permintaan-barang.warehouse', 'admin.permintaan-barang.general', 'admin.permintaan-barang.general.create', 'admin.permintaan-barang.general.show', 'admin.permintaan-barang.general.edit', 'admin.po-warehouse.index', 'admin.kategori.index', 'admin.barang.index', 'admin.approval-flows.index',
            'admin.delivery.outstanding', 'admin.delivery.index', 'admin.invoices.index',
        ];
    @endphp
    <div class="min-h-screen flex">
        <!-- Sidebar (for any role with admin menus) -->
        @if($hasSidebar)
        {{--
            @persist: sidebar tidak dirender ulang saat pindah menu via wire:navigate (mencegah kedip
            & posisi scroll menu tetap). Karena itu menu aktif ditandai lewat wire:current, bukan request()->routeIs().
            Animasi lebar baru diaktifkan setelah Alpine siap supaya tidak "melompat" saat halaman pertama dimuat.
        --}}
        @persist('admin-sidebar')
        <aside x-data="{ sidebarOpen: $persist(true).as('sidebarOpen'), openGroup: $persist(null).as('sidebarOpenGroup'), ready: false }"
               x-init="$nextTick(() => ready = true)"
               :class="(sidebarOpen ? 'sidebar-expanded' : 'sidebar-collapsed') + (ready ? ' transition-all duration-300 ease-in-out' : '')"
               class="bg-gradient-to-b from-[#364e4c] to-[#2d403e] text-white border-r border-[#2d403e] hidden lg:block sticky top-0 h-screen self-start shrink-0">
            <div class="h-full flex flex-col">
                <!-- Header with Logo & Toggle -->
                <div class="flex items-center h-16 px-4 border-b border-white/10">
                    <!-- Logo -->
                    <a href="{{ route('dashboard') }}" 
                       x-show="sidebarOpen"
                       x-transition:enter="transition ease-out duration-100"
                       x-transition:enter-start="opacity-0"
                       x-transition:enter-end="opacity-100"
                       class="text-lg font-bold text-white hover:text-emerald-200 transition flex items-center space-x-2 flex-1">
                        <img src="{{ asset('images/logo.png') }}" alt="Logo" class="h-8 w-auto">
                        <span>S I S</span>
                    </a>

                    <!-- Collapsed Icon -->
                    <div x-show="!sidebarOpen" x-cloak class="mx-auto">
                        <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                    </div>
                    
                    <!-- Hamburger Toggle Button -->
                    <button @click="sidebarOpen = !sidebarOpen" 
                            class="p-2 rounded-lg text-white/70 hover:text-white hover:bg-white/10 transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                        </svg>
                    </button>
                </div>

                <!-- Navigation -->
                <nav class="flex-1 px-3 py-6 space-y-1 overflow-y-auto">
                    @php
                        // Menu berurutan dengan grup yang sama digabung; menu tanpa grup tampil biasa,
                        // menu bergrup tampil sebagai dropdown (kolom `group` di tabel menus).
                        $sidebarGroups = $userAdminMenus->chunkWhile(fn ($menu, $key, $chunk) => $menu->group === $chunk->last()->group);
                    @endphp

                    @forelse($sidebarGroups as $groupMenus)
                        @php $groupName = $groupMenus->first()->group; @endphp

                        @if(! $groupName)
                            @foreach($groupMenus as $menu)
                                @include('layouts.partials.sidebar-link', ['menu' => $menu])
                            @endforeach
                        @else
                            {{-- Dropdown grup: hanya satu grup terbuka (openGroup di aside, diingat antar halaman);
                                 otomatis terbuka bila berisi menu aktif. Saat sidebar diciutkan, submenu tampil sebagai ikon dengan garis pemisah. --}}
                            <div x-data="{ group: '{{ Str::slug($groupName) }}', get open() { return this.openGroup === this.group } }"
                                 x-init="$nextTick(() => { if ($el.querySelector('[data-current]')) openGroup = group })"
                                 x-on:livewire:navigated.window="$nextTick(() => { if ($el.querySelector('[data-current]')) openGroup = group })">
                                <button type="button" x-show="sidebarOpen" @click="openGroup = open ? null : group" :aria-expanded="open"
                                        class="w-full flex items-center px-3 py-2.5 text-sm font-medium rounded-lg transition text-white/80 hover:bg-white/5 hover:text-white">
                                    <svg class="w-5 h-5 shrink-0 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        @if($groupMenus->first()->icon)
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $groupMenus->first()->icon }}"></path>
                                        @endif
                                    </svg>
                                    <span class="truncate flex-1 text-left">{{ $groupName }}</span>
                                    <svg class="w-4 h-4 shrink-0 transition-transform duration-200" :class="open ? 'rotate-90' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                                    </svg>
                                </button>
                                <div x-show="!sidebarOpen" x-cloak class="my-3 border-t border-white/10"></div>

                                <div x-show="open || !sidebarOpen" x-transition.opacity x-cloak
                                     class="space-y-1" :class="sidebarOpen ? 'mt-1 ml-5 pl-2 border-l border-white/10' : ''">
                                    @foreach($groupMenus as $menu)
                                        @include('layouts.partials.sidebar-link', ['menu' => $menu])
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    @empty
                        <div class="px-3 py-4 text-white/40 text-xs text-center">
                            Tidak ada menu tersedia.
                        </div>
                    @endforelse
                </nav>
            </div>
        </aside>
        @endpersist
        @endif


        <!-- Main Content -->
        {{-- overflow-x-clip (bukan overflow-hidden) supaya navbar sticky di bawah tetap berfungsi --}}
        <div class="flex-1 flex flex-col {{ $latarHalaman }} min-w-0 overflow-x-clip">
            <!-- Top Navigation (for roles without sidebar, or mobile) -->
            <nav class="sticky top-0 z-40 {{ $latarHalaman }} border-b border-slate-200 shadow-sm {{ $hasSidebar ? 'lg:hidden' : '' }}">
                <div class="mx-auto px-4">
                    <div class="flex justify-between h-16" x-data="{ open: false }">
                        <div class="flex">
                            <!-- Logo (Mobile/Non-Admin) -->
                            <div class="shrink-0 flex items-center">
                                <a href="{{ route('dashboard') }}" class="text-xl font-bold text-[#364e4c] hover:text-[#2d403e] transition-colors flex items-center space-x-2">
                                    <img src="{{ asset('images/logo.png') }}" alt="Logo" class="h-8 w-auto">
                                    <span>STEP Invoice System</span>
                                </a>
                            </div>

                            <!-- Navigation Links (top-nav, hanya untuk role non-sidebar) -->
                            <div class="hidden space-x-8 sm:-my-px sm:ml-10 sm:flex items-center">
                                @if(!$hasSidebar)
                                    @if(auth()->user()->role->name === 'supplier')
                                        <a href="{{ route('po-release.index') }}" class="inline-flex items-center px-1 pt-1 border-b-2 {{ request()->routeIs('po-release.*') ? 'border-[#364e4c] text-slate-900' : 'border-transparent text-slate-600 hover:text-slate-800 hover:border-slate-300' }} text-sm font-medium leading-5 transition duration-150 ease-in-out">
                                            PO List
                                        </a>
                                        <a href="{{ route('deliveries.index') }}" class="inline-flex items-center px-1 pt-1 border-b-2 {{ request()->routeIs('deliveries.*') ? 'border-[#364e4c] text-slate-900' : 'border-transparent text-slate-600 hover:text-slate-800 hover:border-slate-300' }} text-sm font-medium leading-5 transition duration-150 ease-in-out">
                                            Delivery
                                        </a>
                                        <a href="{{ route('invoices.index') }}" class="inline-flex items-center px-1 pt-1 border-b-2 {{ request()->routeIs('invoices.*') ? 'border-[#364e4c] text-slate-900' : 'border-transparent text-slate-600 hover:text-slate-800 hover:border-slate-300' }} text-sm font-medium leading-5 transition duration-150 ease-in-out">
                                            Invoice
                                        </a>
                                        <a href="{{ route('tickets.index') }}" class="inline-flex items-center px-1 pt-1 border-b-2 {{ request()->routeIs('tickets.*') ? 'border-[#364e4c] text-slate-900' : 'border-transparent text-slate-600 hover:text-slate-800 hover:border-slate-300' }} text-sm font-medium leading-5 transition duration-150 ease-in-out">
                                            My Ticket
                                        </a>
                                    @elseif(auth()->user()->role->name === 'security')
                                        <a href="{{ route('security.index') }}" class="inline-flex items-center px-1 pt-1 border-b-2 {{ request()->routeIs('security.*') ? 'border-[#364e4c] text-slate-900' : 'border-transparent text-slate-600 hover:text-slate-800 hover:border-slate-300' }} text-sm font-medium leading-5 transition duration-150 ease-in-out">
                                            Security Dashboard
                                        </a>
                                    @elseif(auth()->user()->role->name === 'reception')
                                        <a href="{{ route('reception.index') }}" class="inline-flex items-center px-1 pt-1 border-b-2 {{ request()->routeIs('reception.*') ? 'border-[#364e4c] text-slate-900' : 'border-transparent text-slate-600 hover:text-slate-800 hover:border-slate-300' }} text-sm font-medium leading-5 transition duration-150 ease-in-out">
                                            Reception
                                        </a>
                                    @endif
                                @endif
                            </div>
                        </div>

                        <!-- Settings Dropdown (Desktop) -->
                        <div class="hidden sm:flex sm:items-center sm:ml-6">
                            <div x-data="{ open: false }" @click.away="open = false" class="relative">
                                <button @click="open = !open" class="flex items-center space-x-2 px-3 py-2 text-sm font-medium text-slate-700 hover:text-[#364e4c] hover:bg-slate-50 rounded-lg focus:outline-none transition duration-150 ease-in-out">
                                    <div class="h-8 w-8 rounded-full bg-[#364e4c] text-white flex items-center justify-center font-semibold">
                                        {{ strtoupper(substr(Auth::user()->company->name ?? Auth::user()->name, 0, 1)) }}
                                    </div>
                                    <span>{{ Auth::user()->company->name ?? Auth::user()->name }}</span>
                                    <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                    </svg>
                                </button>

                                <div x-show="open"
                                     x-transition:enter="transition ease-out duration-200"
                                     x-transition:enter-start="transform opacity-0 scale-95"
                                     x-transition:enter-end="transform opacity-100 scale-100"
                                     x-transition:leave="transition ease-in duration-75"
                                     x-transition:leave-start="transform opacity-100 scale-100"
                                     x-transition:leave-end="transform opacity-0 scale-95"
                                     class="absolute right-0 mt-2 w-48 rounded-lg shadow-lg origin-top-right bg-white ring-1 ring-black/5 overflow-hidden"
                                     style="display: none;">
                                    <a href="{{ route('profile.edit') }}" class="flex items-center px-4 py-2.5 text-sm text-slate-700 hover:bg-slate-50 transition">
                                        <svg class="w-4 h-4 mr-2 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                                        </svg>
                                        Profile
                                    </a>
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button type="submit" class="w-full flex items-center px-4 py-2.5 text-sm text-red-600 hover:bg-red-50 transition border-t border-slate-100">
                                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                                            </svg>
                                            Log Out
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <!-- Hamburger (Mobile) -->
                        @unless(!$hasSidebar && auth()->user()->role->name === 'supplier')
                        <div class="-mr-2 flex items-center sm:hidden">
                            <button @click="open = !open" class="inline-flex items-center justify-center p-2 rounded-md text-slate-600 hover:text-slate-800 hover:bg-slate-100 transition duration-150 ease-in-out">
                                <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                    <path :class="{'hidden': open, 'inline-flex': !open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                                    <path :class="{'hidden': !open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>
                        @endunless
                    </div>
                </div>

                <!-- Mobile Menu -->
                @unless(!$hasSidebar && auth()->user()->role->name === 'supplier')
                <div :class="{'block': open, 'hidden': !open}" class="hidden sm:hidden" x-data="{ open: false }">
                    <div class="pt-2 pb-3 space-y-1">
                        @if($hasSidebar)
                            {{-- Role dengan sidebar: tampilkan menu dari DB di mobile --}}
                            @foreach($userAdminMenus as $mobileMenu)
                                <a href="{{ $mobileMenu->route_name ? route($mobileMenu->route_name) : '#' }}" @if(in_array($mobileMenu->route_name, $spaRoutes)) wire:navigate @endif class="block pl-3 pr-4 py-2 border-l-4 {{ request()->routeIs($mobileMenu->route_name . '*') ? 'border-[#364e4c] text-[#364e4c] bg-[#364e4c]/5' : 'border-transparent text-slate-600 hover:bg-slate-50' }} text-base font-medium">
                                    {{ $mobileMenu->name }}
                                </a>
                            @endforeach
                        @elseif(auth()->user()->role->name === 'supplier')
                            <a href="{{ route('po-release.index') }}" class="block pl-3 pr-4 py-2 border-l-4 {{ request()->routeIs('po-release.*') ? 'border-[#364e4c] text-[#364e4c] bg-[#364e4c]/5' : 'border-transparent text-slate-600 hover:text-slate-800 hover:bg-slate-50 hover:border-slate-300' }} text-base font-medium transition">
                                PO Release
                            </a>
                            <a href="{{ route('deliveries.index') }}" class="block pl-3 pr-4 py-2 border-l-4 {{ request()->routeIs('deliveries.*') ? 'border-[#364e4c] text-[#364e4c] bg-[#364e4c]/5' : 'border-transparent text-slate-600 hover:text-slate-800 hover:bg-slate-50 hover:border-slate-300' }} text-base font-medium transition">
                                Delivery
                            </a>
                            <a href="{{ route('invoices.index') }}" class="block pl-3 pr-4 py-2 border-l-4 {{ request()->routeIs('invoices.*') ? 'border-[#364e4c] text-[#364e4c] bg-[#364e4c]/5' : 'border-transparent text-slate-600 hover:text-slate-800 hover:bg-slate-50 hover:border-slate-300' }} text-base font-medium transition">
                                Invoice
                            </a>
                            <a href="{{ route('tickets.index') }}" class="block pl-3 pr-4 py-2 border-l-4 {{ request()->routeIs('tickets.*') ? 'border-[#364e4c] text-[#364e4c] bg-[#364e4c]/5' : 'border-transparent text-slate-600 hover:text-slate-800 hover:bg-slate-50 hover:border-slate-300' }} text-base font-medium transition">
                                My Ticket
                            </a>
                        @elseif(auth()->user()->role->name === 'security')
                            <a href="{{ route('security.index') }}" class="block pl-3 pr-4 py-2 border-l-4 {{ request()->routeIs('security.*') ? 'border-[#364e4c] text-[#364e4c] bg-[#364e4c]/5' : 'border-transparent text-slate-600 hover:bg-slate-50' }} text-base font-medium">
                                Security Dashboard
                            </a>
                        @elseif(auth()->user()->role->name === 'reception')
                            <a href="{{ route('reception.index') }}" class="block pl-3 pr-4 py-2 border-l-4 {{ request()->routeIs('reception.*') ? 'border-[#364e4c] text-[#364e4c] bg-[#364e4c]/5' : 'border-transparent text-slate-600 hover:bg-slate-50' }} text-base font-medium">
                                Reception
                            </a>
                        @endif
                    </div>

                    <div class="pt-4 pb-1 border-t border-slate-200">
                        <div class="px-4">
                            <div class="font-medium text-base text-slate-800">{{ Auth::user()->name }}</div>
                            <div class="font-medium text-sm text-slate-600">{{ Auth::user()->email }}</div>
                        </div>
                        <div class="mt-3 space-y-1">
                            <a href="{{ route('profile.edit') }}" class="flex items-center pl-3 pr-4 py-2 border-l-4 border-transparent text-base font-medium text-slate-600 hover:text-slate-800 hover:bg-slate-50">
                                <svg class="w-5 h-5 mr-2 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                                </svg>
                                Profile
                            </a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="w-full text-left flex items-center pl-3 pr-4 py-2 border-l-4 border-transparent text-base font-medium text-red-600 hover:text-red-700 hover:bg-red-50">
                                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                                    </svg>
                                    Log Out
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                @endunless
            </nav>

            <!-- Page Heading -->
            @isset($header)
                <header class="bg-white shadow-sm border-b border-slate-200">
                    <div class="max-w-7xl mx-auto py-2 px-4 sm:px-6 lg:px-8">
                        <div class="flex items-center justify-between">
                            {{-- Tanggal & jam berjalan (menggantikan judul halaman) --}}
                            <div class="flex-1 flex items-center gap-3"
                                 x-data="{
                                     now: new Date(),
                                     timer: null,
                                     init() { this.timer = setInterval(() => this.now = new Date(), 1000) },
                                     destroy() { clearInterval(this.timer) },
                                     get tanggal() { return this.now.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }) },
                                     get jam() { return this.now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false }).replaceAll('.', ':') },
                                 }">
                                <div class="flex items-baseline gap-2 text-base leading-none">
                                    <span class="text-slate-500" x-text="tanggal">{{ now()->locale('id')->translatedFormat('l, j F Y') }}</span>
                                    <span class="text-slate-400">·</span>
                                    <span class="font-semibold text-gray-800 tabular-nums" x-text="jam">{{ now()->format('H:i:s') }}</span>
                                </div>
                            </div>
                            
                            <!-- User Menu - Desktop (for roles with sidebar) -->
                            @if($hasSidebar)
                            <div class="hidden lg:flex items-center space-x-3">
                                <a href="{{ route('guest-list') }}" target="_blank" class="inline-flex items-center px-3 py-1.5 border border-[#304442] text-[#304442] bg-white rounded-md text-xs font-semibold hover:bg-[#304442] hover:text-white transition-all duration-200">
                                    <svg class="w-3.5 h-3.5 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                                    </svg>
                                    Guest List
                                </a>
                            <div x-data="{ open: false }">
                                <div class="relative">
                                    <button @click="open = !open" 
                                            class="flex items-center space-x-2 px-2 py-1 text-sm font-medium text-slate-700 hover:text-[#364e4c] hover:bg-slate-50 rounded-lg focus:outline-none transition">
                                        <div class="h-8 w-8 text-sm rounded-full bg-[#364e4c] text-white flex items-center justify-center font-semibold">
                                            {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                                        </div>
                                        <div class="text-left">
                                            <div class="text-sm font-semibold text-slate-900">{{ Auth::user()->name }}</div>
                                            <div class="text-xs text-slate-500">{{ ucfirst(Auth::user()->role->name) }}</div>
                                        </div>
                                        <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                        </svg>
                                    </button>

                                    <div x-show="open"
                                         @click.away="open = false"
                                         x-transition:enter="transition ease-out duration-200"
                                         x-transition:enter-start="transform opacity-0 scale-95"
                                         x-transition:enter-end="transform opacity-100 scale-100"
                                         x-transition:leave="transition ease-in duration-75"
                                         x-transition:leave-start="transform opacity-100 scale-100"
                                         x-transition:leave-end="transform opacity-0 scale-95"
                                         class="absolute right-0 mt-2 w-56 rounded-lg shadow-xl origin-top-right bg-white ring-1 ring-black/5 overflow-hidden z-50"
                                         style="display: none;">
                                        <div class="px-4 py-3 border-b border-slate-100">
                                            <div class="text-sm font-medium text-slate-900">{{ Auth::user()->name }}</div>
                                            <div class="text-xs text-slate-500 truncate">{{ Auth::user()->email }}</div>
                                        </div>
                                        <a href="{{ route('profile.edit') }}" class="flex items-center px-4 py-2.5 text-sm text-slate-700 hover:bg-slate-50 transition">
                                            <svg class="w-4 h-4 mr-2 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                                            </svg>
                                            Profile
                                        </a>
                                        <form method="POST" action="{{ route('logout') }}">
                                            @csrf
                                            <button type="submit" class="w-full flex items-center px-4 py-2.5 text-sm text-red-600 hover:bg-red-50 transition border-t border-slate-100">
                                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                                                </svg>
                                                Log Out
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            @endif
                        </div>
                    </div>
                </header>
            @endisset

            <!-- Page Content -->
            <main class="flex-1 overflow-y-auto {{ (!$hasSidebar && auth()->user()->role->name === 'supplier') ? 'pb-20 sm:pb-0' : '' }}">
                <div class="py-6">
                    @if(session('success'))
                        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mb-4">
                            <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-lg relative shadow-sm flex items-center">
                                <svg class="w-5 h-5 mr-2 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                                <span class="font-medium">{{ session('success') }}</span>
                            </div>
                        </div>
                    @endif

                    @if(session('error'))
                        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mb-4">
                            <div class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-lg relative shadow-sm flex items-center">
                                <svg class="w-5 h-5 mr-2 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                                <span class="font-medium">{{ session('error') }}</span>
                            </div>
                        </div>
                    @endif

                    {{ $slot }}
                </div>
            </main>
        </div>

        <!-- Bottom Navigation (Mobile, Supplier only) -->
        @if(!$hasSidebar && auth()->user()->role->name === 'supplier')
            <nav class="sm:hidden fixed bottom-0 inset-x-0 z-50 bg-white border-t border-slate-200 shadow-[0_-1px_4px_rgba(0,0,0,0.05)]">
                <div class="grid grid-cols-5">
                    <a href="{{ route('dashboard') }}" class="flex flex-col items-center justify-center py-2.5 gap-1 text-xs font-medium {{ request()->routeIs('po-release.*') ? 'text-green-500' : 'text-slate-500' }}">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7m-9-9l9 9M5 10v10a1 1 0 001 1h3m10-11l1 1m-1-1v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
                        </svg>
                        Home
                    </a>
                    <a href="{{ route('deliveries.index') }}" class="flex flex-col items-center justify-center py-2.5 gap-1 text-xs font-medium {{ request()->routeIs('deliveries.*') ? 'text-green-500' : 'text-slate-500' }}">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0zM13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1"></path>
                        </svg>
                        Delivery
                    </a>
                    <a href="{{ route('invoices.index') }}" class="flex flex-col items-center justify-center py-2.5 gap-1 text-xs font-medium {{ request()->routeIs('invoices.*') ? 'text-green-500' : 'text-slate-500' }}">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                        Invoice
                    </a>
                    <a href="{{ route('tickets.index') }}" class="flex flex-col items-center justify-center py-2.5 gap-1 text-xs font-medium {{ request()->routeIs('tickets.*') ? 'text-green-500' : 'text-slate-500' }}">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5h14a2 2 0 012 2v3a2 2 0 000 4v3a2 2 0 01-2 2H5a2 2 0 01-2-2v-3a2 2 0 000-4V7a2 2 0 012-2z"></path>
                        </svg>
                        Tickets
                    </a>
                    <form method="POST" action="{{ route('logout') }}" class="contents">
                        @csrf
                        <button type="submit" class="flex flex-col items-center justify-center py-2.5 gap-1 text-xs font-medium text-black">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                            </svg>
                            Logout
                        </button>
                    </form>
                </div>
            </nav>
        @endif
    </div>

    @stack('scripts')
    @livewireScriptConfig
</body>
</html>