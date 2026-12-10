@php
    $filterClass = 'border-gray-300 rounded-md shadow-sm text-sm focus:border-[#364e4c] focus:ring focus:ring-[#364e4c] focus:ring-opacity-20';
    $hasFilter = $search !== '' || $dateFrom !== '' || $dateTo !== '';
    $rupiah = fn ($value) => 'Rp ' . number_format((float) $value, 0, ',', '.');
@endphp

<div>
    {{-- Toolbar: per page, rentang tanggal terima, pencarian, export --}}
    <div class="mb-4 flex flex-col lg:flex-row gap-3 lg:items-center lg:justify-between">
        <x-per-page-select id="laporanPerPage" wire:model.live="perPage" />
        <div class="flex flex-col sm:flex-row gap-2 w-full lg:w-auto sm:items-center">
            <div class="flex items-center gap-2">
                <input type="date" wire:model.live="dateFrom" title="Tanggal terima dari" class="{{ $filterClass }}">
                <span class="text-sm text-slate-400">s/d</span>
                <input type="date" wire:model.live="dateTo" title="Tanggal terima sampai" class="{{ $filterClass }}">
            </div>
            <div class="relative w-full sm:w-72">
                <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z" />
                </svg>
                <input type="text" wire:model.live.debounce.350ms="search" placeholder="Cari no PO / invoice / faktur / supplier..."
                       class="pl-9 pr-9 py-2 w-full {{ $filterClass }}">
                <div wire:loading wire:target="search" class="absolute right-3 top-1/2 -translate-y-1/2">
                    <svg class="w-4 h-4 text-slate-400 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>
                </div>
            </div>
            @if($hasFilter)
                <button type="button" wire:click="resetFilters"
                        class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50 text-sm whitespace-nowrap">
                    Reset
                </button>
            @endif
            {{-- Link biasa (bukan wire:navigate): browser langsung mengunduh file sesuai filter aktif --}}
            <a href="{{ $exportUrl }}" title="Export semua data sesuai filter yang aktif"
               class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-md border border-emerald-600 text-emerald-700 text-sm font-medium hover:bg-emerald-50 whitespace-nowrap">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                </svg>
                Export Excel
            </a>
        </div>
    </div>

    {{-- Tabel; agak transparan selama Livewire memuat data --}}
    <div wire:loading.class="opacity-60 pointer-events-none" wire:target="search,dateFrom,dateTo,perPage,resetFilters,gotoPage,nextPage,previousPage" class="transition-opacity">
        <x-table>
            <x-slot name="head">
                <tr>
                    <x-table.th class="w-10 text-center">#</x-table.th>
                    <x-table.th>Supplier</x-table.th>
                    <x-table.th>No PO</x-table.th>
                    <x-table.th>Tgl Terima</x-table.th>
                    <x-table.th>Tgl Invoice</x-table.th>
                    <x-table.th>No Invoice</x-table.th>
                    <x-table.th>No Faktur Pajak</x-table.th>
                    <x-table.th>Amount</x-table.th>
                    <x-table.th>PPn</x-table.th>
                    <x-table.th>PPh</x-table.th>
                    <x-table.th>Total</x-table.th>
                </tr>
            </x-slot>

            @forelse($invoices as $invoice)
                <x-table.row wire:key="invoice-{{ $invoice->id }}">
                    <x-table.td class="text-center text-slate-500 tabular-nums">{{ $invoices->firstItem() + $loop->index }}</x-table.td>
                    <x-table.td class="whitespace-nowrap font-medium text-slate-900">{{ $invoice->ticket->company->name ?? 'N/A' }}</x-table.td>
                    <x-table.td class="whitespace-nowrap">{{ $invoice->purchaseOrders->pluck('po_number')->implode(', ') ?: '-' }}</x-table.td>
                    <x-table.td class="whitespace-nowrap tabular-nums">{{ $invoice->ticket?->received_at?->format('d/m/Y') ?? '-' }}</x-table.td>
                    <x-table.td class="whitespace-nowrap tabular-nums">{{ $invoice->invoice_date?->format('d/m/Y') ?? '-' }}</x-table.td>
                    <x-table.td class="whitespace-nowrap">
                        {{-- Link cukup bergantung pada file; jangan cek nomornya ("0" dianggap false oleh PHP). --}}
                        @if($invoice->invoice_file_path)
                            <a href="{{ route('admin.laporan.file', [$invoice->id, 'invoice']) }}" target="_blank"
                               class="font-medium text-[#364e4c] hover:underline">
                                {{ filled($invoice->invoice_number) ? $invoice->invoice_number : 'Lihat file' }}
                            </a>
                        @else
                            {{ $invoice->invoice_number ?? '-' }}
                        @endif
                    </x-table.td>
                    <x-table.td class="whitespace-nowrap">
                        @if($invoice->faktur_pajak_file_path)
                            <a href="{{ route('admin.laporan.file', [$invoice->id, 'faktur']) }}" target="_blank"
                               class="font-medium text-[#364e4c] hover:underline">
                                {{ filled($invoice->tax_invoice_number) ? $invoice->tax_invoice_number : 'Lihat file' }}
                            </a>
                        @else
                            {{ $invoice->tax_invoice_number ?? '-' }}
                        @endif
                    </x-table.td>
                    <x-table.td class="whitespace-nowrap tabular-nums">{{ $rupiah($invoice->base_amount) }}</x-table.td>
                    <x-table.td class="whitespace-nowrap tabular-nums">{{ $rupiah($invoice->dpp) }}</x-table.td>
                    <x-table.td class="whitespace-nowrap tabular-nums">{{ $rupiah($invoice->pph) }}</x-table.td>
                    <x-table.td class="whitespace-nowrap tabular-nums font-semibold text-slate-900">{{ $rupiah($invoice->grand_total) }}</x-table.td>
                </x-table.row>
            @empty
                <tr>
                    <td colspan="11" class="py-8 text-center text-xs text-slate-500">
                        {{ $hasFilter ? 'Tidak ada invoice yang cocok dengan filter' : 'Belum ada data invoice' }}
                    </td>
                </tr>
            @endforelse

            {{-- Baris total: seluruh data sesuai filter, bukan hanya halaman ini --}}
            @if($totals->count)
                <tr class="bg-slate-100 font-semibold text-slate-900">
                    <td colspan="7" class="px-3 py-2 text-xs border-t border-slate-300">
                        Total {{ number_format($totals->count, 0, ',', '.') }} invoice{{ $hasFilter ? ' (sesuai filter)' : '' }}
                    </td>
                    <td class="px-3 py-2 text-xs tabular-nums whitespace-nowrap border-t border-slate-300">{{ $rupiah($totals->grand_total - $totals->ppn + $totals->pph) }}</td>
                    <td class="px-3 py-2 text-xs tabular-nums whitespace-nowrap border-t border-slate-300">{{ $rupiah($totals->ppn) }}</td>
                    <td class="px-3 py-2 text-xs tabular-nums whitespace-nowrap border-t border-slate-300">{{ $rupiah($totals->pph) }}</td>
                    <td class="px-3 py-2 text-xs tabular-nums whitespace-nowrap border-t border-slate-300">{{ $rupiah($totals->grand_total) }}</td>
                </tr>
            @endif
        </x-table>
    </div>

    @if($invoices->hasPages())
        <div class="pt-4">
            {{ $invoices->links() }}
        </div>
    @endif
</div>
