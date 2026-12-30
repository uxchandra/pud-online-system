<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Tickets & Invoices') }}
        </h2>
    </x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col min-h-[calc(100vh-250px)]"
         x-data="{
             modalOpen: false, modalLoading: false, modalHtml: '',
             receive: {
                 open: @js($errors->receive->any()),
                 action: @js(old('receive_action', '')),
                 number: @js(old('receive_number', '')),
                 at: @js(old('received_at', '')),
                 by: @js(old('received_by', '')),
             },
         }"
         @open-receive.window="receive = { open: true, ...$event.detail }"
         @keydown.escape.window="modalOpen = false; receive.open = false">
        <!-- Filters -->
        <div class="bg-white rounded-lg shadow p-6 mb-6 shrink-0">
            <div id="ticketFilters" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                    <select id="filterStatus" class="w-full border-gray-300 rounded-md shadow-sm text-sm">
                        <option value="">Semua Status</option>
                        <option value="submitted" {{ request('status') == 'submitted' ? 'selected' : '' }}>Submitted</option>
                        <option value="received" {{ request('status') == 'received' ? 'selected' : '' }}>Received</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Rencana Kirim</label>
                    <input type="date" id="filterDeliveryDate" value="{{ request('delivery_date') }}" class="w-full border-gray-300 rounded-md shadow-sm text-sm">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Cari</label>
                    <div class="flex gap-2">
                        <div class="relative flex-1">
                            <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z" />
                            </svg>
                            <input type="text" id="filterSearch" value="{{ request('search') }}" placeholder="No Tiket / Supplier..."
                                class="pl-9 pr-3 py-2 border-gray-300 rounded-md shadow-sm text-sm w-full focus:border-[#364e4c] focus:ring focus:ring-[#364e4c] focus:ring-opacity-20">
                        </div>
                        <a href="{{ route('admin.tickets.index') }}"
                            class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50 text-sm whitespace-nowrap">
                            Reset
                        </a>
                    </div>
                </div>

                {{-- Export disembunyikan sementara, kode tetap disimpan untuk diaktifkan kembali nanti --}}
                {{--
                @if(Route::has('admin.dashboard.export'))
                <a href="{{ route('admin.dashboard.export', request()->query()) }}"
                    class="px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700 text-sm">
                    Export
                </a>
                @endif
                --}}
            </div>
        </div>

        <!-- Tickets Table -->
        <div class="flex-1 flex flex-col">
            <div class="pb-4 flex justify-between items-center shrink-0">
                <h3 class="text-lg font-semibold text-slate-900">Daftar Tiket</h3>
            </div>

            <div id="ticketsResults" class="contents">
                @include('admin.tickets.table', ['tickets' => $tickets])
            </div>
        </div>

        <!-- Detail Modal -->
        <div x-show="modalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto">
            <div class="flex items-center justify-center min-h-screen px-4 py-8">
                <div class="fixed inset-0 bg-black/50" @click="modalOpen = false"></div>
                <div class="relative bg-white rounded-lg shadow-xl max-w-4xl w-full max-h-[85vh] flex flex-col">
                    <div class="flex justify-between items-center px-6 py-4 border-b border-slate-200 shrink-0">
                        <h3 class="text-lg font-semibold text-slate-900">Detail Tiket</h3>
                        <button type="button" @click="modalOpen = false" class="text-slate-400 hover:text-slate-600">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                    <div class="p-6 overflow-y-auto">
                        <div x-show="modalLoading" class="text-center py-8 text-slate-500 text-sm">Memuat...</div>
                        <div x-show="!modalLoading" x-html="modalHtml"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Set Tanggal Terima (manual) -->
        <div x-show="receive.open" x-cloak class="fixed inset-0 z-50 overflow-y-auto">
            <div class="flex items-center justify-center min-h-screen px-4 py-8">
                <div class="fixed inset-0 bg-black/50" @click="receive.open = false"></div>
                <form method="POST" :action="receive.action" class="relative bg-white rounded-lg shadow-xl max-w-md w-full p-6">
                    @csrf
                    @method('PUT')
                    {{-- Dikirim balik lewat old() supaya modal bisa dibuka lagi kalau validasi gagal --}}
                    <input type="hidden" name="receive_action" :value="receive.action">
                    <input type="hidden" name="receive_number" :value="receive.number">

                    <h3 class="text-lg font-semibold text-slate-900">Set Tanggal Terima</h3>
                    <p class="mt-1 mb-4 text-sm text-gray-500">
                        Tiket <b x-text="receive.number"></b> &mdash; untuk tiket yang diterima dengan catatan manual (tidak lewat scan).
                        Status tiket akan menjadi <b>Received</b>.
                    </p>

                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Tanggal &amp; Jam Terima <span class="text-red-500">*</span></label>
                            <input type="text" name="received_at" placeholder="dd/mm/yyyy hh:mm" inputmode="numeric" autocomplete="off" required
                                   :value="receive.at" @input="receive.at = $el.value = maskTanggalJam($el.value)"
                                   class="w-full border-gray-300 rounded-md shadow-sm text-sm focus:border-[#364e4c] focus:ring focus:ring-[#364e4c] focus:ring-opacity-20 @error('received_at', 'receive') border-red-500 @enderror">
                            @error('received_at', 'receive') <p class="mt-1 text-sm text-red-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Diterima Oleh <span class="text-red-500">*</span></label>
                            <input type="text" name="received_by" required
                                   :value="receive.by" @input="receive.by = $el.value"
                                   class="w-full border-gray-300 rounded-md shadow-sm text-sm focus:border-[#364e4c] focus:ring focus:ring-[#364e4c] focus:ring-opacity-20 @error('received_by', 'receive') border-red-500 @enderror">
                            @error('received_by', 'receive') <p class="mt-1 text-sm text-red-500">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="mt-6 flex justify-end gap-3">
                        <button type="button" @click="receive.open = false" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-md font-medium text-sm">Batal</button>
                        <button type="submit" class="bg-[#364e4c] hover:bg-[#2f4240] text-white px-4 py-2 rounded-md font-medium text-sm">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        // Ketik angka saja -> otomatis jadi dd/mm/yyyy hh:mm (mis. 251020260930 -> 25/10/2026 09:30)
        window.maskTanggalJam = function (value) {
            const d = value.replace(/\D/g, '').slice(0, 12);
            const sep = { 2: '/', 4: '/', 8: ' ', 10: ':' };
            let out = '';
            for (let i = 0; i < d.length; i++) {
                if (sep[i]) out += sep[i];
                out += d[i];
            }
            return out;
        };

        (function() {
            const resultsContainer = document.getElementById('ticketsResults');
            const baseUrl = '{{ route('admin.tickets.index') }}';
            const searchInput = document.getElementById('filterSearch');
            const statusSelect = document.getElementById('filterStatus');
            const deliveryDate = document.getElementById('filterDeliveryDate');
            let debounceTimer = null;

            function buildUrl() {
                const params = new URLSearchParams();
                if (searchInput.value) params.set('search', searchInput.value);
                if (statusSelect.value) params.set('status', statusSelect.value);
                if (deliveryDate.value) params.set('delivery_date', deliveryDate.value);
                const qs = params.toString();
                return baseUrl + (qs ? '?' + qs : '');
            }

            function loadResults(url) {
                fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                    .then(res => res.text())
                    .then(html => {
                        resultsContainer.innerHTML = html;
                        window.Alpine.initTree(resultsContainer);
                        window.history.replaceState({}, '', url);
                    });
            }

            searchInput.addEventListener('input', function() {
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(() => loadResults(buildUrl()), 350);
            });

            [statusSelect, deliveryDate].forEach(el => {
                el.addEventListener('change', () => loadResults(buildUrl()));
            });

            resultsContainer.addEventListener('click', function(e) {
                // Hanya link pagination (punya ?page=), biar aksi lain tetap normal.
                const link = e.target.closest('a[href]');
                if (!link || !/[?&]page=/.test(link.href)) return;
                e.preventDefault();
                loadResults(link.href);
            });
        })();
    </script>
    @endpush
</x-app-layout>
