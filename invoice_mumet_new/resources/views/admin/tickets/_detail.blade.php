<div class="text-sm text-slate-700">

    <!-- Ticket Info -->
    <section>
        <h4 class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-3">Informasi Tiket</h4>

        <div class="grid grid-cols-2 sm:grid-cols-3 gap-x-6 gap-y-4 bg-slate-50 border border-slate-200 rounded-lg p-4">
            <div>
                <p class="text-xs text-slate-500">Nomor Tiket</p>
                <p class="text-sm font-semibold text-slate-900 mt-0.5">{{ $ticket->ticket_number }}</p>
            </div>

            <div>
                <p class="text-xs text-slate-500">Status</p>
                <p class="mt-1">
                    <span class="inline-block px-2 py-0.5 rounded-full text-xs font-medium
                        @if($ticket->status === 'draft') bg-slate-200 text-slate-600
                        @elseif($ticket->status === 'submitted') bg-yellow-100 text-yellow-800
                        @elseif($ticket->status === 'received') bg-green-100 text-green-800
                        @else bg-gray-100 text-gray-800
                        @endif">
                        {{ ucfirst($ticket->status) }}
                    </span>
                </p>
            </div>

            <div>
                <p class="text-xs text-slate-500">Company</p>
                <p class="text-sm font-medium text-slate-900 mt-0.5">{{ $ticket->company->name ?? 'N/A' }}</p>
            </div>

            <div>
                <p class="text-xs text-slate-500">Dibuat Oleh</p>
                <p class="text-sm font-medium text-slate-900 mt-0.5">{{ $ticket->user->name ?? 'N/A' }}</p>
            </div>

            <div>
                <p class="text-xs text-slate-500">Tanggal Dibuat</p>
                <p class="text-sm font-medium text-slate-900 mt-0.5">{{ $ticket->created_at->format('d/m/Y H:i') }}</p>
            </div>

            <div>
                <p class="text-xs text-slate-500">Rencana Kirim</p>
                <p class="text-sm font-medium text-slate-900 mt-0.5">{{ $ticket->planned_delivery_date ? \Carbon\Carbon::parse($ticket->planned_delivery_date)->format('d/m/Y') : '-' }}</p>
            </div>

            <div>
                <p class="text-xs text-slate-500">Received At</p>
                <p class="text-sm font-medium text-slate-900 mt-0.5">{{ $ticket->received_at ? \Carbon\Carbon::parse($ticket->received_at)->format('d/m/Y H:i') : '-' }}</p>
            </div>
        </div>
    </section>

    <!-- Document Checklist -->
    <section class="mt-6">
        <h4 class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-3">Kelengkapan Dokumen</h4>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
            @php
                $docs = [
                    'has_po' => 'PO (Purchase Order)',
                    'has_invoice' => 'Invoice',
                    'has_faktur_pajak' => 'Faktur Pajak',
                    'has_surat_jalan' => 'Surat Jalan',
                ];
            @endphp
            @foreach($docs as $field => $label)
            <div class="flex items-center gap-2 px-3 py-2 rounded-md border text-xs font-medium
                {{ $ticket->{$field} ? 'bg-green-50 border-green-200 text-green-700' : 'bg-slate-50 border-slate-200 text-slate-400' }}">
                @if($ticket->{$field})
                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                @else
                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                @endif
                <span class="truncate">{{ $label }}</span>
            </div>
            @endforeach
        </div>

        @if($ticket->document_notes)
        <div class="mt-3 px-3 py-2.5 bg-yellow-50 border-l-4 border-yellow-400 rounded-r text-xs text-slate-700">
            <span class="font-semibold">Catatan:</span> {{ $ticket->document_notes }}
        </div>
        @endif
    </section>

    <!-- Invoices List -->
    <section class="mt-6" x-data="{ openInv: null }">
        <div class="flex items-center justify-between mb-3">
            <h4 class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Daftar Invoice</h4>
            <span class="text-xs text-slate-400">{{ $ticket->invoices->count() }} invoice</span>
        </div>

        @if($ticket->invoices->isNotEmpty())
        <div class="overflow-x-auto border border-slate-200 rounded-lg">
            <table class="min-w-full text-xs">
                <thead class="bg-slate-50 border-b border-slate-200">
                    <tr class="text-left text-[11px] uppercase tracking-wider text-slate-500">
                        <th class="px-3 py-2.5 w-8"></th>
                        <th class="px-3 py-2.5">No</th>
                        <th class="px-3 py-2.5">No Invoice</th>
                        <th class="px-3 py-2.5">No Faktur Pajak</th>
                        <th class="px-3 py-2.5">PO</th>
                        <th class="px-3 py-2.5 whitespace-nowrap">Tgl Invoice</th>
                        <th class="px-3 py-2.5 text-right">Amount</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($ticket->invoices as $i => $invoice)
                    <tr class="hover:bg-slate-50 cursor-pointer transition-colors"
                        @click="openInv = openInv === {{ $invoice->id }} ? null : {{ $invoice->id }}">
                        <td class="px-3 py-3 text-slate-400">
                            <svg class="w-4 h-4 transition-transform" :class="openInv === {{ $invoice->id }} ? 'rotate-90' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                            </svg>
                        </td>
                        <td class="px-3 py-3 text-slate-500">{{ $i + 1 }}</td>
                        <td class="px-3 py-3 font-semibold text-slate-900 whitespace-nowrap">{{ $invoice->invoice_number }}</td>
                        <td class="px-3 py-3 text-slate-700 whitespace-nowrap">{{ $invoice->tax_invoice_number ?? '-' }}</td>
                        <td class="px-3 py-3 text-slate-700">
                            @forelse($invoice->purchaseOrders as $po)
                                <span class="inline-block whitespace-nowrap">{{ $po->po_number }}@unless($loop->last),@endunless</span>
                            @empty
                                -
                            @endforelse
                        </td>
                        <td class="px-3 py-3 text-slate-700 whitespace-nowrap">{{ $invoice->invoice_date ? \Carbon\Carbon::parse($invoice->invoice_date)->format('d/m/Y') : '-' }}</td>
                        <td class="px-3 py-3 text-right font-semibold text-slate-900 whitespace-nowrap">Rp {{ number_format($invoice->grand_total, 0, ',', '.') }}</td>
                    </tr>
                    <tr x-show="openInv === {{ $invoice->id }}" x-cloak>
                        <td colspan="7" class="bg-slate-50 px-4 py-4 border-t border-slate-100">
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-3">
                                <div>
                                    <p class="text-[11px] text-slate-500 uppercase font-medium">Tgl Faktur Pajak</p>
                                    <p class="text-xs font-medium text-slate-900 mt-0.5">{{ $invoice->faktur_pajak_date ? \Carbon\Carbon::parse($invoice->faktur_pajak_date)->format('d/m/Y') : '-' }}</p>
                                </div>
                                <div>
                                    <p class="text-[11px] text-slate-500 uppercase font-medium">PPn</p>
                                    <p class="text-xs font-medium text-slate-900 mt-0.5">Rp {{ number_format($invoice->dpp, 0, ',', '.') }}</p>
                                </div>
                                <div>
                                    <p class="text-[11px] text-slate-500 uppercase font-medium">PPh</p>
                                    <p class="text-xs font-medium text-slate-900 mt-0.5">Rp {{ number_format($invoice->pph, 0, ',', '.') }}</p>
                                </div>
                                <div>
                                    <p class="text-[11px] text-slate-500 uppercase font-medium">Amount</p>
                                    <p class="text-xs font-bold text-[#364e4c] mt-0.5">Rp {{ number_format($invoice->grand_total, 0, ',', '.') }}</p>
                                </div>
                            </div>

                            @if($invoice->purchaseOrders->isNotEmpty())
                            <div class="mb-3">
                                <p class="text-[11px] text-slate-500 uppercase font-medium mb-1.5">PO Reference</p>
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

                            @if($invoice->invoice_file_path || $invoice->faktur_pajak_file_path)
                            <p class="text-[11px] text-slate-500 uppercase font-medium mb-1.5">Dokumen</p>
                            <div class="flex flex-wrap gap-2">
                                @if($invoice->invoice_file_path)
                                <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($invoice->invoice_file_path) }}" target="_blank"
                                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white border border-slate-300 text-xs font-medium text-slate-700 hover:bg-slate-100 transition-colors">Lihat Invoice</a>
                                @endif
                                @if($invoice->faktur_pajak_file_path)
                                <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($invoice->faktur_pajak_file_path) }}" target="_blank"
                                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white border border-slate-300 text-xs font-medium text-slate-700 hover:bg-slate-100 transition-colors">Lihat Faktur Pajak</a>
                                @endif
                            </div>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot class="bg-slate-50 border-t-2 border-slate-300">
                    <tr>
                        <td colspan="6" class="px-3 py-3 text-right font-bold text-slate-900 uppercase text-[11px] tracking-wider">Grand Total</td>
                        <td class="px-3 py-3 text-right font-bold text-xs text-[#364e4c] whitespace-nowrap">Rp {{ number_format($ticket->total_amount, 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <p class="text-[11px] text-slate-400 mt-2">Klik baris invoice untuk melihat detail (PPn, PPh, PO, dokumen).</p>
        @else
        <div class="text-center py-8 text-slate-400 text-xs border border-dashed border-slate-200 rounded-lg">
            Belum ada invoice untuk tiket ini.
        </div>
        @endif
    </section>
</div>
