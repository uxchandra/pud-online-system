<x-app-layout>
    <div class="py-4">
        <div class="mx-auto px-4 space-y-6">

            {{-- SJ yang sudah diterima gudang dan belum ditagih --}}
            <div>
                <h3 class="text-base font-bold text-gray-900 mb-3">Surat Jalan Siap Ditagih</h3>
                <x-table>
                    <x-slot name="head">
                        <tr>
                            <x-table.th class="w-10 text-center">#</x-table.th>
                            <x-table.th>No Surat Jalan</x-table.th>
                            <x-table.th>No PO</x-table.th>
                            <x-table.th>Tgl Diterima</x-table.th>
                            <x-table.th class="text-right">Qty Diterima</x-table.th>
                            <x-table.th class="text-right">Nilai (Sebelum Pajak)</x-table.th>
                            <x-table.th>Aksi</x-table.th>
                        </tr>
                    </x-slot>

                    @forelse($suratJalan as $sj)
                        <x-table.row>
                            <x-table.td class="text-center text-slate-500 tabular-nums">{{ $loop->iteration }}</x-table.td>
                            <x-table.td class="whitespace-nowrap font-medium text-slate-900">{{ $sj->nomor_sj }}</x-table.td>
                            <x-table.td class="whitespace-nowrap">{{ $sj->po->nomor_po }}</x-table.td>
                            <x-table.td class="whitespace-nowrap tabular-nums">{{ $sj->tanggal_terima?->format('d/m/Y') ?? '-' }}</x-table.td>
                            <x-table.td class="text-right tabular-nums">{{ number_format($sj->items->sum('qty_terima')) }}</x-table.td>
                            <x-table.td class="text-right tabular-nums">{{ number_format($sj->nilaiDiterima(), 0, ',', '.') }}</x-table.td>
                            <x-table.td class="whitespace-nowrap">
                                <a href="{{ route('tickets.create', ['sj' => $sj->id]) }}"
                                   class="inline-flex items-center px-2.5 py-1 bg-[#364e4c] text-white rounded text-xs font-medium hover:bg-[#2f4240]">
                                    Buat Invoice
                                </a>
                            </x-table.td>
                        </x-table.row>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-xs text-slate-500">Belum ada surat jalan yang siap ditagih.</td>
                        </tr>
                    @endforelse
                </x-table>
            </div>

            {{-- Riwayat invoice --}}
            <div>
                <h3 class="text-base font-bold text-gray-900 mb-3">Invoice Saya</h3>
                <x-table>
                    <x-slot name="head">
                        <tr>
                            <x-table.th class="w-10 text-center">#</x-table.th>
                            <x-table.th>No Invoice</x-table.th>
                            <x-table.th>Tgl Invoice</x-table.th>
                            <x-table.th>No PO</x-table.th>
                            <x-table.th>Surat Jalan</x-table.th>
                            <x-table.th class="text-right">Total</x-table.th>
                            <x-table.th>Status</x-table.th>
                            <x-table.th>Aksi</x-table.th>
                        </tr>
                    </x-slot>

                    @forelse($invoices as $invoice)
                        <x-table.row>
                            <x-table.td class="text-center text-slate-500 tabular-nums">{{ $invoices->firstItem() + $loop->index }}</x-table.td>
                            <x-table.td class="whitespace-nowrap font-medium text-slate-900">{{ $invoice->invoice_number }}</x-table.td>
                            <x-table.td class="whitespace-nowrap tabular-nums">{{ $invoice->invoice_date?->format('d/m/Y') ?? '-' }}</x-table.td>
                            <x-table.td>{{ $invoice->purchaseOrders->pluck('po_number')->join(', ') ?: '-' }}</x-table.td>
                            <x-table.td>{{ $invoice->deliveries->pluck('nomor_sj')->join(', ') ?: '-' }}</x-table.td>
                            <x-table.td class="text-right tabular-nums">{{ number_format($invoice->grand_total, 0, ',', '.') }}</x-table.td>
                            <x-table.td class="whitespace-nowrap">
                                <x-badge :variant="\App\Models\Invoice::STATUS_BADGE[$invoice->statusEfektif()] ?? 'default'" dot>
                                    {{ \App\Models\Invoice::STATUS_LABEL[$invoice->statusEfektif()] ?? $invoice->statusEfektif() }}
                                </x-badge>
                                @if($invoice->status === \App\Models\Invoice::STATUS_REJECTED)
                                    <p class="mt-1 max-w-xs whitespace-normal text-red-600">{{ $invoice->rejection_reason }}</p>
                                @elseif($invoice->status === \App\Models\Invoice::STATUS_PAID)
                                    <p class="mt-1 text-slate-500 tabular-nums">{{ $invoice->paid_at?->format('d/m/Y') }} · Rp {{ number_format($invoice->paid_amount, 0, ',', '.') }}</p>
                                @endif
                            </x-table.td>
                            <x-table.td class="whitespace-nowrap">
                                <div class="flex items-center gap-3 font-medium">
                                    <a href="{{ route('tickets.show', $invoice->ticket) }}" class="text-[#364e4c] underline underline-offset-2 hover:text-[#2f4240]">Detail</a>
                                    @if($invoice->status === \App\Models\Invoice::STATUS_REJECTED)
                                        <a href="{{ route('invoices.edit', $invoice) }}" class="text-red-600 underline underline-offset-2 hover:text-red-700">Perbaiki</a>
                                    @elseif($invoice->status === \App\Models\Invoice::STATUS_PAID)
                                        <a href="{{ route('invoices.payment-proof', $invoice) }}" target="_blank" class="text-[#364e4c] underline underline-offset-2 hover:text-[#2f4240]">Bukti Bayar</a>
                                    @endif
                                </div>
                            </x-table.td>
                        </x-table.row>
                    @empty
                        <tr>
                            <td colspan="8" class="py-8 text-center text-xs text-slate-500">Belum ada invoice.</td>
                        </tr>
                    @endforelse
                </x-table>
                @if($invoices->hasPages())
                    <div class="pt-4">{{ $invoices->links() }}</div>
                @endif
            </div>
        </div>
    </div>

    @if(session('swal_success'))
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                Swal.fire({ icon: 'success', text: @json(session('swal_success')), timer: 2500, timerProgressBar: true, showConfirmButton: false });
            });
        </script>
    @endif
</x-app-layout>
