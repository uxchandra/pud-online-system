{{-- Tahap a: daftar PB yang punya item siap PO. Tahap b: item PB terpilih, dipecah per supplier. --}}
<div class="flex-1 flex flex-col gap-4">
    @if(! $pbTerpilih)
        {{-- ===== Tahap a: pilih PB ===== --}}
        <div class="flex flex-col sm:flex-row gap-3 sm:items-center sm:justify-between">
            <div>
                <a href="{{ route('admin.po-warehouse.index') }}" wire:navigate class="text-sm text-slate-600 hover:text-[#364e4c]">&larr; Back to PO Warehouse</a>
                <h3 class="text-lg font-semibold text-slate-900 mt-1">Select PB for Purchase Order</h3>
            </div>
            <x-search-input placeholder="Search PB number / item / supplier..." />
        </div>

        <div wire:loading.class="opacity-60 pointer-events-none" wire:target="search,gotoPage,nextPage,previousPage,bukaPb" class="transition-opacity">
            <x-table>
                <x-slot name="head">
                    <tr>
                        <x-table.th class="w-10 text-center">#</x-table.th>
                        <x-table.th>PB No</x-table.th>
                        <x-table.th>Request Date</x-table.th>
                        <x-table.th>Created By</x-table.th>
                        <x-table.th>Status</x-table.th>
                        <x-table.th class="w-24"></x-table.th>
                    </tr>
                </x-slot>

                @forelse($pbs as $row)
                    <x-table.row wire:key="pb-{{ $row->id }}" class="cursor-pointer" wire:click="bukaPb({{ $row->id }})">
                        <x-table.td class="bg-slate-50 text-center text-slate-500 tabular-nums">{{ $pbs->firstItem() + $loop->index }}</x-table.td>
                        <x-table.td class="whitespace-nowrap font-medium text-slate-900">{{ $row->nomor_pb }}</x-table.td>
                        <x-table.td class="whitespace-nowrap tabular-nums">{{ $row->tanggal_pengajuan?->format('d/m/Y H:i') }}</x-table.td>
                        <x-table.td class="whitespace-nowrap">{{ $row->dibuat_oleh ?: '-' }}</x-table.td>
                        <x-table.td class="whitespace-nowrap">
                            <x-badge :variant="\App\Models\PbWarehouse::STATUS_BADGE[$row->status] ?? 'default'" dot>
                                {{ \App\Models\PbWarehouse::STATUS_LABEL[$row->status] ?? $row->status }}
                            </x-badge>
                        </x-table.td>
                        <x-table.td class="whitespace-nowrap text-right">
                            <button type="button" wire:click.stop="bukaPb({{ $row->id }})"
                                    class="px-3 py-1 rounded-md text-xs font-medium bg-[#364e4c] hover:bg-[#2f4240] text-white">
                                Select &rarr;
                            </button>
                        </x-table.td>
                    </x-table.row>
                @empty
                    <tr>
                        <td colspan="6" class="py-12 text-center text-sm text-slate-500">
                            {{ $search !== '' ? 'No PB matches your search.' : 'No approved PB waiting for a PO.' }}
                        </td>
                    </tr>
                @endforelse
            </x-table>
        </div>

        @if($pbs->hasPages())
            <div>{{ $pbs->links() }}</div>
        @endif
    @else
        {{-- ===== Tahap b: pilih item PB, dipecah per supplier ===== --}}
        {{-- Pilihan item disimpan di $wire.dipilih (tanpa request sampai tombol Lanjut ditekan) --}}
        <div class="flex flex-col gap-4" wire:key="pb-detail-{{ $pbTerpilih->id }}" x-data="{
                pilih: $wire.entangle('dipilih'),
                semua(ids, on) {
                    ids = ids.map(String);
                    this.pilih = on ? [...new Set([...this.pilih, ...ids])] : this.pilih.filter(id => ! ids.includes(id));
                },
                semuaTerpilih(ids) { return ids.length && ids.every(id => this.pilih.includes(String(id))) },
            }">
            <div class="flex flex-col sm:flex-row gap-3 sm:items-center sm:justify-between">
                <div>
                    <button type="button" wire:click="kembaliKeDaftar" class="text-sm text-slate-600 hover:text-[#364e4c]">&larr; Back to PB list</button>
                    <h3 class="text-lg font-semibold text-slate-900 mt-1">
                        {{ $pbTerpilih->nomor_pb }}
                        <span class="text-sm font-normal text-slate-500">· {{ $pbTerpilih->tanggal_pengajuan?->format('d/m/Y') }} · {{ $pbTerpilih->dibuat_oleh ?: '-' }}</span>
                    </h3>
                </div>
                <x-search-input placeholder="Search item / supplier..." />
            </div>

            <div wire:loading.class="opacity-60" wire:target="search" class="flex flex-col gap-4 transition-opacity">
                @forelse($grup as $supplier => $items)
                    @php $ids = $items->pluck('id')->all(); @endphp
                    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden" wire:key="grup-{{ md5($supplier) }}">
                        <label class="flex items-center gap-3 px-4 py-3 bg-slate-50 border-b border-slate-200 cursor-pointer">
                            <input type="checkbox" class="rounded border-gray-300 text-[#364e4c] focus:ring-[#364e4c]"
                                   :checked="semuaTerpilih(@js($ids))" x-on:change="semua(@js($ids), $event.target.checked)">
                            <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                            </svg>
                            <span class="font-semibold text-slate-900">{{ $supplier }}</span>
                            <span class="text-xs text-slate-500">{{ $items->count() }} item</span>
                        </label>
                        <x-table>
                            <x-slot name="head">
                                <tr>
                                    <x-table.th class="w-10"></x-table.th>
                                    <x-table.th>Code</x-table.th>
                                    <x-table.th>Item</x-table.th>
                                    <x-table.th class="text-right">Approved Qty</x-table.th>
                                    <x-table.th class="text-right">Price (Warehouse)</x-table.th>
                                </tr>
                            </x-slot>
                            @foreach($items as $item)
                                <x-table.row wire:key="item-{{ $item->id }}" class="cursor-pointer" x-on:click="if ($event.target.tagName !== 'INPUT') semua([{{ $item->id }}], ! pilih.includes('{{ $item->id }}'))">
                                    <x-table.td class="text-center">
                                        <input type="checkbox" value="{{ $item->id }}" x-model="pilih" class="rounded border-gray-300 text-[#364e4c] focus:ring-[#364e4c]">
                                    </x-table.td>
                                    <x-table.td class="whitespace-nowrap">{{ $item->kode_barang ?: '-' }}</x-table.td>
                                    <x-table.td>{{ $item->nama_barang }}</x-table.td>
                                    <x-table.td class="text-right tabular-nums whitespace-nowrap">{{ $item->qty_disetujui }} {{ $item->satuan }}</x-table.td>
                                    <x-table.td class="text-right tabular-nums whitespace-nowrap">
                                        {{ $item->harga_gudang !== null ? 'Rp ' . number_format($item->harga_gudang, 0, ',', '.') : '-' }}
                                    </x-table.td>
                                </x-table.row>
                            @endforeach
                        </x-table>
                    </div>
                @empty
                    <div class="bg-white rounded-xl border border-slate-200 px-6 py-12 text-center text-sm text-slate-500">
                        {{ $search !== '' ? 'No items match your search.' : 'No items in this PB are waiting for a PO.' }}
                    </div>
                @endforelse
            </div>

            {{-- Bar aksi menempel di bawah --}}
            <div class="sticky bottom-0 bg-white/95 backdrop-blur border-t border-slate-200 -mx-4 sm:-mx-6 lg:-mx-8 px-4 sm:px-6 lg:px-8 py-3 flex items-center justify-between gap-3">
                <span class="text-sm text-slate-600"><b x-text="pilih.length"></b> item selected</span>
                <button type="button" wire:click="lanjut" x-bind:disabled="! pilih.length" wire:loading.attr="disabled"
                        class="px-4 py-2 rounded-md text-sm font-medium bg-[#364e4c] hover:bg-[#2f4240] text-white disabled:opacity-50 disabled:cursor-not-allowed">
                    Continue to Create PO &rarr;
                </button>
            </div>
        </div>
    @endif

    <div x-on:po-notif.window="Swal.fire({ icon: $event.detail.type, text: $event.detail.message, confirmButtonColor: '#364e4c' })"></div>
</div>
