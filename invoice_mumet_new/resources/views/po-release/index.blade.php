<x-app-layout>

    <div class="py-4">
        <div class="mx-auto px-4">

            <!-- Stats Cards -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-6">
                <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs font-medium text-gray-500 uppercase">Total PO</p>
                            <p class="text-2xl font-bold text-gray-800 mt-1">{{ $purchaseOrders->total() }}</p>
                        </div>
                        <div class="w-10 h-10 md:w-12 md:h-12 bg-blue-100 rounded-lg flex items-center justify-center">
                            <svg class="w-5 h-5 md:w-6 md:h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs font-medium text-gray-500 uppercase">Total Tickets</p>
                            <p class="text-2xl font-bold text-gray-800 mt-1">{{ $ticketCounts->total }}</p>
                        </div>
                        <div class="w-10 h-10 md:w-12 md:h-12 bg-blue-100 rounded-lg flex items-center justify-center">
                            <svg class="w-5 h-5 md:w-6 md:h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs font-medium text-gray-500 uppercase">Submitted</p>
                            <p class="text-2xl font-bold text-yellow-600 mt-1">{{ $ticketCounts->submitted }}</p>
                        </div>
                        <div class="w-10 h-10 md:w-12 md:h-12 bg-yellow-100 rounded-lg flex items-center justify-center">
                            <svg class="w-5 h-5 md:w-6 md:h-6 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs font-medium text-gray-500 uppercase">Received</p>
                            <p class="text-2xl font-bold text-emerald-600 mt-1">{{ $ticketCounts->received }}</p>
                        </div>
                        <div class="w-10 h-10 md:w-12 md:h-12 bg-emerald-100 rounded-lg flex items-center justify-center">
                            <svg class="w-5 h-5 md:w-6 md:h-6 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                    </div>
                </div>
            </div>

            @if($purchaseOrders->isEmpty())
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-12 text-center">
                    <div class="w-20 h-20 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <svg class="w-10 h-10 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 mb-2">Belum Ada Purchase Order</h3>
                    <p class="text-gray-600 mb-8 max-w-md mx-auto">Saat ini belum ada Purchase Order yang diterbitkan untuk Anda. Silakan hubungi admin untuk informasi lebih lanjut.</p>
                </div>
            @else
                <!-- Mobile Card View (visible only on mobile) -->
                <div class="block md:hidden bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden divide-y divide-gray-100">
                    @foreach($purchaseOrders as $po)
                    <a href="{{ route('po-release.show', $po) }}" class="flex items-center justify-between gap-3 p-4 hover:bg-gray-50">
                        <div>
                            <span class="text-sm font-bold text-[#364e4c]">{{ $po->po_number }}</span>
                            <p class="text-xs text-gray-500 mt-0.5">{{ $po->po_date->format('d/m/Y') }}</p>
                        </div>
                        <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                    </a>
                    @endforeach
                </div>

                <!-- Desktop Table View (visible only on md+) -->
                <div class="hidden md:block">
                    <x-table>
                        <x-slot name="head">
                            <tr>
                                <x-table.th class="w-10 text-center">#</x-table.th>
                                <x-table.th>No PO</x-table.th>
                                <x-table.th>PO Date</x-table.th>
                                <x-table.th>Status</x-table.th>
                                <x-table.th>Aksi</x-table.th>
                            </tr>
                        </x-slot>

                        @foreach($purchaseOrders as $po)
                            <x-table.row>
                                <x-table.td class="text-center text-slate-500 tabular-nums">{{ $purchaseOrders->firstItem() + $loop->index }}</x-table.td>
                                <x-table.td class="whitespace-nowrap font-medium text-slate-900">{{ $po->po_number }}</x-table.td>
                                <x-table.td class="whitespace-nowrap tabular-nums">{{ $po->po_date->format('d/m/Y') }}</x-table.td>
                                <x-table.td class="whitespace-nowrap">
                                    <x-badge :variant="['closed' => 'success', 'invoiced' => 'warning'][$po->status] ?? 'default'" dot>
                                        {{ ucfirst($po->status) }}
                                    </x-badge>
                                </x-table.td>
                                <x-table.td class="whitespace-nowrap">
                                    <div class="flex items-center gap-4 font-medium">
                                        <a href="{{ route('po-release.show', $po) }}" class="text-[#364e4c] underline underline-offset-2 hover:text-[#2f4240]">Detail</a>
                                        @if($po->poWarehouse?->file_signed)
                                            <a href="{{ route('po-release.signed', $po) }}" target="_blank" class="text-[#364e4c] underline underline-offset-2 hover:text-[#2f4240]">PO Signed</a>
                                        @endif
                                    </div>
                                </x-table.td>
                            </x-table.row>
                        @endforeach
                    </x-table>
                </div>

                @if($purchaseOrders->hasPages())
                    <div class="pt-4">{{ $purchaseOrders->links() }}</div>
                @endif
            @endif
        </div>
    </div>
</x-app-layout>
