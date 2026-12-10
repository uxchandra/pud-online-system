@php
    $input = fn (string $field) => 'w-full rounded-lg shadow-sm text-sm focus:border-[#364e4c] focus:ring focus:ring-[#364e4c] focus:ring-opacity-20 '
        . ($errors->has($field) ? 'border-red-500' : 'border-slate-300');
@endphp

<div class="flex-1 flex flex-col">
    <div class="pb-4 flex flex-col sm:flex-row gap-3 sm:items-center sm:justify-between">
        <div>
            <h3 class="text-lg font-semibold text-slate-900">Item List</h3>
            <p class="text-sm text-slate-500">Master item data: code, name, category, unit and reference price.</p>
        </div>
        <div class="flex flex-col sm:flex-row gap-2">
            <x-search-input placeholder="Search code / name..." />
            <button type="button" wire:click="tambah" class="bg-[#364e4c] hover:bg-[#2f4240] text-white px-4 py-2 rounded-md font-medium text-sm whitespace-nowrap">
                Add Item
            </button>
        </div>
    </div>

    <div class="pb-4 flex flex-col sm:flex-row gap-3 sm:items-center sm:justify-between">
        <x-per-page-select id="barangPerPage" :default="20" wire:model.live="perPage" />
        <select wire:model.live="filterKategori" class="border-gray-300 rounded-md shadow-sm text-sm py-1.5 pl-2 pr-8 focus:border-[#364e4c] focus:ring focus:ring-[#364e4c] focus:ring-opacity-20">
            <option value="">All categories</option>
            @foreach($daftarKategori as $k)
                <option value="{{ $k->id }}">{{ $k->nama }} ({{ $k->kode_po }})</option>
            @endforeach
            <option value="none">Without category</option>
        </select>
    </div>

    <div wire:loading.class="opacity-60 pointer-events-none" wire:target="search,filterKategori,perPage,gotoPage,nextPage,previousPage,hapus" class="transition-opacity">
        <x-table>
            <x-slot name="head">
                <tr>
                    <x-table.th class="w-10 text-center">#</x-table.th>
                    <x-table.th>Item Code</x-table.th>
                    <x-table.th>Item Name</x-table.th>
                    <x-table.th>Category</x-table.th>
                    <x-table.th>Unit</x-table.th>
                    <x-table.th class="text-right">Price</x-table.th>
                    <x-table.th>Note</x-table.th>
                    <x-table.th class="text-center">Status</x-table.th>
                    <x-table.th class="w-20">Action</x-table.th>
                </tr>
            </x-slot>

            @forelse($barang as $b)
                <x-table.row wire:key="barang-{{ $b->id }}">
                    <x-table.td class="bg-slate-50 text-center text-slate-500 tabular-nums">{{ $barang->firstItem() + $loop->index }}</x-table.td>
                    <x-table.td class="whitespace-nowrap font-mono">{{ $b->kode_barang }}</x-table.td>
                    <x-table.td class="min-w-[12rem] font-medium text-slate-900">{{ $b->nama_barang }}</x-table.td>
                    <x-table.td class="whitespace-nowrap">{{ $b->kategori?->nama ?? '-' }}</x-table.td>
                    <x-table.td class="whitespace-nowrap">{{ $b->satuan ?: '-' }}</x-table.td>
                    <x-table.td class="whitespace-nowrap text-right tabular-nums">
                        @php $akhir = $b->hargaTerakhir; $arah = $akhir?->selisih(); @endphp
                        <span class="inline-flex items-center gap-1">
                            @if($arah !== null && $arah != 0)
                                <span class="{{ $arah > 0 ? 'text-red-600' : 'text-emerald-600' }} text-xs"
                                      title="{{ $arah > 0 ? 'Up' : 'Down' }} from {{ number_format((float) $akhir->harga_lama, 2, ',', '.') }} on {{ $akhir->created_at?->format('d M Y H:i') }}">{{ $arah > 0 ? '▲' : '▼' }}</span>
                            @endif
                            {{ $b->harga !== null ? number_format((float) $b->harga, 2, ',', '.') : '-' }}
                        </span>
                    </x-table.td>
                    <x-table.td class="min-w-[10rem]">{{ $b->keterangan ?: '-' }}</x-table.td>
                    <x-table.td class="text-center">
                        <x-badge :variant="$b->is_active ? 'success' : 'default'" dot>{{ $b->is_active ? 'Active' : 'Inactive' }}</x-badge>
                    </x-table.td>
                    <x-table.td class="whitespace-nowrap">
                        <div class="flex items-center gap-0.5">
                            <x-icon-button wire:click="riwayat({{ $b->id }})" title="Price History">
                                <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            </x-icon-button>
                            <x-icon-button wire:click="edit({{ $b->id }})" title="Edit">
                                <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                            </x-icon-button>
                            <x-icon-button variant="danger" title="Delete"
                                           x-on:click="konfirmasi({ title: @js('Delete item ' . $b->nama_barang . '?'), icon: 'warning', variant: 'danger', confirmText: 'Yes, Delete' }).then(ok => ok && $wire.hapus({{ $b->id }}))">
                                <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                            </x-icon-button>
                        </div>
                    </x-table.td>
                </x-table.row>
            @empty
                <tr><td colspan="9" class="py-8 text-center text-xs text-slate-500">{{ $search !== '' || $filterKategori !== '' ? 'No item matches the filter' : 'No item yet' }}</td></tr>
            @endforelse
        </x-table>
    </div>

    @if($barang->hasPages())
        <div class="pt-4">{{ $barang->links() }}</div>
    @endif

    {{-- Modal tambah / edit --}}
    @if($formTerbuka)
        <div class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4" x-on:keydown.escape.window="$wire.tutup()">
            <form wire:submit="simpan" class="bg-white rounded-xl shadow-2xl max-w-lg w-full max-h-[90vh] overflow-y-auto" x-on:click.outside="$wire.tutup()">
                <div class="bg-gradient-to-r from-[#364e4c] to-[#2f4240] text-white px-6 py-4 rounded-t-xl">
                    <h3 class="text-lg font-bold">{{ $editId ? 'Edit Item' : 'Add Item' }}</h3>
                </div>
                <div class="p-6 space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label for="kode_barang" class="block text-sm font-medium text-slate-700 mb-1">Item Code <span class="text-red-600">*</span></label>
                            <input id="kode_barang" type="text" wire:model="kode_barang" maxlength="50" class="{{ $input('kode_barang') }} font-mono uppercase">
                            @error('kode_barang') <div class="text-xs text-red-600 mt-1">{{ $message }}</div> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label for="nama_barang" class="block text-sm font-medium text-slate-700 mb-1">Item Name <span class="text-red-600">*</span></label>
                            <input id="nama_barang" type="text" wire:model="nama_barang" class="{{ $input('nama_barang') }}">
                            @error('nama_barang') <div class="text-xs text-red-600 mt-1">{{ $message }}</div> @enderror
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="kategori_id" class="block text-sm font-medium text-slate-700 mb-1">Category</label>
                            <select id="kategori_id" wire:model="kategori_id" class="{{ $input('kategori_id') }}">
                                <option value="">- No category -</option>
                                @foreach($daftarKategori as $k)
                                    <option value="{{ $k->id }}">{{ $k->nama }} ({{ $k->kode_po }})</option>
                                @endforeach
                            </select>
                            @error('kategori_id') <div class="text-xs text-red-600 mt-1">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label for="satuan" class="block text-sm font-medium text-slate-700 mb-1">Unit</label>
                            <input id="satuan" type="text" wire:model="satuan" placeholder="e.g. PCS" maxlength="50" class="{{ $input('satuan') }}">
                            @error('satuan') <div class="text-xs text-red-600 mt-1">{{ $message }}</div> @enderror
                        </div>
                    </div>
                    <div>
                        <label for="harga" class="block text-sm font-medium text-slate-700 mb-1">Price</label>
                        <input id="harga" type="number" step="any" min="0" wire:model="harga" class="{{ $input('harga') }} text-right tabular-nums">
                        @error('harga') <div class="text-xs text-red-600 mt-1">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label for="keterangan" class="block text-sm font-medium text-slate-700 mb-1">Note</label>
                        <textarea id="keterangan" wire:model="keterangan" rows="2" class="{{ $input('keterangan') }}"></textarea>
                        @error('keterangan') <div class="text-xs text-red-600 mt-1">{{ $message }}</div> @enderror
                    </div>
                    <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                        <input type="checkbox" wire:model="is_active" class="rounded border-slate-300 text-[#364e4c] focus:ring-[#364e4c]">
                        Active
                    </label>
                </div>
                <div class="px-6 pb-6 flex justify-end gap-2">
                    <button type="button" wire:click="tutup" class="px-4 py-2 rounded-md text-sm font-medium border border-slate-300 text-slate-700 hover:bg-slate-50">Cancel</button>
                    <button type="submit" wire:loading.attr="disabled" class="px-4 py-2 rounded-md text-sm font-medium bg-[#364e4c] hover:bg-[#2f4240] text-white disabled:opacity-50">Save</button>
                </div>
            </form>
        </div>
    @endif

    {{-- Modal riwayat harga --}}
    @if($barangRiwayat)
        <div class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4" x-on:keydown.escape.window="$wire.tutupRiwayat()">
            <div class="bg-white rounded-xl shadow-2xl max-w-2xl w-full max-h-[90vh] flex flex-col" x-on:click.outside="$wire.tutupRiwayat()">
                <div class="bg-gradient-to-r from-[#364e4c] to-[#2f4240] text-white px-6 py-4 rounded-t-xl">
                    <h3 class="text-lg font-bold">Price History</h3>
                    <p class="text-sm text-white/80"><span class="font-mono">{{ $barangRiwayat->kode_barang }}</span> — {{ $barangRiwayat->nama_barang }}</p>
                </div>
                <div class="p-6 overflow-y-auto">
                    <div class="mb-4 text-sm text-slate-600">
                        Current price:
                        <span class="font-semibold text-slate-900 tabular-nums">{{ $barangRiwayat->harga !== null ? number_format((float) $barangRiwayat->harga, 2, ',', '.') : '-' }}</span>
                        @if($barangRiwayat->satuan) <span class="text-slate-500">/ {{ $barangRiwayat->satuan }}</span> @endif
                    </div>
                    <x-table>
                        <x-slot name="head">
                            <tr>
                                <x-table.th>Date</x-table.th>
                                <x-table.th class="text-right">Old Price</x-table.th>
                                <x-table.th class="text-right">New Price</x-table.th>
                                <x-table.th class="text-right">Change</x-table.th>
                                <x-table.th>Changed By</x-table.th>
                            </tr>
                        </x-slot>
                        @forelse($riwayatHarga as $h)
                            @php $selisih = $h->selisih(); $persen = $h->persen(); @endphp
                            <x-table.row wire:key="harga-{{ $h->id }}">
                                <x-table.td class="whitespace-nowrap">{{ $h->created_at?->format('d M Y H:i') ?? '-' }}</x-table.td>
                                <x-table.td class="whitespace-nowrap text-right tabular-nums text-slate-500">{{ $h->harga_lama !== null ? number_format((float) $h->harga_lama, 2, ',', '.') : '-' }}</x-table.td>
                                <x-table.td class="whitespace-nowrap text-right tabular-nums font-medium text-slate-900">{{ $h->harga_baru !== null ? number_format((float) $h->harga_baru, 2, ',', '.') : '-' }}</x-table.td>
                                <x-table.td class="whitespace-nowrap text-right tabular-nums">
                                    @if($h->harga_lama === null)
                                        <x-badge variant="default">Initial</x-badge>
                                    @elseif($selisih === null)
                                        <span class="text-slate-500">Cleared</span>
                                    @elseif($selisih != 0)
                                        <span class="{{ $selisih > 0 ? 'text-red-600' : 'text-emerald-600' }}">
                                            {{ $selisih > 0 ? '▲' : '▼' }} {{ number_format(abs($selisih), 2, ',', '.') }}
                                            {{ $persen !== null ? '(' . number_format(abs($persen), 1, ',', '.') . '%)' : '' }}
                                        </span>
                                    @else
                                        <span class="text-slate-500">0</span>
                                    @endif
                                </x-table.td>
                                <x-table.td class="whitespace-nowrap">{{ $h->user?->name ?? 'System' }}</x-table.td>
                            </x-table.row>
                        @empty
                            <tr><td colspan="5" class="py-8 text-center text-xs text-slate-500">No price change recorded yet</td></tr>
                        @endforelse
                    </x-table>
                </div>
                <div class="px-6 pb-6 flex justify-end">
                    <button type="button" wire:click="tutupRiwayat" class="px-4 py-2 rounded-md text-sm font-medium border border-slate-300 text-slate-700 hover:bg-slate-50">Close</button>
                </div>
            </div>
        </div>
    @endif

    <div x-on:barang-notif.window="Swal.fire({
        icon: $event.detail.type,
        title: $event.detail.type === 'success' ? 'Success' : 'Failed',
        text: $event.detail.message,
        timer: $event.detail.type === 'success' ? 2000 : undefined,
        showConfirmButton: $event.detail.type !== 'success',
        confirmButtonColor: '#364e4c',
    })"></div>
</div>
