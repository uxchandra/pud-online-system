<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Security Dashboard - Visitor Management</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    
    <style>
        /* Custom scrollbar for table container */
        .scrollbar-hide::-webkit-scrollbar {
            display: none;
        }
        .scrollbar-hide {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
    </style>
    @livewireStyles
</head>
<body class="bg-white min-h-screen text-slate-800 font-sans pb-16 relative">
    
    <!-- Top Navigation Bar -->
    <nav class="bg-[#364e4c] text-white shadow-md sticky top-0 z-50">
        <div class="w-full px-6 py-3 flex justify-between items-center relative">
            <div class="flex items-center space-x-4">
                <img src="{{ asset('images/logo.png') }}" alt="Logo" class="h-10 w-auto bg-white rounded p-1">
                <div>
                    <h1 class="text-lg font-bold tracking-wide uppercase">PT Sari Takagi Elok Produk</h1>
                    <p class="text-[10px] text-slate-200 uppercase tracking-widest">Security Dashboard</p>
                </div>
            </div>

            <!-- Center Title -->
            <div class="absolute left-1/2 transform -translate-x-1/2 hidden lg:block">
                <h2 class="text-2xl font-bold tracking-widest text-slate-200 uppercase border-b-2 border-slate-400 pb-1">Guest Management</h2>
            </div>
            
            <div class="flex items-center space-x-6">
                <!-- Clock Display -->
                <div class="hidden md:block text-right">
                    <div class="text-lg font-mono font-semibold" id="clock">
                        {{ now()->format('H:i:s') }}
                    </div>
                    <div class="text-xs text-slate-200">
                        {{ now()->format('l, d F Y') }}
                    </div>
                </div>
                
                <!-- User Info -->
                <div class="flex items-center space-x-3 border-l border-white/30 pl-6">
                    <div class="h-8 w-8 rounded-full bg-white/20 flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                        </svg>
                    </div>
                    <div class="text-sm">
                        <div class="font-semibold">{{ Auth::user()->name }}</div>
                        <div class="text-xs text-slate-300">Security</div>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="ml-3 px-3 py-1 text-xs bg-red-500/80 hover:bg-red-600 rounded transition-colors">
                            Logout
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </nav>

    <!-- Success/Error Message Alert -->
    @if(session('success'))
    <div id="successAlert" class="bg-emerald-50 border-l-4 border-emerald-500 px-6 py-4 shadow-sm">
        <div class="flex items-center justify-between">
            <div class="flex items-center">
                <svg class="h-5 w-5 text-emerald-500 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <p class="text-sm font-medium text-emerald-800">{{ session('success') }}</p>
            </div>
            <button onclick="document.getElementById('successAlert').remove()" class="text-emerald-500 hover:text-emerald-700">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
        </div>
    </div>
    @endif

    @if(session('error'))
    <div id="errorAlert" class="bg-red-50 border-l-4 border-red-500 px-6 py-4 shadow-sm">
        <div class="flex items-center justify-between">
            <div class="flex items-center">
                <svg class="h-5 w-5 text-red-500 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <p class="text-sm font-medium text-red-800">{{ session('error') }}</p>
            </div>
            <button onclick="document.getElementById('errorAlert').remove()" class="text-red-500 hover:text-red-700">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
        </div>
    </div>
    @endif

    <!-- Main Board Area -->
    <main class="w-full p-6">
        
        <!-- Stats Summary - 1 row x 6 kolom -->
        <div class="mb-4 grid grid-cols-6 gap-3">
            <div class="bg-violet-50 border border-violet-200 rounded-lg px-4 py-2">
                <div class="text-xs text-violet-600 font-medium">Total Tamu</div>
                <div class="text-2xl font-bold text-violet-700 total-guests-stat">{{ $totalGuestsAll }}</div>
            </div>
            <div class="bg-blue-50 border border-blue-200 rounded-lg px-4 py-2">
                <div class="text-xs text-blue-600 font-medium">Tamu Invoice</div>
                <div class="text-2xl font-bold text-blue-700 invoice-count-stat">{{ $invoiceVisitors->count() }}</div>
            </div>
            <div class="bg-orange-50 border border-orange-200 rounded-lg px-4 py-2">
                <div class="text-xs text-orange-600 font-medium">Tamu Umum</div>
                <div class="text-2xl font-bold text-orange-700 guest-count-stat">{{ $otherVisitors->count() }}</div>
            </div>
            <div class="bg-cyan-50 border border-cyan-200 rounded-lg px-4 py-2">
                <div class="text-xs text-cyan-600 font-medium">Total Orang</div>
                <div class="text-2xl font-bold text-cyan-700 total-person-stat">{{ $totalPersonAll }}</div>
            </div>
            <div class="bg-emerald-50 border border-emerald-200 rounded-lg px-4 py-2">
                <div class="text-xs text-emerald-600 font-medium">Sedang Berkunjung</div>
                <div class="text-2xl font-bold text-emerald-700 currently-inside-stat">{{ $currentlyInside }}</div>
            </div>
            <div class="bg-rose-50 border border-rose-200 rounded-lg px-4 py-2">
                <div class="text-xs text-rose-600 font-medium">Selesai Berkunjung</div>
                <div class="text-2xl font-bold text-rose-700 completed-stat">{{ $completedToday }}</div>
            </div>
        </div>

        <!-- Filter Date -->
        <div class="mb-6">
            <form action="{{ route('security.index') }}" method="GET" class="flex items-end space-x-4">
                <div class="w-auto">
                    <input type="date" name="date" id="date" value="{{ $today->format('Y-m-d') }}" onchange="this.form.submit()" 
                        class="block rounded border-slate-300 shadow-sm focus:border-[#364e4c] focus:ring focus:ring-[#364e4c] focus:ring-opacity-50 text-slate-700 bg-white">
                </div>
                <div class="pb-2">
                    <span class="text-lg font-medium text-slate-600">
                         Displaying: <span class="text-[#364e4c] font-bold">{{ $today->translatedFormat('l, d F Y') }}</span>
                    </span>
                </div>
            </form>
        </div>

        <!-- Data Table Board -->
        <div class="grid grid-cols-2 gap-6 mt-4">
            
            <!-- Left Column: Invoice Guests -->
            <div class="bg-white rounded-lg shadow-sm border border-slate-200 flex flex-col overflow-hidden">
                <div class="px-4 py-3 border-b border-slate-200 bg-slate-50 flex justify-between items-center shrink-0">
                    <h3 class="font-bold text-slate-700 flex items-center">
                        <span class="w-2 h-8 bg-indigo-500 rounded-sm mr-2"></span>
                        Invoice Delivery
                    </h3>
                    <span class="text-xs font-mono bg-white border border-slate-200 px-2 py-1 rounded text-slate-500 invoice-count-badge">{{ $invoiceVisitors->count() }} Guests</span>
                </div>
                
                <div class="overflow-y-auto h-[400px] p-0">
                    <table class="w-full text-left border-collapse">
                        <thead class="bg-white sticky top-0 z-10 shadow-sm">
                            <tr class="text-slate-500 text-xs uppercase tracking-wider border-b border-slate-200">
                                <th class="p-4 font-semibold w-24 text-center bg-slate-50/90 backdrop-blur">Time</th>
                                <th class="p-4 font-semibold bg-slate-50/90 backdrop-blur">Visitor</th>
                                <th class="p-4 font-semibold w-28 text-center bg-slate-50/90 backdrop-blur">IN</th>
                                <th class="p-4 font-semibold w-28 text-center bg-slate-50/90 backdrop-blur">OUT</th> 
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm invoice-table-body">
                            @forelse($invoiceVisitors as $visitor)
                            <tr class="hover:bg-slate-50 transition-colors duration-150">
                                <td class="p-4 text-center font-mono text-slate-600 font-bold border-b border-slate-100">
                                    {{ $visitor->time ? \Carbon\Carbon::parse($visitor->time)->format('H:i') : '--:--' }}
                                </td>
                                <td class="p-4">
                                    <div class="flex items-center">
                                        <div>
                                            <div class="font-bold text-slate-800">{{ $visitor->ticket && $visitor->ticket->user ? $visitor->ticket->user->name : '-' }}</div>
                                            <div class="text-xs text-slate-600">{{ $visitor->ticket && $visitor->ticket->company ? $visitor->ticket->company->name : ($visitor->company ?? '-') }}</div>
                                            <div class="text-[10px] text-slate-400 font-mono mt-0.5">#INV-{{ str_pad($visitor->id, 5, '0', STR_PAD_LEFT) }}@if($visitor->ticket) / Ticket #{{ $visitor->ticket->id }}@endif</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="p-3 text-center border-b border-slate-100">
                                    @if($visitor->check_in)
                                        <div class="text-xs font-mono font-semibold text-emerald-700">
                                            {{ \Carbon\Carbon::parse($visitor->check_in)->format('H:i') }}
                                        </div>
                                    @else
                                        <form action="{{ route('security.tap-in-invoice', $visitor->id) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" class="px-3 py-1.5 bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-medium rounded transition-colors shadow-sm">
                                                Tap In
                                            </button>
                                        </form>
                                    @endif
                                </td>
                                <td class="p-3 text-center border-b border-slate-100">
                                    @if($visitor->check_out)
                                        <div class="text-xs font-mono font-semibold text-rose-700">
                                            {{ \Carbon\Carbon::parse($visitor->check_out)->format('H:i') }}
                                        </div>
                                    @elseif($visitor->check_in)
                                        <form action="{{ route('security.tap-out-invoice', $visitor->id) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" class="px-3 py-1.5 bg-rose-500 hover:bg-rose-600 text-white text-xs font-medium rounded transition-colors shadow-sm">
                                                Tap Out
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-slate-400 text-xs font-mono">--:--</span>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="p-8 text-center text-slate-400">
                                    No invoice deliveries scheduled.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Right Column: General Guests -->
            <div class="bg-white rounded-lg shadow-sm border border-slate-200 flex flex-col overflow-hidden">
                <div class="px-4 py-3 border-b border-slate-200 bg-slate-50 flex justify-between items-center shrink-0">
                    <h3 class="font-bold text-slate-700 flex items-center">
                        <span class="w-2 h-8 bg-amber-500 rounded-sm mr-2"></span>
                        General Guests
                    </h3>
                    <span class="text-xs font-mono bg-white border border-slate-200 px-2 py-1 rounded text-slate-500 guest-count-badge">{{ $otherVisitors->count() }} Guests</span>
                </div>

                <div class="overflow-y-auto h-[400px] p-0">
                    <table class="w-full text-left border-collapse">
                        <thead class="bg-white sticky top-0 z-10 shadow-sm">
                            <tr class="text-slate-500 text-xs uppercase tracking-wider border-b border-slate-200">
                                <th class="p-4 font-semibold w-24 text-center bg-slate-50/90 backdrop-blur">Time</th>
                                <th class="p-2 font-semibold bg-slate-50/90 backdrop-blur">Register</th>
                                <th class="p-4 font-semibold bg-slate-50/90 backdrop-blur">Visitor</th>
                                <th class="p-4 font-semibold w-28 text-center bg-slate-50/90 backdrop-blur">IN</th>
                                <th class="p-4 font-semibold w-28 text-center bg-slate-50/90 backdrop-blur">OUT</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm guest-table-body">
                            @forelse($otherVisitors as $visitor)
                            <tr class="hover:bg-slate-50 transition-colors duration-150">
                                <td class="p-4 text-center font-mono text-slate-600 font-bold border-b border-slate-100">
                                    {{ \Carbon\Carbon::parse($visitor->time)->format('H:i') }}
                                </td>
                                <td class="p-2">
                                    <div class="flex items-center">
                                        <div>
                                            <div class="font-bold text-slate-800">{{ $visitor->karyawan->nama ?? 'N/A' }}</div>
                                            <div class="text-xs text-slate-600">{{ $visitor->karyawan->department->name ?? '-' }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="p-4">
                                    <div class="flex items-center">
                                        <div>
                                            <div class="font-bold text-slate-800">{{ $visitor->company }}</div>
                                            <div class="text-xs text-slate-600">{{ $visitor->total_person }} {{ $visitor->total_person > 1 ? 'orang' : 'orang' }} </div>
                                            <div class="text-xs text-slate-600">{{ $visitor->purpose }} </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="p-3 text-center border-b border-slate-100">
                                    @if($visitor->check_in)
                                        <div class="text-xs font-mono font-semibold text-emerald-700">
                                            {{ \Carbon\Carbon::parse($visitor->check_in)->format('H:i') }}
                                        </div>
                                    @else
                                        <form action="{{ route('security.tap-in', $visitor->id) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" class="px-2 py-1 bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-medium rounded transition-colors shadow-sm">
                                                Tap In
                                            </button>
                                        </form>
                                    @endif
                                </td>
                                <td class="p-3 text-center border-b border-slate-100">
                                    @if($visitor->check_out)
                                        <div class="text-xs font-mono font-semibold text-rose-700">
                                            {{ \Carbon\Carbon::parse($visitor->check_out)->format('H:i') }}
                                        </div>
                                    @elseif($visitor->check_in)
                                        <form action="{{ route('security.tap-out', $visitor->id) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" class="px-2 py-1 bg-rose-500 hover:bg-rose-600 text-white text-xs font-medium rounded transition-colors shadow-sm">
                                                Tap Out
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-slate-400 text-xs font-mono">--:--</span>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="p-8 text-center text-slate-400">
                                    No general guests scheduled.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <script>
        // Simple realtime clock
        function updateClock() {
            const now = new Date();
            const hours = String(now.getHours()).padStart(2, '0');
            const minutes = String(now.getMinutes()).padStart(2, '0');
            const seconds = String(now.getSeconds()).padStart(2, '0');
            const clock = document.getElementById('clock');
            if(clock) clock.textContent = `${hours}:${minutes}:${seconds}`;
        }
        setInterval(updateClock, 1000);
        updateClock(); // Initial call
        
        // Auto-dismiss alerts after 5 seconds
        setTimeout(() => {
            const successAlert = document.getElementById('successAlert');
            const errorAlert = document.getElementById('errorAlert');
            if(successAlert) successAlert.remove();
            if(errorAlert) errorAlert.remove();
        }, 3000);
        
        // Auto-refresh data every 5 seconds
        let currentDate = '{{ $today->format("Y-m-d") }}';
        
        function fetchLatestData() {
            fetch(`/security/api/data?date=${currentDate}`)
                .then(response => response.json())
                .then(data => {
                    updateInvoiceTable(data.invoiceVisitors, data.invoiceCount);
                    updateGuestTable(data.otherVisitors, data.guestCount);
                    updateStats(data);
                })
                .catch(error => console.error('Error fetching data:', error));
        }
        
        function updateStats(data) {
            // Update all stat cards
            const invoiceCountStat = document.querySelector('.invoice-count-stat');
            const guestCountStat = document.querySelector('.guest-count-stat');
            const totalGuestsStat = document.querySelector('.total-guests-stat');
            const totalPersonStat = document.querySelector('.total-person-stat');
            const currentlyInsideStat = document.querySelector('.currently-inside-stat');
            const completedStat = document.querySelector('.completed-stat');
            
            if (invoiceCountStat) invoiceCountStat.textContent = data.invoiceCount;
            if (guestCountStat) guestCountStat.textContent = data.guestCount;
            if (totalGuestsStat) totalGuestsStat.textContent = data.totalGuestsAll;
            if (totalPersonStat) totalPersonStat.textContent = data.totalPersonAll;
            if (currentlyInsideStat) currentlyInsideStat.textContent = data.currentlyInside;
            if (completedStat) completedStat.textContent = data.completedToday;
        }
        
        function updateInvoiceTable(visitors, count) {
            const tbody = document.querySelector('.invoice-table-body');
            const countBadge = document.querySelector('.invoice-count-badge');
            
            if (countBadge) countBadge.textContent = `${count} Guests`;
            
            if (visitors.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="4" class="p-8 text-center text-slate-400">
                            No invoice deliveries scheduled.
                        </td>
                    </tr>
                `;
                return;
            }
            
            tbody.innerHTML = visitors.map(visitor => `
                <tr class="hover:bg-slate-50 transition-colors duration-150">
                    <td class="p-4 text-center font-mono text-slate-600 font-bold border-b border-slate-100">
                        ${visitor.planned_arrival_time}
                    </td>
                    <td class="p-4">
                        <div class="flex items-center">
                            <div>
                                <div class="font-bold text-slate-800">${visitor.company}</div>
                            </div>
                        </div>
                    </td>
                    <td class="p-3 text-center border-b border-slate-100">
                        ${visitor.check_in 
                            ? `<div class="text-xs font-mono font-semibold text-emerald-700">${visitor.check_in}</div>`
                            : `<form action="/security/tap-in-invoice/${visitor.id}" method="POST" class="inline">
                                @csrf
                                <button type="submit" class="px-3 py-1.5 bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-medium rounded transition-colors shadow-sm">
                                    Tap In
                                </button>
                            </form>`
                        }
                    </td>
                    <td class="p-3 text-center border-b border-slate-100">
                        ${visitor.check_out 
                            ? `<div class="text-xs font-mono font-semibold text-rose-700">${visitor.check_out}</div>`
                            : visitor.check_in 
                                ? `<form action="/security/tap-out-invoice/${visitor.id}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit" class="px-3 py-1.5 bg-rose-500 hover:bg-rose-600 text-white text-xs font-medium rounded transition-colors shadow-sm">
                                        Tap Out
                                    </button>
                                </form>`
                                : `<span class="text-slate-400 text-xs font-mono">--:--</span>`
                        }
                    </td>
                </tr>
            `).join('');
        }
        
        function updateGuestTable(visitors, count) {
            const tbody = document.querySelector('.guest-table-body');
            const countBadge = document.querySelector('.guest-count-badge');
            
            if (countBadge) countBadge.textContent = `${count} Guests`;
            
            if (visitors.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="5" class="p-8 text-center text-slate-400">
                            No general guests scheduled.
                        </td>
                    </tr>
                `;
                return;
            }
            
            tbody.innerHTML = visitors.map(visitor => `
                <tr class="hover:bg-slate-50 transition-colors duration-150">
                    <td class="p-4 text-center font-mono text-slate-600 font-bold border-b border-slate-100">
                        ${visitor.time}
                    </td>
                    <td class="p-2">
                        <div class="flex items-center">
                            <div>
                                <div class="font-bold text-slate-800">${visitor.karyawan_name}</div>
                                <div class="text-xs text-slate-600">${visitor.karyawan_department}</div>
                            </div>
                        </div>
                    </td>
                    <td class="p-4">
                        <div class="flex items-center">
                            <div>
                                <div class="font-bold text-slate-800">${visitor.company}</div>
                                <div class="text-xs text-slate-600">${visitor.total_person} orang</div>
                                <div class="text-xs text-slate-600">${visitor.purpose}</div>
                            </div>
                        </div>
                    </td>
                    <td class="p-3 text-center border-b border-slate-100">
                        ${visitor.check_in 
                            ? `<div class="text-xs font-mono font-semibold text-emerald-700">${visitor.check_in}</div>`
                            : `<form action="/security/tap-in/${visitor.id}" method="POST" class="inline">
                                @csrf
                                <button type="submit" class="px-3 py-1.5 bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-medium rounded transition-colors shadow-sm">
                                    Tap In
                                </button>
                            </form>`
                        }
                    </td>
                    <td class="p-3 text-center border-b border-slate-100">
                        ${visitor.check_out 
                            ? `<div class="text-xs font-mono font-semibold text-rose-700">${visitor.check_out}</div>`
                            : visitor.check_in 
                                ? `<form action="/security/tap-out/${visitor.id}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit" class="px-3 py-1.5 bg-rose-500 hover:bg-rose-600 text-white text-xs font-medium rounded transition-colors shadow-sm">
                                        Tap Out
                                    </button>
                                </form>`
                                : `<span class="text-slate-400 text-xs font-mono">--:--</span>`
                        }
                    </td>
                </tr>
            `).join('');
        }
        
        // Update current date when date input changes
        const dateInput = document.getElementById('date');
        if (dateInput) {
            dateInput.addEventListener('change', function() {
                currentDate = this.value;
            });
        }
        
        // Fetch data every 5 seconds
        setInterval(fetchLatestData, 3000);
    </script>

    <!-- Fixed Footer -->
    <footer class="fixed bottom-0 left-0 w-full bg-[#364e4c] text-white border-t border-slate-700 z-50 shadow-[0_-4px_6px_-1px_rgba(0,0,0,0.1)]">
        <div class="w-full px-6 py-3 flex justify-between items-center text-xs">
            <div class="opacity-75">
                © {{ date('Y') }} Security Dashboard | PT Sari Takagi Elok Produk
            </div>
            <div class="flex items-center space-x-4 opacity-75">
                <span>Logged in as: <span class="text-emerald-400 font-bold">{{ Auth::user()->name }}</span></span>
                <span>•</span>
                <span>Role: <span class="text-emerald-400 font-bold">Security</span></span>
            </div>
        </div>
    </footer>
    @livewireScriptConfig
</body>
</html>
