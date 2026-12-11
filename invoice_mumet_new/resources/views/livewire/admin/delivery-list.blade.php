<div class="flex-1 flex flex-col">
    {{-- Toolbar --}}
    <div class="pb-4 flex flex-col sm:flex-row gap-3 sm:items-center sm:justify-between shrink-0">
        <h3 class="text-lg font-semibold text-slate-900">Surat Jalan</h3>
        <div class="flex flex-col sm:flex-row gap-2 sm:items-center">
            <select wire:model.live="status" class="border-gray-300 rounded-md shadow-sm text-sm focus:border-[#364e4c] focus:ring focus:ring-[#364e4c] focus:ring-opacity-20">
                <option value="">All statuses</option>
                @foreach($general ? \App\Models\GeneralDelivery::STATUS_LABEL : \App\Models\Delivery::STATUS_LABEL as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
            <x-per-page-select id="deliveryPerPage" wire:model.live="perPage" />
            <x-search-input placeholder="{{ $general ? 'Search SJ / PO / department / supplier...' : 'Search SJ / PO number / supplier...' }}" />
        </div>
    </div>

    {{-- Jenis SJ: PO Warehouse (scan gudang) / PO General (konfirmasi department) --}}
    <div class="mb-3 border-b border-slate-200 shrink-0">
        <nav class="flex gap-1 -mb-px">
            @foreach(['warehouse' => 'PO Warehouse', 'general' => 'PO General'] as $key => $label)
                <button type="button" wire:click="pilihJenis('{{ $key }}')" wire:key="jenis-{{ $key }}"
                        @class([
                            'px-4 py-2 text-sm font-medium border-b-2 whitespace-nowrap transition',
                            'border-[#364e4c] text-[#364e4c]' => $jenis === $key,
                            'border-transparent text-slate-500 hover:text-slate-700' => $jenis !== $key,
                        ])>
                    {{ $label }}
                    @if($menunggu[$key] > 0)
                        <span class="ml-1 inline-flex items-center justify-center min-w-5 h-5 px-1.5 rounded-full bg-amber-100 text-amber-800 text-xs font-semibold" title="Belum diterima / dikonfirmasi">{{ $menunggu[$key] }}</span>
                    @endif
                </button>
            @endforeach
        </nav>
    </div>

    @if($general)
        @include('livewire.admin.partials.delivery-list-general')
    @else

    <div wire:loading.class="opacity-60 pointer-events-none" wire:target="search,status,perPage,gotoPage,nextPage,previousPage" class="transition-opacity">
        <x-table>
            <x-slot name="head">
                <tr>
                    <x-table.th class="w-10 text-center">#</x-table.th>
                    <x-table.th>SJ Number</x-table.th>
                    <x-table.th>PO Number</x-table.th>
                    <x-table.th>Supplier</x-table.th>
                    <x-table.th>Ship Date</x-table.th>
                    <x-table.th class="text-right">Qty Shipped</x-table.th>
                    <x-table.th class="text-right">Qty Received</x-table.th>
                    <x-table.th>Status</x-table.th>
                    <x-table.th>Received At</x-table.th>
                    <x-table.th class="w-20">Action</x-table.th>
                </tr>
            </x-slot>

            @forelse($deliveries as $delivery)
                <x-table.row wire:key="delivery-{{ $delivery->id }}">
                    <x-table.td class="bg-slate-50 text-center text-slate-500 tabular-nums">{{ $deliveries->firstItem() + $loop->index }}</x-table.td>
                    <x-table.td class="whitespace-nowrap font-medium text-slate-900">{{ $delivery->nomor_sj }}</x-table.td>
                    <x-table.td class="whitespace-nowrap">{{ $delivery->po->nomor_po }}</x-table.td>
                    <x-table.td class="whitespace-nowrap">{{ $delivery->namaSupplier() }}</x-table.td>
                    <x-table.td class="whitespace-nowrap tabular-nums">{{ $delivery->tanggal_kirim->format('d/m/Y') }}</x-table.td>
                    <x-table.td class="text-right tabular-nums">{{ number_format($delivery->items_sum_qty_kirim) }}</x-table.td>
                    <x-table.td class="text-right tabular-nums">{{ $delivery->sudahDiterima() ? number_format($delivery->items_sum_qty_terima) : '-' }}</x-table.td>
                    <x-table.td class="whitespace-nowrap">
                        <x-badge :variant="\App\Models\Delivery::STATUS_BADGE[$delivery->status] ?? 'default'" dot>
                            {{ \App\Models\Delivery::STATUS_LABEL[$delivery->status] ?? $delivery->status }}
                        </x-badge>
                    </x-table.td>
                    <x-table.td class="whitespace-nowrap tabular-nums">{{ $delivery->tanggal_terima?->format('d/m/Y H:i') ?? '-' }}</x-table.td>
                    <x-table.td class="whitespace-nowrap">
                        <div class="flex items-center gap-0.5">
                            <x-icon-button wire:click="lihat({{ $delivery->id }})" title="Detail">
                                <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                            </x-icon-button>
                            <a href="{{ route('admin.delivery.print', $delivery) }}" target="_blank" title="Print SJ" aria-label="Print SJ"
                               class="inline-flex size-6 items-center justify-center rounded text-slate-500 hover:bg-slate-100 hover:text-slate-900">
                                <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" /></svg>
                            </a>
                        </div>
                    </x-table.td>
                </x-table.row>
            @empty
                <tr>
                    <td colspan="10" class="py-8 text-center text-xs text-slate-500">
                        {{ $search !== '' || $status !== '' ? 'No delivery note matches the filter' : 'No delivery note yet' }}
                    </td>
                </tr>
            @endforelse
        </x-table>
    </div>

    @if($deliveries->hasPages())
        <div class="pt-4 shrink-0">{{ $deliveries->links() }}</div>
    @endif

    {{-- Detail SJ: qty kirim vs qty diterima gudang --}}
    @if($detail)
        <div class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4" wire:key="detail-{{ $detail->id }}"
             x-data x-on:keydown.escape.window="$wire.tutup()">
            <div class="bg-white rounded-xl shadow-2xl w-full max-w-3xl max-h-[90vh] flex flex-col" x-on:click.outside="$wire.tutup()">
                <div class="bg-gradient-to-r from-[#364e4c] to-[#2f4240] text-white px-6 py-4 rounded-t-xl shrink-0 flex items-start justify-between gap-4">
                    <div>
                        <h3 class="text-lg font-bold">{{ $detail->nomor_sj }}</h3>
                        <p class="text-sm text-white/80">PO {{ $detail->po->nomor_po }} · {{ $detail->namaSupplier() }}</p>
                    </div>
                    <x-badge :variant="\App\Models\Delivery::STATUS_BADGE[$detail->status] ?? 'default'" dot>
                        {{ \App\Models\Delivery::STATUS_LABEL[$detail->status] ?? $detail->status }}
                    </x-badge>
                </div>
                <div class="p-6 space-y-4 overflow-y-auto text-sm">
                    <dl class="grid grid-cols-2 gap-3">
                        <div><dt class="text-xs text-slate-500">Ship Date</dt><dd class="font-medium">{{ $detail->tanggal_kirim->format('d/m/Y') }}</dd></div>
                        <div><dt class="text-xs text-slate-500">Received</dt><dd class="font-medium">{{ $detail->tanggal_terima?->format('d/m/Y H:i') ?? '-' }}{{ $detail->diterima_oleh ? ' · ' . $detail->diterima_oleh : '' }}</dd></div>
                    </dl>
                    @if($detail->catatan)
                        <p class="text-slate-600"><span class="text-xs text-slate-500">Note:</span> {{ $detail->catatan }}</p>
                    @endif

                    <x-table max-height="max-h-[50vh]">
                        <x-slot name="head">
                            <tr>
                                <x-table.th>Item</x-table.th>
                                <x-table.th>Unit</x-table.th>
                                <x-table.th class="text-right">Shipped</x-table.th>
                                <x-table.th class="text-right">Received</x-table.th>
                                <x-table.th class="text-right">Difference</x-table.th>
                            </tr>
                        </x-slot>
                        @foreach($detail->items as $item)
                            @php $selisih = $detail->sudahDiterima() ? $item->qty_terima - $item->qty_kirim : null; @endphp
                            <x-table.row wire:key="detail-item-{{ $item->id }}">
                                <x-table.td>
                                    <div class="font-medium text-slate-900">{{ $item->nama_barang }}</div>
                                    <div class="text-slate-500">{{ $item->kode_barang }}</div>
                                </x-table.td>
                                <x-table.td>{{ $item->satuan }}</x-table.td>
                                <x-table.td class="text-right tabular-nums">{{ number_format($item->qty_kirim) }}</x-table.td>
                                <x-table.td class="text-right tabular-nums">{{ $detail->sudahDiterima() ? number_format($item->qty_terima) : '-' }}</x-table.td>
                                <x-table.td class="text-right tabular-nums {{ $selisih < 0 ? 'text-red-600 font-semibold' : '' }}">
                                    {{ $selisih === null ? '-' : ($selisih === 0 ? '0' : number_format($selisih)) }}
                                </x-table.td>
                            </x-table.row>
                        @endforeach
                    </x-table>
                </div>
                <div class="px-6 pb-6 flex justify-end shrink-0">
                    <button type="button" wire:click="tutup" class="px-4 py-2 rounded-md text-sm font-medium border border-slate-300 text-slate-700 hover:bg-slate-50">Close</button>
                </div>
            </div>
        </div>
    @endif
    @endif
</div>
