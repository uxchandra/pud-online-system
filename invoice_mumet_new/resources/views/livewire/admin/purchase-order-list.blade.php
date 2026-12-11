@php
    $tabs = ['all' => 'All'] + \App\Models\PurchaseOrder::TAHAP;
    $statusInvoice = fn ($inv) => $inv->status ?? $inv->ticket?->status;
    $adaFilter = $search !== '' || $filterDept !== '' || $filterSupplier !== '';
    $selectClass = 'border-gray-300 rounded-md shadow-sm text-sm py-2 pl-3 pr-8 focus:border-[#364e4c] focus:ring focus:ring-[#364e4c] focus:ring-opacity-20';
@endphp

<div class="flex-1 flex flex-col">
    {{-- Toolbar --}}
    <div class="pb-3 flex flex-col sm:flex-row gap-3 sm:items-center sm:justify-between shrink-0">
        <h3 class="text-lg font-semibold text-slate-900">Purchase Order General</h3>
        <div class="flex flex-col sm:flex-row gap-2 sm:items-center">
            <x-per-page-select id="poPerPage" wire:model.live="perPage" />
            <x-search-input placeholder="Search PO / PB number / supplier..." />
            @if($bolehBuat)
            <a href="{{ route('admin.purchase-orders.create') }}" wire:navigate class="bg-[#364e4c] hover:bg-[#2f4240] text-white px-4 py-2 rounded-md font-medium text-sm whitespace-nowrap text-center">
                Create PO
            </a>
            @endif
        </div>
    </div>

    {{-- Filter department & supplier --}}
    <div class="pb-3 flex flex-col sm:flex-row gap-2 sm:items-center shrink-0">
        @if($departments->isNotEmpty())
        <select wire:model.live="filterDept" aria-label="Filter department" class="{{ $selectClass }} sm:w-56">
            <option value="">All departments</option>
            @foreach($departments as $d)
                <option value="{{ $d->id }}">{{ $d->name }}</option>
            @endforeach
            <option value="none">Without PB General</option>
        </select>
        @endif
        <x-searchable-select wire:model.live="filterSupplier" class="sm:w-72"
                             :options="array_merge([['id' => '', 'label' => 'All suppliers']], $supplierFilter)"
                             placeholder="All suppliers" />
        @if($adaFilter)
            <button type="button" wire:click="resetFilter" class="text-sm font-medium text-slate-500 hover:text-[#364e4c] whitespace-nowrap px-2">
                Reset filter
            </button>
        @endif
    </div>

    {{-- Tab tahap PO: dari draft sampai dibayar (sama seperti PO Warehouse) --}}
    <div class="mb-3 border-b border-slate-200 overflow-x-auto shrink-0">
        <nav class="flex gap-1 -mb-px">
            @foreach($tabs as $key => $label)
                <button type="button" wire:click="pilihTab('{{ $key }}')" wire:key="tab-{{ $key }}"
                        @class([
                            'flex items-center gap-2 whitespace-nowrap border-b-2 px-4 py-2 text-sm font-medium transition-colors',
                            'border-[#364e4c] text-[#364e4c]' => $tabAktif === $key,
                            'border-transparent text-slate-500 hover:text-slate-800 hover:border-slate-300' => $tabAktif !== $key,
                        ])>
                    {{ $label }}
                    <span @class([
                        'rounded-full px-2 py-0.5 text-xs tabular-nums',
                        'bg-[#364e4c] text-white' => $tabAktif === $key,
                        'bg-slate-100 text-slate-600' => $tabAktif !== $key,
                    ])>{{ $jumlah[$key] ?? 0 }}</span>
                </button>
            @endforeach
        </nav>
    </div>

    <div wire:loading.class="opacity-60 pointer-events-none" wire:target="search,pilihTab,perPage,filterDept,filterSupplier,resetFilter,gotoPage,nextPage,previousPage,close,delete,release,batalkan" class="transition-opacity">
        <x-table>
            <x-slot name="head">
                <tr>
                    <x-table.th class="w-10 text-center">#</x-table.th>
                    <x-table.th>PO Number</x-table.th>
                    <x-table.th>Date</x-table.th>
                    <x-table.th>Department</x-table.th>
                    <x-table.th>PB General</x-table.th>
                    <x-table.th>Supplier</x-table.th>
                    @switch($tabAktif)
                        @case('all')
                            <x-table.th>Progress</x-table.th>
                            @break
                        @case('draft')
                        @case('open')
                        @case('cancelled')
                            <x-table.th>Status</x-table.th>
                            @break
                        @case('delivery')
                            <x-table.th>Ticket / Delivery</x-table.th>
                            @break
                        @case('invoice')
                            <x-table.th>Invoice</x-table.th>
                            @break
                        @case('completed')
                            <x-table.th>Invoice</x-table.th>
                            <x-table.th>Paid Date</x-table.th>
                            @break
                    @endswitch
                    <x-table.th class="w-36">Action</x-table.th>
                </tr>
            </x-slot>

            @forelse($pos as $po)
                @php
                    $tahap = $tahapPo[$po->id] ?? null;
                    $invoices = $po->invoices;
                @endphp
                <x-table.row wire:key="po-{{ $po->id }}">
                    <x-table.td class="bg-slate-50 text-center text-slate-500 tabular-nums">{{ $pos->firstItem() + $loop->index }}</x-table.td>
                    <x-table.td class="whitespace-nowrap font-medium">
                        <button type="button" wire:click="lihat({{ $po->id }})" class="text-slate-900 hover:text-[#364e4c] hover:underline underline-offset-2">{{ $po->po_number }}</button>
                    </x-table.td>
                    <x-table.td class="whitespace-nowrap tabular-nums">{{ $po->po_date->format('d/m/Y') }}</x-table.td>
                    <x-table.td class="whitespace-nowrap">{{ $po->pbGeneral?->department?->name ?? '-' }}</x-table.td>
                    <x-table.td class="whitespace-nowrap">
                        @if($po->pbGeneral)
                            <a href="{{ route('admin.permintaan-barang.general.show', $po->pbGeneral) }}" wire:navigate class="text-[#364e4c] hover:underline underline-offset-2">{{ $po->pbGeneral->nomor }}</a>
                        @else
                            <span class="text-slate-400">-</span>
                        @endif
                    </x-table.td>
                    <x-table.td class="whitespace-nowrap">{{ $po->supplier->company->name ?? $po->supplier->name ?? '-' }}</x-table.td>

                    @switch($tabAktif)
                        @case('all')
                            {{-- Stepper: Draft → Open → Delivery → Invoice → Completed --}}
                            @php $posisi = array_search($tahap, \App\Models\PurchaseOrder::LANGKAH, true); @endphp
                            <x-table.td class="whitespace-nowrap">
                                @if($tahap === 'cancelled')
                                    <x-badge variant="danger" dot>Cancelled</x-badge>
                                @else
                                    <div class="flex items-center gap-1" title="{{ \App\Models\PurchaseOrder::TAHAP[$tahap] ?? '-' }}">
                                        @foreach(\App\Models\PurchaseOrder::LANGKAH as $i => $langkah)
                                            @if($i > 0)
                                                <span @class(['h-0.5 w-3', 'bg-[#364e4c]' => $posisi !== false && $i <= $posisi, 'bg-slate-200' => $posisi === false || $i > $posisi])></span>
                                            @endif
                                            <span @class([
                                                'size-2.5 rounded-full',
                                                'bg-[#364e4c]' => $posisi !== false && $i < $posisi,
                                                'bg-[#364e4c] ring-2 ring-[#364e4c]/25' => $posisi !== false && $i === $posisi && $langkah !== 'completed',
                                                'bg-emerald-500 ring-2 ring-emerald-500/25' => $i === $posisi && $langkah === 'completed',
                                                'bg-slate-200' => $posisi === false || $i > $posisi,
                                            ])></span>
                                        @endforeach
                                        <span class="ml-2 text-slate-700">{{ \App\Models\PurchaseOrder::TAHAP[$tahap] ?? '-' }}</span>
                                        @if($po->status === 'closed')
                                            <span class="text-xs text-slate-400">(closed)</span>
                                        @endif
                                    </div>
                                @endif
                            </x-table.td>
                            @break

                        @case('draft')
                            <x-table.td class="whitespace-nowrap"><x-badge variant="warning" dot>Waiting for Release</x-badge></x-table.td>
                            @break

                        @case('open')
                            <x-table.td class="whitespace-nowrap"><x-badge dot>Waiting for supplier invoice</x-badge></x-table.td>
                            @break

                        @case('cancelled')
                            <x-table.td class="whitespace-nowrap"><x-badge variant="danger" dot>Cancelled</x-badge></x-table.td>
                            @break

                        @case('delivery')
                            <x-table.td>
                                <div class="flex flex-col gap-1">
                                    @foreach($invoices->pluck('ticket')->filter()->unique('id') as $t)
                                        <div class="flex items-center gap-2 whitespace-nowrap">
                                            <span>{{ $t->ticket_number }}</span>
                                            <span class="text-xs text-slate-500 tabular-nums">{{ $t->planned_delivery_date?->format('d/m/Y') }}</span>
                                            @if($t->status === 'received')
                                                <x-badge variant="success">Received</x-badge>
                                            @else
                                                <x-badge variant="warning">On Delivery</x-badge>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </x-table.td>
                            @break

                        @case('invoice')
                            <x-table.td>
                                <div class="flex flex-col gap-1">
                                    @foreach($invoices as $inv)
                                        @php $st = $statusInvoice($inv); @endphp
                                        <div class="flex items-center gap-2 whitespace-nowrap">
                                            <span>{{ $inv->invoice_number ?: '-' }}</span>
                                            <x-badge :variant="\App\Models\Invoice::STATUS_BADGE[$st] ?? 'default'">{{ \App\Models\Invoice::STATUS_LABEL[$st] ?? ($st ?: '-') }}</x-badge>
                                        </div>
                                    @endforeach
                                </div>
                            </x-table.td>
                            @break

                        @case('completed')
                            <x-table.td class="whitespace-nowrap">
                                {{ $invoices->pluck('invoice_number')->filter()->implode(', ') ?: '-' }}
                                @if($po->status === 'closed')
                                    <x-badge variant="success" class="ml-1">Closed</x-badge>
                                @endif
                            </x-table.td>
                            <x-table.td class="whitespace-nowrap tabular-nums">{{ optional($invoices->pluck('paid_at')->filter()->max())->format('d/m/Y') ?? '-' }}</x-table.td>
                            @break
                    @endswitch

                    <x-table.td class="whitespace-nowrap">
                        <div class="flex items-center justify-start gap-0.5">
                            <x-icon-button wire:click="lihat({{ $po->id }})" title="Detail">
                                <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                            </x-icon-button>

                            @if($bolehKelola)
                            @if($po->status === 'draft')
                                <x-icon-button title="Release PO"
                                               x-on:click="konfirmasi({ title: @js('Release PO ' . $po->po_number . '?'), text: 'The PO will be visible to the supplier and can be invoiced.', icon: 'question', confirmText: 'Yes, Release' }).then(ok => ok && $wire.release({{ $po->id }}))">
                                    <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5" />
                                    </svg>
                                </x-icon-button>
                            @endif

                            @if($po->status !== 'cancelled')
                                <x-icon-button wire:click="edit({{ $po->id }})" title="Edit">
                                    <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                    </svg>
                                </x-icon-button>
                            @endif

                            @if(in_array($po->status, ['open', 'invoiced'], true))
                                <x-icon-button title="Close PO"
                                               x-on:click="konfirmasi({ title: @js('Close PO ' . $po->po_number . '?'), text: 'A closed PO can no longer be invoiced.', icon: 'question', confirmText: 'Yes, Close' }).then(ok => ok && $wire.close({{ $po->id }}))">
                                    <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                </x-icon-button>
                            @endif

                            @if(in_array($po->status, ['draft', 'open'], true) && $po->invoices_count === 0)
                                <x-icon-button variant="danger" title="Cancel PO"
                                               x-on:click="konfirmasi({ title: @js('Cancel PO ' . $po->po_number . '?'), text: 'The supplier can no longer invoice this PO.', icon: 'warning', variant: 'danger', confirmText: 'Yes, Cancel PO' }).then(ok => ok && $wire.batalkan({{ $po->id }}))">
                                    <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" /></svg>
                                </x-icon-button>
                            @endif

                            @if($po->invoices_count === 0)
                                <x-icon-button variant="danger" title="Delete"
                                               x-on:click="konfirmasi({ title: @js('Delete PO ' . $po->po_number . '?'), icon: 'warning', variant: 'danger', confirmText: 'Yes, Delete' }).then(ok => ok && $wire.delete({{ $po->id }}))">
                                    <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                    </svg>
                                </x-icon-button>
                            @endif
                            @endif
                        </div>
                    </x-table.td>
                </x-table.row>
            @empty
                <tr>
                    <td colspan="{{ $tabAktif === 'completed' ? 9 : 8 }}" class="py-8 text-center text-xs text-slate-500">
                        {{ $adaFilter ? 'No PO matches the filter' : 'No PO in this stage' }}
                    </td>
                </tr>
            @endforelse
        </x-table>
    </div>

    @if($pos->hasPages())
        <div class="pt-4 shrink-0">{{ $pos->links() }}</div>
    @endif

    {{-- Modal Detail PO --}}
    @if($detail)
        @php
            $variant = \App\Models\PurchaseOrder::TAHAP_BADGE[$detailTahap] ?? 'default';
            $label = (\App\Models\PurchaseOrder::TAHAP[$detailTahap] ?? ucfirst($detail->status)) . ($detail->status === 'closed' ? ' (Closed)' : '');
        @endphp
        <div class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4" wire:click.self="tutupDetail" x-on:keydown.escape.window="$wire.tutupDetail()">
            <div class="bg-white rounded-xl shadow-2xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
                <div class="bg-gradient-to-r from-[#364e4c] to-[#2f4240] text-white px-6 py-4 rounded-t-xl flex items-center justify-between sticky top-0 z-10">
                    <div>
                        <h3 class="text-lg font-bold">Purchase Order Detail</h3>
                        <p class="text-sm text-white/80">{{ $detail->po_number }}</p>
                    </div>
                    <button type="button" wire:click="tutupDetail" class="text-white hover:text-gray-200" aria-label="Close">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <div class="p-6 space-y-6">
                    <dl class="grid grid-cols-2 sm:grid-cols-3 gap-4 text-sm">
                        <div><dt class="text-xs uppercase text-slate-500">Supplier</dt><dd class="font-semibold text-slate-900">{{ $detail->supplier->company->name ?? $detail->supplier->name ?? '-' }}</dd></div>
                        <div><dt class="text-xs uppercase text-slate-500">PO Date</dt><dd class="font-semibold text-slate-900">{{ $detail->po_date->format('d M Y') }}</dd></div>
                        <div><dt class="text-xs uppercase text-slate-500">Status</dt><dd><x-badge :variant="$variant" dot>{{ $label }}</x-badge></dd></div>
                        <div><dt class="text-xs uppercase text-slate-500">Department</dt><dd class="font-semibold text-slate-900">{{ $detail->pbGeneral?->department?->name ?? '-' }}</dd></div>
                        <div class="sm:col-span-2"><dt class="text-xs uppercase text-slate-500">PB General</dt>
                            <dd class="font-semibold">
                                @if($detail->pbGeneral)
                                    <a href="{{ route('admin.permintaan-barang.general.show', $detail->pbGeneral) }}" wire:navigate class="text-[#364e4c] hover:underline">{{ $detail->pbGeneral->nomor }}</a>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </dd>
                        </div>
                    </dl>

                    @if($detail->items->isNotEmpty())
                        <div>
                            <h4 class="text-sm font-bold text-slate-900 uppercase mb-3">Items</h4>
                            <div class="overflow-x-auto border border-slate-200 rounded-lg">
                                <table class="min-w-full text-sm">
                                    <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                                        <tr>
                                            <th class="px-3 py-2 text-left">Item</th>
                                            <th class="px-3 py-2 text-left">Unit</th>
                                            <th class="px-3 py-2 text-right">Qty PO</th>
                                            <th class="px-3 py-2 text-right">In Transit</th>
                                            <th class="px-3 py-2 text-right">Received</th>
                                            <th class="px-3 py-2 text-right">Remaining</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @foreach($detail->items as $item)
                                            <tr wire:key="detail-item-{{ $item->id }}">
                                                <td class="px-3 py-2">
                                                    <div class="font-medium text-slate-900">{{ $item->nama_barang }}</div>
                                                    @if($item->kode_barang)<div class="text-xs text-slate-500">{{ $item->kode_barang }}</div>@endif
                                                </td>
                                                <td class="px-3 py-2">{{ $item->satuan }}</td>
                                                <td class="px-3 py-2 text-right tabular-nums">{{ rtrim(rtrim(number_format($item->qty, 2, ',', '.'), '0'), ',') }}</td>
                                                <td class="px-3 py-2 text-right tabular-nums">{{ rtrim(rtrim(number_format($item->qtyDalamPengiriman(), 2, ',', '.'), '0'), ',') }}</td>
                                                <td class="px-3 py-2 text-right tabular-nums text-emerald-700 font-semibold">{{ rtrim(rtrim(number_format($item->qtyDiterima(), 2, ',', '.'), '0'), ',') }}</td>
                                                <td class="px-3 py-2 text-right tabular-nums">{{ rtrim(rtrim(number_format($item->sisaKirim(), 2, ',', '.'), '0'), ',') }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif

                    @if($detail->generalDeliveries->isNotEmpty())
                        <div>
                            <h4 class="text-sm font-bold text-slate-900 uppercase mb-3">Delivery Notes</h4>
                            @foreach($detail->generalDeliveries as $sj)
                                <div class="border rounded-lg p-3 mb-2 flex justify-between items-center gap-4 text-sm" wire:key="detail-sj-{{ $sj->id }}">
                                    <div>
                                        <p class="font-semibold text-slate-900">{{ $sj->nomor_sj }}</p>
                                        <p class="text-xs text-slate-500">Shipped {{ $sj->tanggal_kirim->format('d/m/Y') }}
                                            @if($sj->tanggal_terima) &middot; confirmed {{ $sj->tanggal_terima->format('d/m/Y H:i') }} @endif</p>
                                    </div>
                                    <x-badge :variant="\App\Models\GeneralDelivery::STATUS_BADGE[$sj->status] ?? 'default'" dot>
                                        {{ \App\Models\GeneralDelivery::STATUS_LABEL[$sj->status] ?? $sj->status }}
                                    </x-badge>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if($detail->notes)
                        <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                            <h4 class="text-xs font-bold text-blue-900 uppercase mb-1">Notes</h4>
                            <p class="text-sm text-blue-900">{{ $detail->notes }}</p>
                        </div>
                    @endif

                    <div>
                        <h4 class="text-sm font-bold text-slate-900 uppercase mb-3">Invoice History</h4>
                        @forelse($detail->invoices as $invoice)
                            <div class="border rounded-lg p-3 mb-2 flex justify-between items-center gap-4">
                                <div class="text-sm text-slate-500 space-y-0.5">
                                    @foreach([['Invoice No', $invoice->invoice_file_path, $invoice->invoice_number], ['Tax Invoice No', $invoice->faktur_pajak_file_path, $invoice->tax_invoice_number]] as [$judul, $file, $nomor])
                                        <p>{{ $judul }}:
                                            @if($file)
                                                <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($file) }}" target="_blank" class="text-blue-600 hover:text-blue-800 hover:underline font-semibold">{{ $nomor ?? '-' }}</a>
                                            @else
                                                <span class="font-semibold text-slate-700">{{ $nomor ?? '-' }}</span>
                                            @endif
                                        </p>
                                    @endforeach
                                    @if($invoice->ticket)
                                        <p>Ticket: {{ $invoice->ticket->ticket_number }} &middot; {{ $invoice->ticket->planned_delivery_date?->format('d/m/Y') }}</p>
                                    @endif
                                </div>
                                <p class="text-sm font-bold text-[#364e4c] whitespace-nowrap">Rp {{ number_format((float) $invoice->grand_total, 0, ',', '.') }}</p>
                            </div>
                        @empty
                            <p class="text-sm text-slate-500">No invoice for this PO yet.</p>
                        @endforelse
                    </div>
                </div>

                <div class="bg-slate-50 px-6 py-4 rounded-b-xl flex justify-end border-t border-slate-200">
                    <button type="button" wire:click="tutupDetail" class="px-4 py-2 rounded-md text-sm font-medium border border-slate-300 text-slate-700 hover:bg-white">Close</button>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal Edit PO --}}
    @if($editingId)
        <div class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4" wire:click.self="cancelEdit" x-on:keydown.escape.window="$wire.cancelEdit()">
            <div class="bg-white rounded-xl shadow-2xl max-w-xl w-full">
                <div class="bg-gradient-to-r from-[#364e4c] to-[#2f4240] text-white px-6 py-4 rounded-t-xl flex items-center justify-between">
                    <h3 class="text-lg font-bold">Edit Purchase Order</h3>
                    <button type="button" wire:click="cancelEdit" class="text-white hover:text-gray-200" aria-label="Close">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <form wire:submit="update" class="p-6 space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Supplier <span class="text-red-500">*</span></label>
                        <x-searchable-select wire:model="supplier_id" placeholder="-- Select supplier --" :invalid="$errors->has('supplier_id')"
                                             :options="$suppliers->map(fn ($s) => ['id' => $s->id, 'label' => $s->company->name ?? $s->name])->values()->all()" />
                        @error('supplier_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">PO Number <span class="text-red-500">*</span></label>
                            <input type="text" wire:model="po_number" class="w-full border-gray-300 rounded-lg shadow-sm text-sm focus:border-[#364e4c] focus:ring focus:ring-[#364e4c] focus:ring-opacity-20">
                            @error('po_number') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">PO Date <span class="text-red-500">*</span></label>
                            <input type="date" wire:model="po_date" class="w-full border-gray-300 rounded-lg shadow-sm text-sm focus:border-[#364e4c] focus:ring focus:ring-[#364e4c] focus:ring-opacity-20">
                            @error('po_date') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">PB General <span class="font-normal text-slate-400">(department follows this PB)</span></label>
                        <x-searchable-select wire:model="pb_general_id" placeholder="-- No PB General --" :invalid="$errors->has('pb_general_id')"
                                             :options="array_merge([['id' => '', 'label' => '-- No PB General --']], $pbGeneralOptions)" />
                        @error('pb_general_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        @if($editItems->isNotEmpty())
                            <p class="mt-1 text-xs text-slate-500">Changing the PB replaces all items below with the new PB's items.</p>
                        @endif
                    </div>

                    @if($pb_general_id !== '')
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="block text-sm font-medium text-slate-700">Items <span class="font-normal text-slate-400">(set 0 to remove)</span></label>
                                <button type="button" wire:click="ambilSisaPb" class="text-xs font-medium text-[#364e4c] hover:underline">+ Add remaining PB items</button>
                            </div>
                            <div class="border border-slate-200 rounded-lg divide-y divide-slate-100 max-h-64 overflow-y-auto">
                                @forelse($editItems as $item)
                                    @php $minimal = $item->qtyDalamPengiriman() + $item->qtyDiterima(); @endphp
                                    <div class="px-3 py-2 flex items-center gap-3 text-sm" wire:key="edit-item-{{ $item->id }}">
                                        <div class="flex-1 min-w-0">
                                            <div class="font-medium text-slate-900 truncate">{{ $item->nama_barang }}</div>
                                            <div class="text-xs text-slate-500">{{ $item->kode_barang ?: '-' }}@if($minimal > 0) &middot; shipped {{ $minimal + 0 }}@endif</div>
                                            @error('itemQty.' . $item->id) <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                                        </div>
                                        <input type="number" step="0.01" min="{{ $minimal }}" wire:model="itemQty.{{ $item->id }}"
                                               class="w-24 border-gray-300 rounded-md shadow-sm text-sm py-1 text-right focus:border-[#364e4c] focus:ring-[#364e4c]">
                                        <span class="w-12 text-xs text-slate-500">{{ $item->satuan }}</span>
                                    </div>
                                @empty
                                    <p class="px-3 py-3 text-xs text-slate-500">No items yet. Save to copy items from the selected PB.</p>
                                @endforelse
                            </div>
                            @error('itemQty') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                    @endif

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Notes</label>
                        <textarea wire:model="notes" rows="2" class="w-full border-gray-300 rounded-lg shadow-sm text-sm focus:border-[#364e4c] focus:ring focus:ring-[#364e4c] focus:ring-opacity-20"></textarea>
                        @error('notes') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" wire:click="cancelEdit" class="px-4 py-2 rounded-md text-sm font-medium border border-slate-300 text-slate-700 hover:bg-slate-50">Cancel</button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="update" class="px-4 py-2 rounded-md text-sm font-medium bg-[#364e4c] hover:bg-[#2f4240] text-white disabled:opacity-60">
                            <span wire:loading.remove wire:target="update">Save</span>
                            <span wire:loading wire:target="update">Saving...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <x-toast />
</div>
