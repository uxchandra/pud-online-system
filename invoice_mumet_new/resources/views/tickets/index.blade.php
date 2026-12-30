<x-app-layout>
    <!-- Floating Action Button -->
    <a href="{{ route('tickets.create') }}"
       class="fixed bottom-24 right-6 sm:bottom-6 z-40 flex items-center gap-2 pl-4 pr-5 py-3.5 bg-[#2f4240] text-white font-semibold rounded-full shadow-xl hover:bg-[#364e4c] active:scale-95 active:bg-[#263533] transition-all duration-200 hover:shadow-[#2f4240]/40 hover:shadow-2xl group">
        <span class="flex items-center justify-center w-6 h-6 bg-white/20 rounded-full group-hover:bg-white/30 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path>
            </svg>
        </span>
        <span class="text-sm">Buat Tiket</span>
    </a>

    <div class="py-4" x-data="{ selectedTicket: null }">
        <div class="mx-auto px-4">

            @if($tickets->isEmpty())
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-12 text-center">
                    <div class="w-20 h-20 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <svg class="w-10 h-10 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 mb-2">Belum Ada Tiket</h3>
                    <p class="text-gray-600 mb-8 max-w-md mx-auto">Mulai dengan membuat tiket pengiriman invoice pertama Anda untuk mengirimkan dokumen ke perusahaan</p>
                    <a href="{{ route('tickets.create') }}" class="inline-flex items-center px-6 py-3 bg-[#364e4c] text-white rounded-lg hover:bg-[#2f4240] transition-all duration-200 shadow-md hover:shadow-lg">
                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                        </svg>
                        Buat Tiket Sekarang
                    </a>
                </div>
            @else
                <div>

                    <!-- Mobile Card View (visible only on mobile) -->
                    <div class="block md:hidden space-y-3">
                        @foreach($tickets as $ticket)
                        <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden p-4">
                            <!-- Card Header -->
                            <div class="flex items-start justify-between mb-3">
                                <div class="flex items-center min-w-0">
                                    <div class="w-8 h-8 bg-[#364e4c]/10 rounded-lg flex items-center justify-center mr-2.5 flex-shrink-0">
                                        <svg class="w-4 h-4 text-[#364e4c]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path>
                                        </svg>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-sm font-bold text-[#364e4c] truncate">{{ $ticket->ticket_number }}</p>
                                    </div>
                                </div>
                                @if($ticket->status === 'draft')
                                    <span class="inline-flex items-center px-2.5 py-1 text-xs font-bold rounded-full bg-gray-100 text-gray-700 border border-gray-200 flex-shrink-0 ml-2">
                                        <span class="w-1.5 h-1.5 bg-gray-400 rounded-full mr-1.5"></span>Draft
                                    </span>
                                @elseif($ticket->status === 'submitted')
                                    <span class="inline-flex items-center px-2.5 py-1 text-xs font-bold rounded-full bg-yellow-100 text-yellow-700 border border-yellow-200 flex-shrink-0 ml-2">
                                        <span class="w-1.5 h-1.5 bg-yellow-500 rounded-full mr-1.5 animate-pulse"></span>Submitted
                                    </span>
                                @elseif($ticket->status === 'received')
                                    <span class="inline-flex items-center px-2.5 py-1 text-xs font-bold rounded-full bg-emerald-100 text-emerald-700 border border-emerald-200 flex-shrink-0 ml-2">
                                        <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full mr-1.5"></span>Received
                                    </span>
                                @endif
                            </div>

                            <!-- Card Info Grid -->
                            <div class="grid grid-cols-2 gap-2 mb-3">
                                <div class="bg-gray-50 rounded-lg p-2.5">
                                    <p class="text-xs text-gray-500">Rencana Kirim</p>
                                    <p class="text-sm font-medium text-gray-900 mt-0.5">{{ $ticket->planned_delivery_date?->format('d/m/Y') ?? '-' }}</p>
                                </div>
                                <div class="bg-gray-50 rounded-lg p-2.5">
                                    <p class="text-xs text-gray-500">Invoice</p>
                                    <p class="text-sm font-semibold text-gray-900 mt-0.5">{{ $ticket->invoice_count }} invoice</p>
                                </div>
                                <div class="bg-gray-50 rounded-lg p-2.5 col-span-2">
                                    <p class="text-xs text-gray-500">Total Amount</p>
                                    <p class="text-sm font-bold text-[#364e4c] mt-0.5">Rp {{ number_format($ticket->total_amount, 0, ',', '.') }}</p>
                                </div>
                            </div>

                            <!-- Card Actions -->
                            <div class="flex gap-2">
                                @unless($ticket->isDraft())
                                <button @click="selectedTicket = {{ $ticket->id }}"
                                    class="flex-1 py-2 px-3 bg-[#364e4c] text-white text-sm font-medium rounded-lg hover:bg-[#2f4240] transition-colors flex items-center justify-center gap-1.5">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                    </svg>
                                    Detail
                                </button>
                                @endunless
                                @if($ticket->status !== 'received')
                                <a href="{{ route('tickets.edit', $ticket) }}"
                                    class="flex-1 py-2 px-3 bg-amber-600 text-white text-sm font-medium rounded-lg hover:bg-amber-700 transition-colors flex items-center justify-center gap-1.5">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                    </svg>
                                    Edit
                                </a>
                                @endif
                                @if($ticket->status === 'submitted' || $ticket->status === 'received')
                                <a href="{{ route('tickets.download', $ticket) }}"
                                    class="flex-1 py-2 px-3 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition-colors flex items-center justify-center gap-1.5">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                                    </svg>
                                    Download
                                </a>
                                @endif
                                @if($ticket->isDraft() || $ticket->status === 'submitted')
                                <form action="{{ route('tickets.destroy', $ticket) }}" method="POST" class="flex-1" onsubmit="return confirm('Hapus tiket {{ $ticket->ticket_number }}? Tindakan ini tidak bisa dibatalkan.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="w-full h-full py-2 px-3 bg-red-600 text-white text-sm font-medium rounded-lg hover:bg-red-700 transition-colors flex items-center justify-center gap-1.5">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                        </svg>
                                        Hapus
                                    </button>
                                </form>
                                @endif
                            </div>
                        </div>
                        @endforeach
                    </div>

                    <!-- Desktop Table View (visible only on md+) -->
                    <div class="hidden md:block">
                        <x-table>
                            <x-slot name="head">
                                <tr>
                                    <x-table.th class="w-10 text-center">#</x-table.th>
                                    <x-table.th>No Tiket</x-table.th>
                                    <x-table.th>Rencana Kirim</x-table.th>
                                    <x-table.th class="text-center">Invoice</x-table.th>
                                    <x-table.th class="text-right">Total Amount</x-table.th>
                                    <x-table.th>Status</x-table.th>
                                    <x-table.th>Aksi</x-table.th>
                                </tr>
                            </x-slot>

                            @foreach($tickets as $ticket)
                                <x-table.row>
                                    <x-table.td class="text-center text-slate-500 tabular-nums">{{ $tickets->firstItem() + $loop->index }}</x-table.td>
                                    <x-table.td class="whitespace-nowrap font-medium text-slate-900">{{ $ticket->ticket_number }}</x-table.td>
                                    <x-table.td class="whitespace-nowrap tabular-nums">
                                        @if($ticket->planned_delivery_date)
                                            {{ $ticket->planned_delivery_date->format('d/m/Y') }}
                                            <span class="text-slate-500">· {{ $ticket->planned_delivery_date->translatedFormat('l') }}</span>
                                        @else
                                            -
                                        @endif
                                    </x-table.td>
                                    <x-table.td class="text-center tabular-nums">{{ $ticket->invoice_count }}</x-table.td>
                                    <x-table.td class="text-right tabular-nums whitespace-nowrap">Rp {{ number_format($ticket->total_amount, 0, ',', '.') }}</x-table.td>
                                    <x-table.td class="whitespace-nowrap">
                                        <x-badge :variant="['submitted' => 'warning', 'received' => 'success'][$ticket->status] ?? 'default'" dot>
                                            {{ ucfirst($ticket->status) }}
                                        </x-badge>
                                    </x-table.td>
                                    <x-table.td class="whitespace-nowrap">
                                        <div class="flex items-center gap-3 font-medium">
                                            @unless($ticket->isDraft())
                                                <button type="button" @click="selectedTicket = {{ $ticket->id }}" class="text-[#364e4c] underline underline-offset-2 hover:text-[#2f4240]">Detail</button>
                                            @endunless
                                            @if($ticket->status !== 'received')
                                                <a href="{{ route('tickets.edit', $ticket) }}" class="text-amber-600 underline underline-offset-2 hover:text-amber-700">Edit</a>
                                            @endif
                                            @if($ticket->status === 'submitted' || $ticket->status === 'received')
                                                <a href="{{ route('tickets.print', $ticket) }}" target="_blank" class="text-emerald-600 underline underline-offset-2 hover:text-emerald-700">Print</a>
                                                <a href="{{ route('tickets.download', $ticket) }}" class="text-blue-600 underline underline-offset-2 hover:text-blue-700">Download</a>
                                            @endif
                                            @if($ticket->isDraft() || $ticket->status === 'submitted')
                                                <form action="{{ route('tickets.destroy', $ticket) }}" method="POST" class="inline" onsubmit="return confirm('Hapus tiket {{ $ticket->ticket_number }}? Tindakan ini tidak bisa dibatalkan.')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-red-600 underline underline-offset-2 hover:text-red-700">Hapus</button>
                                                </form>
                                            @endif
                                        </div>
                                    </x-table.td>
                                </x-table.row>
                            @endforeach
                        </x-table>
                    </div>

                    <!-- Modals (shared between mobile & desktop) -->
                    @foreach($tickets as $ticket)
                    @continue($ticket->isDraft())
                    <template x-if="selectedTicket === {{ $ticket->id }}">
                        <div class="fixed inset-0 bg-black bg-opacity-50 z-[60] flex items-end sm:items-center justify-center p-0 sm:p-4" @click.self="selectedTicket = null">
                            <div class="bg-white rounded-t-2xl sm:rounded-xl shadow-2xl w-full sm:max-w-5xl max-h-[92vh] overflow-y-auto" @click.stop>
                                <!-- Modal Header -->
                                <div class="bg-gradient-to-r from-[#364e4c] to-[#2f4240] text-white px-4 sm:px-6 py-4 rounded-t-2xl sm:rounded-t-xl flex items-center justify-between sticky top-0 z-10">
                                    <div>
                                        <h3 class="text-lg sm:text-xl font-bold">Detail Tiket</h3>
                                        <p class="text-sm text-white/80 mt-0.5">{{ $ticket->ticket_number }}</p>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        @if($ticket->status !== 'received')
                                        <a href="{{ route('tickets.edit', $ticket) }}"
                                           class="px-3 sm:px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white rounded-lg text-sm font-medium transition-colors">
                                            Edit
                                        </a>
                                        @endif
                                        @if($ticket->status === 'submitted' || $ticket->status === 'received')
                                        <a href="{{ route('tickets.print', $ticket) }}" target="_blank"
                                           class="px-3 sm:px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium transition-colors">
                                            Print
                                        </a>
                                        <a href="{{ route('tickets.download', $ticket) }}"
                                           class="px-3 sm:px-4 py-2 bg-white/10 hover:bg-white/20 text-white rounded-lg text-sm font-medium transition-colors">
                                            Download
                                        </a>
                                        @endif
                                        <button @click="selectedTicket = null" class="text-white hover:text-gray-200 transition-colors p-1">
                                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                            </svg>
                                        </button>
                                    </div>
                                </div>

                                <!-- Modal Body -->
                                <div class="p-4 sm:p-6">
                                    <!-- Ticket Info -->
                                    <div class="mb-6">
                                        <h4 class="font-semibold text-sm sm:text-base mb-3 text-gray-900">Informasi Tiket</h4>

                                        <div class="grid grid-cols-2 gap-3 bg-gray-50 rounded-lg p-3 sm:p-4">
                                            <div>
                                                <p class="text-xs text-gray-500 font-medium uppercase">Nomor Tiket</p>
                                                <p class="font-bold text-xs text-[#364e4c] mt-1">{{ $ticket->ticket_number }}</p>
                                            </div>

                                            <div>
                                                <p class="text-xs text-gray-500 font-medium uppercase">Status</p>
                                                <div class="mt-1.5">
                                                    @if($ticket->status === 'draft')
                                                        <span class="inline-flex items-center px-2.5 py-1 text-xs font-bold rounded-full bg-gray-100 text-gray-700 border border-gray-200">
                                                            <span class="w-1.5 h-1.5 bg-gray-400 rounded-full mr-1.5"></span>Draft
                                                        </span>
                                                    @elseif($ticket->status === 'submitted')
                                                        <span class="inline-flex items-center px-2.5 py-1 text-xs font-bold rounded-full bg-yellow-100 text-yellow-700 border border-yellow-200">
                                                            <span class="w-1.5 h-1.5 bg-yellow-500 rounded-full mr-1.5 animate-pulse"></span>Submitted
                                                        </span>
                                                    @elseif($ticket->status === 'received')
                                                        <span class="inline-flex items-center px-2.5 py-1 text-xs font-bold rounded-full bg-emerald-100 text-emerald-700 border border-emerald-200">
                                                            <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full mr-1.5"></span>Received
                                                        </span>
                                                    @endif
                                                </div>
                                            </div>

                                            <div>
                                                <p class="text-xs text-gray-500 font-medium uppercase">Company</p>
                                                <p class="font-semibold text-gray-900 mt-1 text-xs">{{ $ticket->company->name ?? 'N/A' }}</p>
                                            </div>

                                            <div>
                                                <p class="text-xs text-gray-500 font-medium uppercase">Dibuat oleh</p>
                                                <p class="font-semibold text-gray-900 mt-1 text-xs">{{ $ticket->user->name }}</p>
                                            </div>

                                            <div>
                                                <p class="text-xs text-gray-500 font-medium uppercase">Tanggal Dibuat</p>
                                                <p class="font-semibold text-gray-900 mt-1 text-xs">{{ $ticket->created_at->format('d/m/Y H:i') }}</p>
                                            </div>

                                            <div>
                                                <p class="text-xs text-gray-500 font-medium uppercase">Rencana Kirim</p>
                                                <p class="font-semibold text-gray-900 mt-1 text-xs">{{ \Carbon\Carbon::parse($ticket->planned_delivery_date)->format('d/m/Y') }}</p>
                                            </div>
                                        </div>

                                        <!-- Document Checklist -->
                                        <div class="mt-4 border-t pt-4">
                                            <p class="text-xs font-semibold text-gray-700 mb-3">Kelengkapan Dokumen:</p>
                                            <div class="grid grid-cols-2 gap-2">
                                                <div class="flex items-center">
                                                    @if($ticket->has_po)
                                                        <span class="text-emerald-600 font-bold text-sm">✓</span>
                                                        <span class="ml-2 text-xs text-gray-900">PO</span>
                                                    @else
                                                        <span class="text-red-600 font-bold text-sm">✗</span>
                                                        <span class="ml-2 text-xs text-gray-400">PO</span>
                                                    @endif
                                                </div>

                                                <div class="flex items-center">
                                                    @if($ticket->has_invoice)
                                                        <span class="text-emerald-600 font-bold text-sm">✓</span>
                                                        <span class="ml-2 text-xs text-gray-900">Invoice</span>
                                                    @else
                                                        <span class="text-red-600 font-bold text-sm">✗</span>
                                                        <span class="ml-2 text-xs text-gray-400">Invoice</span>
                                                    @endif
                                                </div>

                                                <div class="flex items-center">
                                                    @if($ticket->has_faktur_pajak)
                                                        <span class="text-emerald-600 font-bold text-sm">✓</span>
                                                        <span class="ml-2 text-xs text-gray-900">Faktur Pajak</span>
                                                    @else
                                                        <span class="text-red-600 font-bold text-sm">✗</span>
                                                        <span class="ml-2 text-xs text-gray-400">Faktur Pajak</span>
                                                    @endif
                                                </div>

                                                <div class="flex items-center">
                                                    @if($ticket->has_surat_jalan)
                                                        <span class="text-emerald-600 font-bold text-sm">✓</span>
                                                        <span class="ml-2 text-xs text-gray-900">Surat Jalan</span>
                                                    @else
                                                        <span class="text-red-600 font-bold text-sm">✗</span>
                                                        <span class="ml-2 text-xs text-gray-400">Surat Jalan</span>
                                                    @endif
                                                </div>
                                            </div>

                                            @if($ticket->document_notes)
                                            <div class="mt-3 p-3 bg-yellow-50 border-l-4 border-yellow-400 rounded">
                                                <p class="text-xs text-yellow-900"><strong>Catatan:</strong> {{ $ticket->document_notes }}</p>
                                            </div>
                                            @endif
                                        </div>
                                    </div>

                                    <!-- Invoices List -->
                                    <div class="border-t pt-5" x-data="{ openInv: null }">
                                        <h4 class="font-semibold text-sm sm:text-base mb-3 text-gray-900">Daftar Invoice ({{ $ticket->invoices->count() }})</h4>

                                        @if($ticket->invoices->isNotEmpty())
                                        <div class="overflow-x-auto border border-gray-200 rounded-lg">
                                            <table class="min-w-full text-xs">
                                                <thead class="bg-gray-50 border-b border-gray-200">
                                                    <tr class="text-left text-[11px] uppercase tracking-wider text-gray-500">
                                                        <th class="px-3 py-2.5 w-8"></th>
                                                        <th class="px-3 py-2.5">No</th>
                                                        <th class="px-3 py-2.5">No Invoice</th>
                                                        <th class="px-3 py-2.5">No Faktur Pajak</th>
                                                        <th class="px-3 py-2.5">PO</th>
                                                        <th class="px-3 py-2.5 whitespace-nowrap">Tgl Invoice</th>
                                                        <th class="px-3 py-2.5 text-right">Amount</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="divide-y divide-gray-100">
                                                    @foreach($ticket->invoices as $i => $invoice)
                                                    <tr class="hover:bg-gray-50 cursor-pointer transition-colors"
                                                        @click="openInv = openInv === {{ $invoice->id }} ? null : {{ $invoice->id }}">
                                                        <td class="px-3 py-3 text-gray-400">
                                                            <svg class="w-4 h-4 transition-transform" :class="openInv === {{ $invoice->id }} ? 'rotate-90' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                                                            </svg>
                                                        </td>
                                                        <td class="px-3 py-3 text-gray-500">{{ $i + 1 }}</td>
                                                        <td class="px-3 py-3 font-bold text-[#364e4c] whitespace-nowrap">{{ $invoice->invoice_number }}</td>
                                                        <td class="px-3 py-3 text-gray-700 whitespace-nowrap">{{ $invoice->tax_invoice_number ?? '-' }}</td>
                                                        <td class="px-3 py-3 text-gray-700">
                                                            @forelse($invoice->purchaseOrders as $po)
                                                                <span class="inline-block whitespace-nowrap">{{ $po->po_number }}@unless($loop->last),@endunless</span>
                                                            @empty
                                                                -
                                                            @endforelse
                                                        </td>
                                                        <td class="px-3 py-3 text-gray-700 whitespace-nowrap">{{ \Carbon\Carbon::parse($invoice->invoice_date)->format('d/m/Y') }}</td>
                                                        <td class="px-3 py-3 text-right font-bold text-gray-900 whitespace-nowrap">Rp {{ number_format($invoice->grand_total, 0, ',', '.') }}</td>
                                                    </tr>
                                                    <tr x-show="openInv === {{ $invoice->id }}" x-cloak>
                                                        <td colspan="7" class="bg-gray-50 px-4 py-4 border-t border-gray-100">
                                                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-3">
                                                                <div>
                                                                    <p class="text-[11px] text-gray-500 uppercase font-medium">Tgl Faktur Pajak</p>
                                                                    <p class="text-xs font-semibold text-gray-900 mt-0.5">{{ $invoice->faktur_pajak_date ? \Carbon\Carbon::parse($invoice->faktur_pajak_date)->format('d/m/Y') : '-' }}</p>
                                                                </div>
                                                                <div>
                                                                    <p class="text-[11px] text-gray-500 uppercase font-medium">PPn</p>
                                                                    <p class="text-xs font-semibold text-gray-900 mt-0.5">Rp {{ number_format($invoice->dpp, 0, ',', '.') }}</p>
                                                                </div>
                                                                <div>
                                                                    <p class="text-[11px] text-gray-500 uppercase font-medium">PPh</p>
                                                                    <p class="text-xs font-semibold text-gray-900 mt-0.5">Rp {{ number_format($invoice->pph, 0, ',', '.') }}</p>
                                                                </div>
                                                                <div>
                                                                    <p class="text-[11px] text-gray-500 uppercase font-medium">Amount</p>
                                                                    <p class="text-xs font-bold text-[#364e4c] mt-0.5">Rp {{ number_format($invoice->grand_total, 0, ',', '.') }}</p>
                                                                </div>
                                                            </div>

                                                            @if($invoice->purchaseOrders->isNotEmpty())
                                                            <div class="mb-3">
                                                                <p class="text-[11px] text-gray-500 uppercase font-medium mb-1.5">PO Reference</p>
                                                                <div class="flex flex-wrap gap-1.5">
                                                                    @foreach($invoice->purchaseOrders as $po)
                                                                    <span class="inline-flex items-center px-2 py-1 rounded-md bg-blue-50 border border-blue-200 text-xs font-semibold text-blue-800">
                                                                        {{ $po->po_number }}
                                                                        <span class="ml-1 font-normal text-blue-500">{{ \Carbon\Carbon::parse($po->po_date)->format('d/m/Y') }}</span>
                                                                    </span>
                                                                    @endforeach
                                                                </div>
                                                            </div>
                                                            @endif

                                                            <p class="text-[11px] text-gray-500 uppercase font-medium mb-1.5">Dokumen</p>
                                                            <div class="flex flex-wrap gap-2">
                                                                @if($invoice->invoice_file_path)
                                                                <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($invoice->invoice_file_path) }}" target="_blank"
                                                                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white border border-gray-300 text-xs font-medium text-gray-700 hover:bg-gray-100 transition-colors">
                                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                                                    Lihat Invoice
                                                                </a>
                                                                @endif
                                                                @if($invoice->faktur_pajak_file_path)
                                                                <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($invoice->faktur_pajak_file_path) }}" target="_blank"
                                                                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white border border-gray-300 text-xs font-medium text-gray-700 hover:bg-gray-100 transition-colors">
                                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                                                    Lihat Faktur Pajak
                                                                </a>
                                                                @endif
                                                            </div>
                                                        </td>
                                                    </tr>
                                                    @endforeach
                                                </tbody>
                                                <tfoot class="bg-gray-50 border-t-2 border-gray-300">
                                                    <tr>
                                                        <td colspan="6" class="px-3 py-3 text-right font-bold text-gray-900 uppercase text-[11px] tracking-wider">Grand Total</td>
                                                        <td class="px-3 py-3 text-right font-bold text-xs text-[#364e4c] whitespace-nowrap">Rp {{ number_format($ticket->total_amount, 0, ',', '.') }}</td>
                                                    </tr>
                                                </tfoot>
                                            </table>
                                        </div>
                                        <p class="text-[11px] text-gray-400 mt-2">Klik baris invoice untuk melihat detail (PPn, PPh, PO, dokumen).</p>
                                        @else
                                        <div class="text-center py-8 text-gray-500 bg-gray-50 rounded-lg border border-gray-200">
                                            <svg class="w-12 h-12 mx-auto text-gray-400 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                            </svg>
                                            <p class="font-medium">Belum ada invoice untuk tiket ini.</p>
                                        </div>
                                        @endif
                                    </div>
                                </div>

                                <!-- Modal Footer -->
                                <div class="bg-gray-50 px-4 sm:px-6 py-4 rounded-b-xl flex justify-end border-t border-gray-200">
                                    <button @click="selectedTicket = null" class="px-6 py-2.5 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition-colors font-medium text-sm">
                                        Tutup
                                    </button>
                                </div>
                            </div>
                        </div>
                    </template>
                    @endforeach

                    @if($tickets->hasPages())
                    <div class="mt-3 bg-white rounded-xl shadow-sm border border-gray-200 px-4 sm:px-6 py-4">
                        {{ $tickets->links() }}
                    </div>
                    @endif
                </div>
            @endif
        </div>
    </div>

    @if(session('swal_success'))
    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            Swal.fire({
                icon: 'success',
                title: 'Berhasil',
                text: @json(session('swal_success')),
                confirmButtonColor: '#364e4c',
                confirmButtonText: 'OK',
            });
        });
    </script>
    @endpush
    @endif
</x-app-layout>
