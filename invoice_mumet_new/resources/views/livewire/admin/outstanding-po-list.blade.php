<div class="flex-1 flex flex-col">
    {{-- Toolbar --}}
    <div class="pb-4 flex flex-col sm:flex-row gap-3 sm:items-center sm:justify-between shrink-0">
        <div>
            <h3 class="text-lg font-semibold text-slate-900">Outstanding PO</h3>
        </div>
        <div class="flex flex-col sm:flex-row gap-2 sm:items-center">
            <label class="inline-flex items-center gap-2 text-sm text-slate-700 whitespace-nowrap">
                <input type="checkbox" wire:model.live="overdue" class="rounded border-gray-300 text-[#364e4c] focus:ring-[#364e4c]">
                Overdue only
            </label>
            <select wire:model.live="kondisi" class="border-gray-300 rounded-md shadow-sm text-sm focus:border-[#364e4c] focus:ring focus:ring-[#364e4c] focus:ring-opacity-20">
                <option value="">All conditions</option>
                @foreach(\App\Livewire\Admin\OutstandingPoList::KONDISI_LABEL as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
            <x-per-page-select id="outstandingPerPage" wire:model.live="perPage" />
            <x-search-input placeholder="Search PO number / supplier..." />
        </div>
    </div>

    <div wire:loading.class="opacity-60 pointer-events-none" wire:target="search,kondisi,overdue,perPage,gotoPage,nextPage,previousPage" class="transition-opacity">
        <x-table>
            <x-slot name="head">
                <tr>
                    <x-table.th class="w-10 text-center">#</x-table.th>
                    <x-table.th>PO Number</x-table.th>
                    <x-table.th>Supplier</x-table.th>
                    <x-table.th>PO Date</x-table.th>
                    <x-table.th>Due Date</x-table.th>
                    <x-table.th class="text-right">Ordered</x-table.th>
                    <x-table.th class="text-right">Awaiting Receipt</x-table.th>
                    <x-table.th class="text-right">Received</x-table.th>
                    <x-table.th class="text-right">Not Shipped</x-table.th>
                    <x-table.th>Condition</x-table.th>
                    <x-table.th class="w-16">Action</x-table.th>
                </tr>
            </x-slot>

            @forelse($rows as $row)
                @php $po = $row['po']; @endphp
                <x-table.row wire:key="outstanding-{{ $po->id }}">
                    <x-table.td class="bg-slate-50 text-center text-slate-500 tabular-nums">{{ $rows->firstItem() + $loop->index }}</x-table.td>
                    <x-table.td class="whitespace-nowrap font-medium text-slate-900">{{ $po->nomor_po }}</x-table.td>
                    <x-table.td class="whitespace-nowrap">{{ $po->namaSupplier() }}</x-table.td>
                    <x-table.td class="whitespace-nowrap tabular-nums">{{ $po->tanggal_po->format('d/m/Y') }}</x-table.td>
                    <x-table.td class="whitespace-nowrap tabular-nums {{ $row['terlambat'] ? 'text-red-600 font-semibold' : '' }}">
                        {{ $po->tanggalKirim()->format('d/m/Y') }}
                        @if($row['terlambat'])
                            {{-- Hari kalender sejak jadwal kirim lewat --}}
                            @php $hariTelat = max(1, (int) $po->tanggalKirim()->diffInDays(now())); @endphp
                            <span class="ml-1 rounded bg-red-50 px-1.5 py-0.5 text-[10px] font-medium text-red-700 ring-1 ring-inset ring-red-200">{{ $hariTelat }} {{ $hariTelat === 1 ? 'day' : 'days' }} late</span>
                        @endif
                    </x-table.td>
                    <x-table.td class="text-right tabular-nums">{{ number_format($row['order']) }}</x-table.td>
                    <x-table.td class="text-right tabular-nums">{{ number_format($row['transit']) }}</x-table.td>
                    <x-table.td class="text-right tabular-nums">{{ number_format($row['diterima']) }}</x-table.td>
                    <x-table.td class="text-right tabular-nums font-semibold">{{ number_format($row['sisa']) }}</x-table.td>
                    <x-table.td class="whitespace-nowrap">
                        <x-badge :variant="['not_shipped' => 'danger', 'in_transit' => 'warning', 'partial' => 'brand'][$row['kondisi']]" dot>
                            {{ \App\Livewire\Admin\OutstandingPoList::KONDISI_LABEL[$row['kondisi']] }}
                        </x-badge>
                    </x-table.td>
                    <x-table.td class="whitespace-nowrap">
                        <x-icon-button wire:click="lihat({{ $po->id }})" title="Detail per item">
                            <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                        </x-icon-button>
                    </x-table.td>
                </x-table.row>
            @empty
                <tr>
                    <td colspan="11" class="py-8 text-center text-xs text-slate-500">
                        {{ $search !== '' || $kondisi !== '' || $overdue ? 'No PO matches the filter' : 'All signed POs have been fully received' }}
                    </td>
                </tr>
            @endforelse
        </x-table>
    </div>

    @if($rows->hasPages())
        <div class="pt-4 shrink-0">{{ $rows->links() }}</div>
    @endif

    {{-- Detail per item + daftar SJ PO tersebut --}}
    @if($detail)
        @php $po = $detail['po']; @endphp
        <div class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4" wire:key="outstanding-detail-{{ $po->id }}"
             x-data x-on:keydown.escape.window="$wire.tutup()">
            <div class="bg-white rounded-xl shadow-2xl w-full max-w-4xl max-h-[90vh] flex flex-col" x-on:click.outside="$wire.tutup()">
                <div class="bg-gradient-to-r from-[#364e4c] to-[#2f4240] text-white px-6 py-4 rounded-t-xl shrink-0">
                    <h3 class="text-lg font-bold">{{ $po->nomor_po }}</h3>
                    <p class="text-sm text-white/80">{{ $po->namaSupplier() }} · PO {{ $po->tanggal_po->format('d/m/Y') }} · due {{ $po->tanggalKirim()->format('d/m/Y') }}</p>
                </div>
                <div class="p-6 space-y-5 overflow-y-auto text-sm">
                    <x-table max-height="max-h-[40vh]">
                        <x-slot name="head">
                            <tr>
                                <x-table.th>Item</x-table.th>
                                <x-table.th>Unit</x-table.th>
                                <x-table.th class="text-right">Ordered</x-table.th>
                                <x-table.th class="text-right">Awaiting Receipt</x-table.th>
                                <x-table.th class="text-right">Received</x-table.th>
                                <x-table.th class="text-right">Not Shipped</x-table.th>
                            </tr>
                        </x-slot>
                        @foreach($po->items as $item)
                            <x-table.row wire:key="outstanding-item-{{ $item->id }}">
                                <x-table.td>
                                    <div class="font-medium text-slate-900">{{ $item->nama_barang }}</div>
                                    <div class="text-slate-500">{{ $item->kode_barang }}</div>
                                </x-table.td>
                                <x-table.td>{{ $item->satuan }}</x-table.td>
                                <x-table.td class="text-right tabular-nums">{{ number_format($item->qty) }}</x-table.td>
                                <x-table.td class="text-right tabular-nums">{{ number_format($item->qtyDalamPengiriman()) }}</x-table.td>
                                <x-table.td class="text-right tabular-nums">{{ number_format($item->qtyDiterima()) }}</x-table.td>
                                <x-table.td class="text-right tabular-nums font-semibold">{{ number_format($item->sisaKirim()) }}</x-table.td>
                            </x-table.row>
                        @endforeach
                    </x-table>

                    @php $sjPo = $po->items->flatMap->deliveryItems->pluck('delivery')->unique('id')->sortByDesc('id'); @endphp
                    <div>
                        <h4 class="text-sm font-semibold text-slate-900 mb-2">Delivery notes for this PO</h4>
                        @forelse($sjPo as $sj)
                            <div class="flex items-center justify-between gap-3 py-1.5 border-b border-slate-100 last:border-0">
                                <span class="font-medium">{{ $sj->nomor_sj }}</span>
                                <span class="text-slate-500 tabular-nums">{{ $sj->tanggal_kirim->format('d/m/Y') }}</span>
                                <x-badge :variant="\App\Models\Delivery::STATUS_BADGE[$sj->status] ?? 'default'" dot>
                                    {{ \App\Models\Delivery::STATUS_LABEL[$sj->status] ?? $sj->status }}
                                </x-badge>
                            </div>
                        @empty
                            <p class="text-xs text-slate-500">The supplier has not created any delivery note for this PO.</p>
                        @endforelse
                    </div>
                </div>
                <div class="px-6 pb-6 flex justify-end shrink-0">
                    <button type="button" wire:click="tutup" class="px-4 py-2 rounded-md text-sm font-medium border border-slate-300 text-slate-700 hover:bg-slate-50">Close</button>
                </div>
            </div>
        </div>
    @endif
</div>
