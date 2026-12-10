<x-reception-layout>
    <div class="w-full px-6 lg:px-10">
        <!-- Statistics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100 hover:shadow-md transition-shadow duration-200">
                <div class="flex items-center">
                    <div class="flex-shrink-0 rounded-xl p-3" style="background: var(--primary-100);">
                        <svg class="h-8 w-8" style="color: var(--primary);" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                    </div>
                    <div class="ml-5">
                        <p class="text-sm font-medium text-gray-500 uppercase tracking-wide">Tiket Hari Ini</p>
                        <p class="text-3xl font-bold mt-1" style="color: var(--primary);">{{ $stats['today_tickets'] }}</p>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100 hover:shadow-md transition-shadow duration-200">
                <div class="flex items-center">
                    <div class="flex-shrink-0 rounded-xl p-3 bg-emerald-100">
                        <svg class="h-8 w-8 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <div class="ml-5">
                        <p class="text-sm font-medium text-gray-500 uppercase tracking-wide">Sudah Diterima</p>
                        <p class="text-3xl font-bold text-emerald-600 mt-1">{{ $stats['today_received'] }}</p>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100 hover:shadow-md transition-shadow duration-200">
                <div class="flex items-center">
                    <div class="flex-shrink-0 rounded-xl p-3 bg-amber-100">
                        <svg class="h-8 w-8 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <div class="ml-5">
                        <p class="text-sm font-medium text-gray-500 uppercase tracking-wide">Pending</p>
                        <p class="text-3xl font-bold text-amber-600 mt-1">{{ $stats['today_pending'] }}</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Scan Form -->
        <div class="bg-white rounded-xl shadow-sm p-8 border border-gray-100">
            <div class="text-center mb-8">
                <div class="inline-flex items-center justify-center w-16 h-16 rounded-full mb-4" style="background: var(--primary-100);">
                    <svg class="w-8 h-8" style="color: var(--primary);" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/>
                    </svg>
                </div>
                <h2 class="text-2xl font-bold text-gray-900 mb-1">Scan QR Code Tiket</h2>
                <p class="text-gray-500 text-sm">Scan QR code atau masukkan nomor tiket secara manual</p>
            </div>

            <form action="{{ route('reception.scan') }}" method="POST" id="scanForm">
                @csrf
                <div class="max-w-2xl mx-auto">
                    <div class="mb-6">
                        <label for="ticket_number" class="block text-sm font-semibold text-gray-700 mb-2 uppercase tracking-wide">
                            Nomor Tiket
                        </label>
                        <input type="text"
                               name="ticket_number"
                               id="ticket_number"
                               autofocus
                               autocomplete="off"
                               placeholder="Contoh: TKT-20231201-0001"
                               class="w-full text-center text-2xl font-mono px-4 py-4 border-2 border-gray-200 rounded-xl focus:ring-4 focus:outline-none shadow-sm transition-all duration-200"
                               style="--tw-ring-color: rgba(48, 68, 66, 0.2); border-color: #e5e7eb;"
                               onfocus="this.style.borderColor='var(--primary)'"
                               onblur="this.style.borderColor='#e5e7eb'"
                               required>
                        <p class="mt-2 text-xs text-gray-400 text-center tracking-wide">
                            Format: TKT-YYYYMMDD-XXXX (18 karakter)
                        </p>
                    </div>

                    <button type="submit"
                            class="w-full text-white py-4 px-6 rounded-xl text-lg font-bold shadow-lg hover:shadow-xl transition-all duration-200 transform hover:scale-[1.02] active:scale-[0.98] flex items-center justify-center space-x-2"
                            style="background: var(--primary);"
                            onmouseover="this.style.background='var(--primary-light)'"
                            onmouseout="this.style.background='var(--primary)'">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                        </svg>
                        <span>Proses Tiket</span>
                    </button>
                </div>
            </form>

            <!-- Instructions -->
            <div class="mt-8 p-5 rounded-xl border border-gray-100" style="background: var(--primary-50);">
                <h4 class="font-semibold text-sm mb-3 flex items-center" style="color: var(--primary);">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    Petunjuk Penggunaan
                </h4>
                <ol class="list-decimal list-inside text-sm space-y-1.5" style="color: var(--primary-light);">
                    <li>Arahkan scanner barcode ke QR Code pada tiket</li>
                    <li>Nomor tiket akan otomatis terisi</li>
                    <li>Atau ketik manual nomor tiket (18 karakter)</li>
                    <li>Klik "Proses Tiket" atau tekan Enter</li>
                    <li>Periksa detail invoice dan konfirmasi penerimaan</li>
                </ol>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        const ticketInput = document.getElementById('ticket_number');
        const form        = document.getElementById('scanForm');
        const submitBtn   = form.querySelector('button[type="submit"]');
        const TICKET_RE   = /TKT-\d{8}-\d{4}/;   // pola nomor tiket yang sah

        let settleTimer = null;
        let locked      = false;   // kunci sekali-jalan: cegah proses & submit ganda

        function processScan() {
            if (locked) return;

            const raw   = ticketInput.value.toUpperCase().replace(/\s+/g, '');
            const match = raw.match(TICKET_RE);
            if (!match) return;   // belum ada kode valid -> tunggu input berikutnya

            // Ambil HANYA kode pertama yang valid. Kalau barcode ke-scan dobel
            // ("TKT-...-0001TKT-...-0001") tetap dinormalkan jadi satu kode benar.
            ticketInput.value = match[0];

            locked = true;
            submitBtn.disabled = true;
            form.submit();
        }

        // Scanner "mengetik" seluruh string dalam satu burst lalu kirim Enter.
        // Kita tunggu 250ms sampai input berhenti berubah baru diproses, sehingga
        // scan dobel yang datang beruntun tergabung dulu lalu dibersihkan regex.
        ticketInput.addEventListener('input', function() {
            if (locked) { ticketInput.value = ''; return; }
            clearTimeout(settleTimer);
            settleTimer = setTimeout(processScan, 250);
        });

        // Enter dari scanner / user: jangan submit mentah, lewat normalisasi dulu.
        form.addEventListener('submit', function(e) {
            if (!locked) {
                e.preventDefault();
                clearTimeout(settleTimer);
                processScan();
            }
        });

        window.addEventListener('load', function() {
            ticketInput.focus();
        });

        setInterval(function() {
            if (!locked && document.activeElement !== ticketInput) {
                ticketInput.focus();
            }
        }, 3000);
    </script>
    @endpush
</x-reception-layout>