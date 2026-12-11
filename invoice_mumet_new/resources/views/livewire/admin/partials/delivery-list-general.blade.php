{{-- Delivery > Surat Jalan, tab PO General: pemantauan SJ yang dikonfirmasi department penerima (bukan gudang) --}}
@php $fmt = fn ($n) => $n === null ? '-' : rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ','); @endphp

<p class="pb-3 text-xs text-slate-500 shrink-0">
    Goods are delivered to the requesting department and confirmed by its department admin in <span class="font-medium text-slate-700">Penerimaan Barang</span>. This tab is for monitoring.
</p>

<div wire:loading.class="opacity-60 pointer-events-none" wire:target="search,status,perPage,pilihJenis,gotoPage,nextPage,previousPage" class="transition-opacity">
    <x-table>
        <x-slot name="head">
            <tr>
                <x-table.th class="w-10 text-center">#</x-table.th>
                <x-table.th>SJ Number</x-table.th>
                <x-table.th>PO / PB</x-table.th>
                <x-table.th>Department</x-table.th>
                <x-table.th>Supplier</x-table.th>
                <x-table.th>Ship Date</x-table.th>
                <x-table.th class="text-right">Qty Shipped</x-table.th>
                <x-table.th class="text-right">Qty Received</x-table.th>
                <x-table.th>Status</x-table.th>
                <x-table.th>Confirmation</x-table.th>
                <x-table.th class="w-20">Action</x-table.th>
            </tr>
        </x-slot>

        @forelse($deliveries as $sj)
            @php $hariMenunggu = $sj->menungguKonfirmasi() ? (int) $sj->tanggal_kirim->startOfDay()->diffInDays(now()->startOfDay()) : null; @endphp
            <x-table.row wire:key="gsj-{{ $sj->id }}">
                <x-table.td class="bg-slate-50 text-center text-slate-500 tabular-nums">{{ $deliveries->firstItem() + $loop->index }}</x-table.td>
                <x-table.td class="whitespace-nowrap font-medium text-slate-900">{{ $sj->nomor_sj }}</x-table.td>
                <x-table.td class="whitespace-nowrap">
                    <div>{{ $sj->purchaseOrder->po_number }}</div>
                    <div class="text-xs text-slate-500">{{ $sj->purchaseOrder->pbGeneral?->nomor ?? '-' }}</div>
                </x-table.td>
                <x-table.td class="whitespace-nowrap">{{ $sj->purchaseOrder->pbGeneral?->department?->name ?? '-' }}</x-table.td>
                <x-table.td class="whitespace-nowrap">{{ $sj->namaSupplier() }}</x-table.td>
                <x-table.td class="whitespace-nowrap tabular-nums">{{ $sj->tanggal_kirim->format('d/m/Y') }}</x-table.td>
                <x-table.td class="text-right tabular-nums">{{ $fmt($sj->items_sum_qty_kirim) }}</x-table.td>
                <x-table.td class="text-right tabular-nums">{{ $sj->sudahDiterima() ? $fmt($sj->items_sum_qty_terima) : '-' }}</x-table.td>
                <x-table.td class="whitespace-nowrap">
                    <x-badge :variant="\App\Models\GeneralDelivery::STATUS_BADGE[$sj->status] ?? 'default'" dot>
                        {{ \App\Models\GeneralDelivery::STATUS_LABEL[$sj->status] ?? $sj->status }}
                    </x-badge>
                </x-table.td>
                <x-table.td class="whitespace-nowrap">
                    @if($hariMenunggu !== null)
                        <span @class(['text-xs font-medium', 'text-red-600' => $hariMenunggu >= 3, 'text-amber-700' => $hariMenunggu < 3])>
                            {{ $hariMenunggu === 0 ? 'Shipped today' : "Waiting {$hariMenunggu} day(s)" }}
                        </span>
                    @elseif($sj->tanggal_terima)
                        <div class="tabular-nums">{{ $sj->tanggal_terima->format('d/m/Y H:i') }}</div>
                        <div class="text-xs text-slate-500">{{ $sj->penerima?->name ?? '-' }}</div>
                    @else
                        <span class="text-slate-400">-</span>
                    @endif
                </x-table.td>
                <x-table.td class="whitespace-nowrap">
                    <div class="flex items-center gap-0.5">
                        <x-icon-button wire:click="lihat({{ $sj->id }})" title="Detail">
                            <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                        </x-icon-button>
                        @if($sj->status !== \App\Models\GeneralDelivery::STATUS_CANCELLED)
                            <a href="{{ route('admin.delivery.general.print', $sj) }}" target="_blank" title="Print SJ" aria-label="Print SJ"
                               class="inline-flex size-6 items-center justify-center rounded text-slate-500 hover:bg-slate-100 hover:text-slate-900">
                                <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" /></svg>
                            </a>
                        @endif
                    </div>
                </x-table.td>
            </x-table.row>
        @empty
            <tr>
                <td colspan="11" class="py-8 text-center text-xs text-slate-500">
                    {{ $search !== '' || $status !== '' ? 'No delivery note matches the filter' : 'No PO General delivery note yet' }}
                </td>
            </tr>
        @endforelse
    </x-table>
</div>

@if($deliveries->hasPages())
    <div class="pt-4 shrink-0">{{ $deliveries->links() }}</div>
@endif

{{-- Detail SJ PO General --}}
@if($detail)
    <div class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4" wire:key="gdetail-{{ $detail->id }}"
         x-data x-on:keydown.escape.window="$wire.tutup()">
        <div class="bg-white rounded-xl shadow-2xl w-full max-w-3xl max-h-[90vh] flex flex-col" x-on:click.outside="$wire.tutup()">
            <div class="bg-gradient-to-r from-[#364e4c] to-[#2f4240] text-white px-6 py-4 rounded-t-xl shrink-0 flex items-start justify-between gap-4">
                <div>
                    <h3 class="text-lg font-bold">{{ $detail->nomor_sj }}</h3>
                    <p class="text-sm text-white/80">PO {{ $detail->purchaseOrder->po_number }} · {{ $detail->namaSupplier() }}</p>
                </div>
                <x-badge :variant="\App\Models\GeneralDelivery::STATUS_BADGE[$detail->status] ?? 'default'" dot>
                    {{ \App\Models\GeneralDelivery::STATUS_LABEL[$detail->status] ?? $detail->status }}
                </x-badge>
            </div>
            <div class="p-6 space-y-4 overflow-y-auto text-sm">
                <dl class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <div><dt class="text-xs text-slate-500">Department</dt><dd class="font-medium">{{ $detail->purchaseOrder->pbGeneral?->department?->name ?? '-' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">PB</dt><dd class="font-medium">{{ $detail->purchaseOrder->pbGeneral?->nomor ?? '-' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Ship Date</dt><dd class="font-medium">{{ $detail->tanggal_kirim->format('d/m/Y') }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Confirmed</dt><dd class="font-medium">{{ $detail->tanggal_terima?->format('d/m/Y H:i') ?? '-' }}{{ $detail->penerima ? ' · ' . $detail->penerima->name : '' }}</dd></div>
                </dl>
                @if($detail->catatan)
                    <p class="text-slate-600"><span class="text-xs text-slate-500">Supplier note:</span> {{ $detail->catatan }}</p>
                @endif
                @if($detail->catatan_terima)
                    <p @class(['rounded-md px-3 py-2', 'bg-red-50 text-red-800' => $detail->status === 'rejected', 'bg-amber-50 text-amber-900' => $detail->status !== 'rejected'])>
                        <span class="font-medium">{{ $detail->status === 'rejected' ? 'Rejection reason' : 'Receiving note' }}:</span> {{ $detail->catatan_terima }}
                    </p>
                @endif
                @if($detail->foto_sj)
                    <a href="{{ route('admin.delivery.general.foto', $detail) }}" target="_blank" class="inline-block text-[#364e4c] font-medium underline underline-offset-2">View signed SJ photo</a>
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
                        @php $selisih = $detail->sudahDiterima() ? round($item->qty_terima - $item->qty_kirim, 2) : null; @endphp
                        <x-table.row wire:key="gdetail-item-{{ $item->id }}">
                            <x-table.td>
                                <div class="font-medium text-slate-900">{{ $item->nama_barang }}</div>
                                <div class="text-slate-500">{{ $item->kode_barang }}</div>
                            </x-table.td>
                            <x-table.td>{{ $item->satuan }}</x-table.td>
                            <x-table.td class="text-right tabular-nums">{{ $fmt($item->qty_kirim) }}</x-table.td>
                            <x-table.td class="text-right tabular-nums">{{ $detail->sudahDiterima() ? $fmt($item->qty_terima) : '-' }}</x-table.td>
                            <x-table.td class="text-right tabular-nums {{ $selisih < 0 ? 'text-red-600 font-semibold' : '' }}">{{ $fmt($selisih) }}</x-table.td>
                        </x-table.row>
                    @endforeach
                </x-table>
            </div>
            <div class="px-6 pb-6 flex justify-end gap-2 shrink-0">
                @if($detail->menungguKonfirmasi() && $bisaKonfirmasi)
                    {{-- Cadangan bila admin department berhalangan --}}
                    <a href="{{ route('admin.penerimaan.index', ['search' => $detail->nomor_sj]) }}" wire:navigate
                       class="px-4 py-2 rounded-md text-sm font-medium bg-[#364e4c] hover:bg-[#2f4240] text-white">Confirm on behalf of department</a>
                @endif
                <button type="button" wire:click="tutup" class="px-4 py-2 rounded-md text-sm font-medium border border-slate-300 text-slate-700 hover:bg-slate-50">Close</button>
            </div>
        </div>
    </div>
@endif
