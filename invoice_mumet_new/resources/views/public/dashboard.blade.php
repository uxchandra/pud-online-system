<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Visitor Management Board</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    
    <!-- Select2 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    
    <!-- jQuery (required for Select2) -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <!-- Select2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    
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
    <nav class="bg-primary text-white shadow-md sticky top-0 z-50">
        <div class="w-full px-6 py-3 flex justify-between items-center relative">
            <div class="flex items-center space-x-4">
                <img src="{{ asset('images/logo.png') }}" alt="Logo" class="h-10 w-auto bg-white rounded p-1">
                <div>
                    <h1 class="text-lg font-bold tracking-wide uppercase">PT Sari Takagi Elok Produk</h1>
                    <p class="text-[10px] text-slate-200 uppercase tracking-widest">STEP Invoice System</p>
                </div>
            </div>

            <!-- Center Title -->
            <div class="absolute left-1/2 transform -translate-x-1/2 hidden lg:block">
                <h2 class="text-2xl font-bold tracking-widest text-slate-200 uppercase border-b-2 border-slate-400 pb-1">Guest List</h2>
            </div>
            
            <div class="flex items-center space-x-6">
                <!-- Clock Display (Optional JS required for realtime) -->
                <div class="hidden md:block text-right">
                    <div class="text-lg font-mono font-semibold" id="clock">
                        {{ now()->format('H:i:s') }}
                    </div>
                    <div class="text-xs text-slate-200">
                        {{ now()->format('l, d F Y') }}
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <!-- Success Message Alert -->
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

    <!-- Main Board Area -->
    <main class="w-full">
        
        <!-- Control Bar & Stats -->
        <div class="flex flex-col lg:flex-row justify-between items-start lg:items-end gap-4 sticky top-[64px] -mt-px z-40 bg-white/95 backdrop-blur-sm py-4 px-6 border-b border-slate-200 shadow-sm">
            
            <!-- Filter Date -->
            <form action="{{ route('guest-list') }}" method="GET" class="flex items-end space-x-4">
                <div class="flex-1">
                    <input type="date" name="date" id="date" value="{{ $today->format('Y-m-d') }}" onchange="this.form.submit()"
                        class="block w-full rounded border-slate-300 shadow-sm focus:border-primary focus:ring focus:ring-primary focus:ring-opacity-50 text-slate-700 bg-white">
                </div>
                <div class="pb-2">
                    <span class="text-lg font-medium text-slate-600">
                         Displaying: <span class="text-primary font-bold">{{ $today->translatedFormat('l, d F Y') }}</span>
                    </span>
                </div>
            </form>

            <!-- Action Buttons -->
            <div class="flex space-x-3">
                <a href="{{ route('login') }}" class="px-5 py-2.5 text-sm font-medium text-slate-600 bg-white border border-slate-300 rounded shadow-sm hover:bg-slate-50 transition-colors">
                    Login
                </a>
                <button onclick="openGuestModal()" type="button" class="bg-primary hover:bg-[#3d5c59] text-white px-5 py-2.5 rounded shadow-sm text-sm font-medium transition-colors">
                    + Guest Registration
                </button>
            </div>
        </div>

        <!-- Data Table Board -->
        <div class="grid grid-cols-2 gap-6 p-6 flex-1 overflow-hidden">
            
            <!-- Left Column: Invoice Guests -->
            <div class="bg-white rounded-lg shadow-sm border border-slate-200 flex flex-col h-full overflow-hidden">
                <div class="px-4 py-3 border-b border-slate-200 bg-slate-50 flex justify-between items-center shrink-0">
                    <h3 class="font-bold text-slate-700 flex items-center">
                        <span class="w-2 h-8 bg-indigo-500 rounded-sm mr-2"></span>
                        Invoice Delivery
                    </h3>
                    <span class="text-xs font-mono bg-white border border-slate-200 px-2 py-1 rounded text-slate-500 invoice-count-badge">{{ $invoiceVisitors->count() }} Guests</span>
                </div>
                
                <div class="overflow-y-auto flex-1 p-0">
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
                                            <div class="font-bold text-slate-800">{{ $visitor->ticket && $visitor->ticket->company ? $visitor->ticket->company->name : ($visitor->company ?? '-') }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="p-3 text-center border-b border-slate-100">
                                    @if($visitor->check_in)
                                        <div class="text-xs font-mono font-semibold text-emerald-700">
                                            {{ \Carbon\Carbon::parse($visitor->check_in)->format('H:i') }}
                                        </div>
                                    @else
                                        <span class="text-slate-400 text-xs font-mono">--:--</span>
                                    @endif
                                </td>
                                <td class="p-3 text-center border-b border-slate-100">
                                    @if($visitor->check_out)
                                        <div class="text-xs font-mono font-semibold text-rose-700">
                                            {{ \Carbon\Carbon::parse($visitor->check_out)->format('H:i') }}
                                        </div>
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
            <div class="bg-white rounded-lg shadow-sm border border-slate-200 flex flex-col h-full overflow-hidden">
                <div class="px-4 py-3 border-b border-slate-200 bg-slate-50 flex justify-between items-center shrink-0">
                    <h3 class="font-bold text-slate-700 flex items-center">
                        <span class="w-2 h-8 bg-amber-500 rounded-sm mr-2"></span>
                        General Guests
                    </h3>
                    <span class="text-xs font-mono bg-white border border-slate-200 px-2 py-1 rounded text-slate-500 guest-count-badge">{{ $otherVisitors->count() }} Guests</span>
                </div>

                <div class="overflow-y-auto flex-1 p-0">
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
                                        <span class="text-slate-400 text-xs font-mono">--:--</span>
                                    @endif
                                </td>
                                <td class="p-3 text-center border-b border-slate-100">
                                    @if($visitor->check_out)
                                        <div class="text-xs font-mono font-semibold text-rose-700">
                                            {{ \Carbon\Carbon::parse($visitor->check_out)->format('H:i') }}
                                        </div>
                                    @else
                                        <span class="text-slate-400 text-xs font-mono">--:--</span>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="p-8 text-center text-slate-400">
                                    No general guests scheduled.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        </div>
    </main>

    <!-- Guest Registration Modal -->
    <div id="guestModal" class="hidden fixed inset-0 bg-black/70 backdrop-blur-sm z-[100] flex items-center justify-center p-4" onclick="closeGuestModal()">
        <div class="bg-white rounded shadow-2xl w-full max-w-xl transform transition-all" onclick="event.stopPropagation()">
            <!-- Modal Header -->
            <div class="bg-primary text-white px-5 py-3 flex justify-between items-center">
                <h3 class="text-base font-semibold">Guest Registration Form</h3>
                <button onclick="closeGuestModal()" type="button" class="text-white hover:text-slate-300 text-2xl leading-none transition-colors">&times;</button>
            </div>
            
            <!-- Modal Body -->
            <form action="{{ route('guest.store') }}" method="POST" class="p-5">
                @csrf
                
                <!-- Registered By (Karyawan) -->
                <div class="mb-4">
                    <label for="register" class="block text-sm font-medium text-slate-700 mb-1.5">Registered By (Karyawan) <span class="text-red-500">*</span></label>
                    <select id="register" name="register" required class="w-full text-sm border border-slate-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary">
                        <option value="">-- Select Karyawan --</option>
                        @foreach($karyawans as $karyawan)
                        <option value="{{ $karyawan->id }}">{{ $karyawan->nik }} - {{ $karyawan->nama }}</option>
                        @endforeach
                    </select>
                </div>
                
                <!-- Date & Time -->
                <div class="grid grid-cols-2 gap-3 mb-4">
                    <div>
                        <label for="date" class="block text-sm font-medium text-slate-700 mb-1.5">Date <span class="text-red-500">*</span></label>
                        <input type="date" id="date" name="date" value="{{ date('Y-m-d') }}" required class="w-full text-sm border border-slate-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary">
                    </div>
                    <div>
                        <label for="time" class="block text-sm font-medium text-slate-700 mb-1.5">Time <span class="text-red-500">*</span></label>
                        <input type="time" id="time" name="time" value="{{ date('H:i') }}" required class="w-full text-sm border border-slate-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary">
                    </div>
                </div>
                
                <!-- Company -->
                <div class="mb-4">
                    <label for="company" class="block text-sm font-medium text-slate-700 mb-1.5">Company <span class="text-red-500">*</span></label>
                    <input type="text" id="company" name="company" required class="w-full text-sm border border-slate-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary" placeholder="Enter company name">
                </div>
                
                <!-- Total Person -->
                <div class="mb-4">
                    <label for="total_person" class="block text-sm font-medium text-slate-700 mb-1.5">Total Person <span class="text-red-500">*</span></label>
                    <input type="number" id="total_person" name="total_person" value="1" min="1" required class="w-full text-sm border border-slate-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary">
                </div>
                
                <!-- Purpose -->
                <div class="mb-4">
                    <label for="purpose" class="block text-sm font-medium text-slate-700 mb-1.5">Purpose <span class="text-red-500">*</span></label>
                    <textarea id="purpose" name="purpose" rows="3" required class="w-full text-sm border border-slate-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary resize-none" placeholder="Describe the purpose of visit"></textarea>
                </div>
                
                <!-- Genba -->
                <div class="mb-5">
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Genba <span class="text-red-500">*</span></label>
                    <div class="flex space-x-6">
                        <label class="flex items-center cursor-pointer">
                            <input type="radio" name="genba" value="yes" required class="mr-2 text-primary focus:ring-primary w-4 h-4">
                            <span class="text-sm text-slate-700">Yes</span>
                        </label>
                        <label class="flex items-center cursor-pointer">
                            <input type="radio" name="genba" value="no" checked required class="mr-2 text-primary focus:ring-primary w-4 h-4">
                            <span class="text-sm text-slate-700">No</span>
                        </label>
                    </div>
                </div>
                
                <!-- Submit Buttons -->
                <div class="flex justify-end space-x-3 pt-4 border-t border-slate-200">
                    <button type="button" onclick="closeGuestModal()" class="px-4 py-2 text-sm font-medium text-slate-700 bg-white border border-slate-300 rounded hover:bg-slate-50 transition-colors">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-2 text-sm font-medium bg-primary hover:bg-[#3d5c59] text-white rounded transition-colors">
                        Register Guest
                    </button>
                </div>
            </form>
        </div>
    </div>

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
        
        // Modal functions
        function openGuestModal() {
            document.getElementById('guestModal').classList.remove('hidden');
            // Initialize Select2 when modal opens
            $('#register').select2({
                placeholder: '-- Select Karyawan --',
                allowClear: true,
                width: '100%'
            });
        }
        
        function closeGuestModal() {
            document.getElementById('guestModal').classList.add('hidden');
            // Destroy Select2 instance
            $('#register').select2('destroy');
        }
        
        // Close modal when clicking outside
        document.getElementById('guestModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeGuestModal();
            }
        });

        // Auto-refresh data every 5 seconds
        let currentDate = '{{ $today->format("Y-m-d") }}';
        
        function fetchLatestData() {
            fetch(`/api/dashboard-data?date=${currentDate}`)
                .then(response => response.json())
                .then(data => {
                    updateInvoiceTable(data.invoiceVisitors, data.invoiceCount);
                    updateGuestTable(data.otherVisitors, data.guestCount);
                })
                .catch(error => console.error('Error fetching data:', error));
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
                            : `<span class="text-slate-400 text-xs font-mono">--:--</span>`
                        }
                    </td>
                    <td class="p-3 text-center border-b border-slate-100">
                        ${visitor.check_out 
                            ? `<div class="text-xs font-mono font-semibold text-rose-700">${visitor.check_out}</div>`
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
                            : `<span class="text-slate-400 text-xs font-mono">--:--</span>`
                        }
                    </td>
                    <td class="p-3 text-center border-b border-slate-100">
                        ${visitor.check_out 
                            ? `<div class="text-xs font-mono font-semibold text-rose-700">${visitor.check_out}</div>`
                            : `<span class="text-slate-400 text-xs font-mono">--:--</span>`
                        }
                    </td>
                </tr>
            `).join('');
        }
        
        // Update current date when date input changes
        document.getElementById('date').addEventListener('change', function() {
            currentDate = this.value;
        });
        
        // Fetch data every 5 seconds
        setInterval(fetchLatestData, 3000);
        
        // Auto-dismiss success alert after 5 seconds
        const successAlert = document.getElementById('successAlert');
        if (successAlert) {
            setTimeout(() => {
                successAlert.remove();
            }, 3000);
        }
    </script>

    <!-- Fixed Footer -->
    <footer class="fixed bottom-0 left-0 w-full bg-primary text-white border-t border-slate-700 z-50 shadow-[0_-4px_6px_-1px_rgba(0,0,0,0.1)]">
        <div class="w-full px-6 py-3 flex justify-between items-center text-xs">
            <div class="opacity-75">
                © {{ date('Y') }} STEP Invoice System | PT Sari Takagi Elok Produk
            </div>
            <div class="flex items-center space-x-4 opacity-75">
                <span>System Status: <span class="text-emerald-400 font-bold">Online</span></span>
                <span>•</span>
                <span>Support: IT Dept </span>
            </div>
        </div>
    </footer>
    @livewireScriptConfig
</body>
</html>