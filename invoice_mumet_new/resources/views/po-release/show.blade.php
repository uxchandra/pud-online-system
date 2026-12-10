<x-app-layout>
    <div class="py-4">
        <div class="mx-auto px-4 max-w-6xl space-y-4">
            <a href="{{ route('po-release.index') }}" class="text-sm text-gray-500 hover:text-gray-700">&larr; Kembali ke PO List</a>

            {{-- Header PO --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
                    <div>
                        <p class="text-xs font-medium text-gray-500 uppercase">Purchase Order</p>
                        <h3 class="text-xl font-bold text-[#364e4c]">{{ $po->po_number }}</h3>
                        <p class="text-sm text-gray-500 mt-0.5">
                            Tanggal PO {{ $po->po_date->format('d/m/Y') }}
                            @if($poWarehouse)
                                · Jadwal kirim <b class="text-gray-700">{{ $poWarehouse->tanggalKirim()->format('d/m/Y') }}</b>
                            @endif
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        @if($poWarehouse?->file_signed)
                            <a href="{{ route('po-release.signed', $po) }}" target="_blank"
                               class="inline-flex items-center gap-2 px-4 py-2 rounded-md text-sm font-medium border border-[#364e4c] text-[#364e4c] hover:bg-[#364e4c]/5">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" /></svg>
                                Lihat PO Signed
                            </a>
                        @endif
                        @if($poWarehouse && $poWarehouse->items->sum(fn ($item) => $item->sisaKirim()) > 0)
                            <a href="{{ route('deliveries.create', $poWarehouse) }}"
                               class="inline-flex items-center px-4 py-2 rounded-md text-sm font-medium bg-[#364e4c] text-white hover:bg-[#2f4240]">
                                Buat Surat Jalan
                            </a>
                        @endif
                    </div>
                </div>
                @if($po->notes && ! $poWarehouse)
                    <p class="text-sm text-gray-600 mt-4 pt-4 border-t border-gray-100">{{ $po->notes }}</p>
                @endif
                @if($poWarehouse?->catatan)
                    <p class="text-sm text-gray-600 mt-4 pt-4 border-t border-gray-100"><span class="text-gray-500">Catatan:</span> {{ $poWarehouse->catatan }}</p>
                @endif
            </div>

            {{-- Item PO beserta progres pengiriman --}}
            @if($poWarehouse)
                <div>
                    <h4 class="text-base font-bold text-gray-900 mb-3">Barang</h4>
                    <x-table max-height="max-h-none">
                        <x-slot name="head">
                            <tr>
                                <x-table.th class="w-10 text-center">#</x-table.th>
                                <x-table.th>Barang</x-table.th>
                                <x-table.th>Satuan</x-table.th>
                                <x-table.th class="text-right">Qty</x-table.th>
                                <x-table.th class="text-right">Harga</x-table.th>
                                <x-table.th class="text-right">Jumlah</x-table.th>
                                <x-table.th class="text-right">Dikirim</x-table.th>
                                <x-table.th class="text-right">Diterima</x-table.th>
                                <x-table.th class="text-right">Sisa</x-table.th>
                            </tr>
                        </x-slot>

                        @foreach($poWarehouse->items as $item)
                            <x-table.row>
                                <x-table.td class="text-center text-slate-500 tabular-nums">{{ $loop->iteration }}</x-table.td>
                                <x-table.td>
                                    <div class="font-medium text-slate-900">{{ $item->nama_barang }}</div>
                                    <div class="text-slate-500">{{ $item->kode_barang }}</div>
                                </x-table.td>
                                <x-table.td>{{ $item->satuan }}</x-table.td>
                                <x-table.td class="text-right tabular-nums">{{ number_format($item->qty) }}</x-table.td>
                                <x-table.td class="text-right tabular-nums whitespace-nowrap">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</x-table.td>
                                <x-table.td class="text-right tabular-nums whitespace-nowrap">Rp {{ number_format($item->amount, 0, ',', '.') }}</x-table.td>
                                <x-table.td class="text-right tabular-nums">{{ number_format($item->qtyDalamPengiriman()) }}</x-table.td>
                                <x-table.td class="text-right tabular-nums">{{ number_format($item->qtyDiterima()) }}</x-table.td>
                                <x-table.td class="text-right tabular-nums font-semibold">{{ number_format($item->sisaKirim()) }}</x-table.td>
                            </x-table.row>
                        @endforeach
                    </x-table>
                    <div class="border border-t-0 border-slate-300 bg-white px-5 py-4 flex justify-end">
                        <dl class="text-sm w-full sm:w-72 space-y-1">
                            <div class="flex justify-between"><dt class="text-gray-500">Total</dt><dd class="tabular-nums">Rp {{ number_format($poWarehouse->total_amount, 0, ',', '.') }}</dd></div>
                            @if($poWarehouse->discount_amount > 0)
                                <div class="flex justify-between"><dt class="text-gray-500">Diskon ({{ rtrim(rtrim(number_format($poWarehouse->discount_percent, 2), '0'), '.') }}%)</dt><dd class="tabular-nums">- Rp {{ number_format($poWarehouse->discount_amount, 0, ',', '.') }}</dd></div>
                                <div class="flex justify-between"><dt class="text-gray-500">Subtotal</dt><dd class="tabular-nums">Rp {{ number_format($poWarehouse->subtotal_amount, 0, ',', '.') }}</dd></div>
                            @endif
                            <div class="flex justify-between"><dt class="text-gray-500">PPN ({{ rtrim(rtrim(number_format($poWarehouse->vat_percent, 2), '0'), '.') }}%)</dt><dd class="tabular-nums">Rp {{ number_format($poWarehouse->vat_amount, 0, ',', '.') }}</dd></div>
                            <div class="flex justify-between font-bold text-gray-900 pt-1 border-t border-gray-100"><dt>Grand Total</dt><dd class="tabular-nums">Rp {{ number_format($poWarehouse->grand_total, 0, ',', '.') }}</dd></div>
                        </dl>
                    </div>
                </div>

                {{-- Surat jalan untuk PO ini --}}
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
                    <h4 class="text-base font-bold text-gray-900 mb-3">Surat Jalan</h4>
                    @forelse($poWarehouse->deliveries->sortByDesc('id') as $delivery)
                        <div class="flex flex-wrap items-center justify-between gap-3 py-2 border-b border-gray-100 last:border-0 text-sm">
                            <div>
                                <span class="font-semibold text-[#364e4c]">{{ $delivery->nomor_sj }}</span>
                                <span class="text-gray-500 ml-2">{{ $delivery->tanggal_kirim->format('d/m/Y') }} · {{ number_format($delivery->items->sum('qty_kirim')) }} qty</span>
                            </div>
                            <div class="flex items-center gap-3">
                                <x-badge :variant="\App\Models\Delivery::STATUS_BADGE[$delivery->status] ?? 'default'" dot>
                                    {{ \App\Models\Delivery::STATUS_LABEL[$delivery->status] ?? $delivery->status }}
                                </x-badge>
                                @if($delivery->status !== \App\Models\Delivery::STATUS_CANCELLED)
                                    <a href="{{ route('deliveries.print', $delivery) }}" target="_blank" class="text-[#364e4c] font-medium hover:underline">Cetak</a>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-gray-500">Belum ada surat jalan untuk PO ini.</p>
                    @endforelse
                </div>
            @endif

            {{-- Invoice yang sudah diajukan untuk PO ini --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
                <h4 class="text-base font-bold text-gray-900 mb-3">Invoice</h4>
                @forelse($po->invoices as $invoice)
                    <div class="flex flex-wrap items-center justify-between gap-3 py-2 border-b border-gray-100 last:border-0 text-sm">
                        <div>
                            <span class="font-semibold text-gray-900">{{ $invoice->invoice_number }}</span>
                            <span class="text-gray-500 ml-2">{{ $invoice->invoice_date->format('d/m/Y') }} · Tiket {{ $invoice->ticket->ticket_number }}</span>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="tabular-nums font-medium">Rp {{ number_format($invoice->grand_total, 0, ',', '.') }}</span>
                            <span class="text-xs px-2 py-0.5 rounded-full {{ $invoice->ticket->status === 'received' ? 'bg-emerald-100 text-emerald-700' : 'bg-yellow-100 text-yellow-700' }}">
                                {{ ucfirst($invoice->ticket->status) }}
                            </span>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-gray-500">Belum ada invoice untuk PO ini.</p>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>
