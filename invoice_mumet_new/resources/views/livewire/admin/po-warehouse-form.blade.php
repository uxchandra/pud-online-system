@php
    $rupiah = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
    // 11.00 -> 11, 2.50 -> 2,5
    $persen = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', ''), '0'), ',');
    // Gaya tabel: header abu, garis tipis; label, header & isi sama-sama text-sm
    $th = 'border border-slate-300 bg-slate-100 px-3 py-2 text-sm font-semibold text-slate-700 whitespace-nowrap';
    $td = 'border border-slate-300 px-3 py-2 align-middle text-sm text-slate-800';
    $label = 'border border-slate-300 bg-slate-100 px-3 py-2 text-sm font-semibold text-slate-700 w-48 align-middle whitespace-nowrap';
    // PO tanpa category tidak bisa disimpan
    $adaTanpaKategori = collect($grup)->contains(fn ($g) => $g['kode_po'] === '');
@endphp

<div class="flex-1 flex flex-col gap-4">
    <div>
        <div class="flex items-center justify-between gap-3">
            <h3 class="text-lg font-semibold text-slate-900">Create Purchase Order</h3>
            <a href="{{ route('admin.po-warehouse.select', array_filter(['pb' => $pbId])) }}" wire:navigate class="text-sm text-slate-600 hover:text-[#364e4c] whitespace-nowrap">&larr; Back to item selection</a>
        </div>
        @if(count($grup) > 1)
            <p class="text-sm text-slate-500">These items will be split into {{ count($grup) }} POs (one per supplier and category).</p>
        @endif
    </div>

    @foreach($grup as $g => $grp)
        @php
            $n = \App\Livewire\Admin\PoWarehouseForm::hitung($grp);
            $kat = $grp['kode_po'] !== '' ? $jenisPo->firstWhere('kode_po', $grp['kode_po']) : null;
        @endphp
        <div class="bg-white border border-slate-300 overflow-hidden" wire:key="po-grup-{{ $g }}-{{ md5($grp['supplier_gudang']) }}">
            {{-- Judul PO --}}
            <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 bg-slate-50 border-b border-slate-200">
                <div class="font-semibold text-slate-900">
                    @if(count($grup) > 1)
                        <span class="text-slate-500 font-normal">PO {{ $g + 1 }} ·</span>
                    @endif
                    {{ $grp['supplier_gudang'] }}
                    @if($kat)
                        <span class="text-slate-500 font-normal">· {{ $kat->nama }}</span>
                    @endif
                </div>
                <x-badge variant="default">{{ count($grp['items']) }} item · {{ collect($grp['items'])->sum('qty') }} qty</x-badge>
            </div>

            <div class="p-4 flex flex-col gap-4">
                {{-- Data PO --}}
                <table class="w-full border-collapse">
                    <tbody>
                        <tr>
                            <td class="{{ $label }}">Supplier Account <span class="text-red-600">*</span></td>
                            <td class="{{ $td }} !p-0">
                                <x-searchable-select wire:model="grup.{{ $g }}.supplier_id" :options="$supplierOptions" placeholder="-- Select supplier --" plain
                                                     :invalid="$errors->has('grup.' . $g . '.supplier_id')" />
                                @error("grup.$g.supplier_id") <div class="text-xs text-red-600 px-3 pb-2">{{ $message }}</div> @enderror
                            </td>
                        </tr>
                        <tr>
                            <td class="{{ $label }}">PO Number</td>
                            <td class="{{ $td }}">
                                {{-- Otomatis dari category item; final saat disimpan --}}
                                @if($kat)
                                    <span class="font-medium text-slate-900">{{ $kat->preview }}</span>
                                    <span class="text-xs text-slate-500 ml-1">(final when saved)</span>
                                @else
                                    <span class="text-slate-400">-</span>
                                    <div class="mt-2 rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800">
                                        @if($grp['kode_po_gudang'] !== '')
                                            Category <b>{{ $grp['kode_po_gudang'] }}</b>
                                        @else
                                            Category untuk jenis barang <b>{{ $grp['jenis_barang'] ?: '-' }}</b>
                                        @endif
                                        belum terdaftar di Data Master &gt; Category. Silakan tambahkan dulu, lalu buka kembali halaman ini.
                                    </div>
                                @endif
                                @error("grup.$g.kode_po") <div class="text-xs text-red-600 mt-1">{{ $message }}</div> @enderror
                            </td>
                        </tr>
                    </tbody>
                </table>

                {{-- Daftar barang + total --}}
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse">
                        <thead>
                            <tr>
                                <th class="{{ $th }} w-10 text-center">No</th>
                                <th class="{{ $th }} text-left">Item</th>
                                <th class="{{ $th }} text-left w-28">PB No</th>
                                <th class="{{ $th }} text-center w-36">Qty</th>
                                <th class="{{ $th }} text-center w-48">Unit Price</th>
                                <th class="{{ $th }} text-right w-40">Amount</th>
                                <th class="{{ $th }} w-12"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($grp['items'] as $i => $it)
                                <tr wire:key="po-item-{{ $it['pb_item_id'] }}" class="hover:bg-[#364e4c]/5">
                                    <td class="{{ $td }} text-center text-slate-500 tabular-nums bg-slate-50">{{ $i + 1 }}</td>
                                    <td class="{{ $td }}">
                                        <div class="font-medium text-slate-900">{{ $it['nama'] }}</div>
                                        <div class="text-xs text-slate-500">{{ $it['kode'] ?: '-' }}</div>
                                    </td>
                                    <td class="{{ $td }} whitespace-nowrap">{{ $it['nomor_pb'] }}</td>
                                    <td class="{{ $td }}">
                                        <div class="flex items-center justify-center gap-1">
                                            <input type="number" min="1" max="{{ $it['maks'] }}" wire:model.live.debounce.400ms="grup.{{ $g }}.items.{{ $i }}.qty"
                                                   class="w-20 text-right border-gray-300 rounded-md shadow-sm text-sm py-1 focus:border-[#364e4c] focus:ring focus:ring-[#364e4c] focus:ring-opacity-20 @error("grup.$g.items.$i.qty") border-red-500 @enderror">
                                            <span class="text-xs text-slate-500">{{ $it['satuan'] }}</span>
                                        </div>
                                        @error("grup.$g.items.$i.qty") <div class="text-xs text-red-600 mt-1 text-center">{{ $message }}</div> @enderror
                                    </td>
                                    <td class="{{ $td }}">
                                        <div class="flex items-center rounded-md border border-gray-300 bg-white shadow-sm focus-within:border-[#364e4c] @error("grup.$g.items.$i.harga") border-red-500 @enderror">
                                            <span class="px-2 text-xs text-slate-500">Rp</span>
                                            <input type="text" inputmode="decimal" x-mask:dynamic="$money($input, ',', '.', 3)"
                                                   wire:model.live.debounce.400ms="grup.{{ $g }}.items.{{ $i }}.harga"
                                                   class="w-full border-0 rounded-r-md text-sm py-1 text-right focus:ring-0">
                                        </div>
                                        @error("grup.$g.items.$i.harga") <div class="text-xs text-red-600 mt-1">{{ $message }}</div> @enderror
                                    </td>
                                    <td class="{{ $td }} text-right tabular-nums whitespace-nowrap font-medium">
                                        {{ $rupiah((float) $it['qty'] * (\App\Livewire\Admin\PoWarehouseForm::angka($it['harga']) ?? 0)) }}
                                    </td>
                                    <td class="{{ $td }} text-center">
                                        {{-- Pesan lewat data-pesan: directive @js tidak diproses di atribut komponen Blade --}}
                                        <x-icon-button variant="danger" title="Remove from PO"
                                                       data-pesan="{{ $it['nama'] . (count($grp['items']) === 1 ? ' adalah item terakhir, jadi PO untuk ' . $grp['supplier_gudang'] . ' juga tidak akan dibuat.' : ' akan dihapus dari PO ini.') }}"
                                                       x-on:click="konfirmasi({ title: 'Hapus item dari PO?', text: $el.dataset.pesan, confirmText: 'Ya, Hapus', variant: 'danger', icon: 'warning' }).then(ok => ok && $wire.hapusItem({{ $g }}, {{ $i }}))">
                                            <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                                        </x-icon-button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        {{-- Total menyatu di bawah tabel barang --}}
                        <tfoot class="tabular-nums">
                            <tr>
                                <td colspan="5" class="{{ $td }} text-right font-semibold bg-slate-50">Total</td>
                                <td class="{{ $td }} text-right whitespace-nowrap">{{ $rupiah($n['total']) }}</td>
                                <td class="{{ $td }} bg-slate-50"></td>
                            </tr>
                            {{-- Discount & VAT tampil sebagai teks; input muncul hanya setelah tombol edit diklik --}}
                            <tr x-data="{ edit: false }">
                                <td colspan="5" class="{{ $td }} text-right font-semibold bg-slate-50">
                                    <span x-show="! edit">Discount {{ $persen($grp['diskon']) }}%</span>
                                    <label x-show="edit" x-cloak class="inline-flex items-center gap-2">Discount
                                        <input type="number" min="0" max="100" step="0.01" wire:model.live.debounce.400ms="grup.{{ $g }}.diskon"
                                               x-ref="input" x-on:keydown.enter.prevent="edit = false" x-on:blur="edit = false"
                                               class="w-20 text-right border-gray-300 rounded-md text-sm py-1 font-normal focus:border-[#364e4c] focus:ring-0"> %
                                    </label>
                                </td>
                                <td class="{{ $td }} text-right whitespace-nowrap text-red-600">- {{ $rupiah($n['diskon']) }}</td>
                                <td class="{{ $td }} bg-slate-50 text-center">
                                    <x-icon-button title="Edit discount" x-on:click="edit = true; $nextTick(() => $refs.input.select())">
                                        <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z" /></svg>
                                    </x-icon-button>
                                </td>
                            </tr>
                            <tr>
                                <td colspan="5" class="{{ $td }} text-right font-semibold bg-slate-50">Subtotal</td>
                                <td class="{{ $td }} text-right whitespace-nowrap">{{ $rupiah($n['subtotal']) }}</td>
                                <td class="{{ $td }} bg-slate-50"></td>
                            </tr>
                            <tr x-data="{ edit: false }">
                                <td colspan="5" class="{{ $td }} text-right font-semibold bg-slate-50">
                                    <span x-show="! edit">VAT {{ $persen($grp['vat']) }}%</span>
                                    <label x-show="edit" x-cloak class="inline-flex items-center gap-2">VAT
                                        <input type="number" min="0" max="100" step="0.01" wire:model.live.debounce.400ms="grup.{{ $g }}.vat"
                                               x-ref="input" x-on:keydown.enter.prevent="edit = false" x-on:blur="edit = false"
                                               class="w-20 text-right border-gray-300 rounded-md text-sm py-1 font-normal focus:border-[#364e4c] focus:ring-0"> %
                                    </label>
                                </td>
                                <td class="{{ $td }} text-right whitespace-nowrap">{{ $rupiah($n['vat']) }}</td>
                                <td class="{{ $td }} bg-slate-50 text-center">
                                    <x-icon-button title="Edit VAT" x-on:click="edit = true; $nextTick(() => $refs.input.select())">
                                        <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z" /></svg>
                                    </x-icon-button>
                                </td>
                            </tr>
                            <tr>
                                <td colspan="5" class="{{ $td }} text-right font-bold bg-slate-100 text-slate-900">Grand Total</td>
                                <td class="{{ $td }} text-right whitespace-nowrap font-bold bg-slate-100 text-slate-900">{{ $rupiah($n['grand']) }}</td>
                                <td class="{{ $td }} bg-slate-100"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                {{-- Catatan --}}
                <table class="w-full border-collapse">
                    <tbody>
                        <tr>
                            <td class="{{ $label }}">Note</td>
                            <td class="{{ $td }} !p-0">
                                <textarea wire:model="grup.{{ $g }}.catatan" rows="2" placeholder="Default: u/STOK GUDANG:PUD:KG:2201"
                                          class="block w-full border-0 bg-transparent px-3 py-2 text-sm resize-y hover:bg-slate-50 focus:bg-[#364e4c]/5 focus:ring-0"></textarea>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    @endforeach

    @if($grup)
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-end gap-3 pb-4">
            @if($adaTanpaKategori)
                <span class="text-xs text-amber-700">Tambahkan category yang belum terdaftar di Data Master &gt; Category sebelum membuat PO.</span>
            @endif
            <div class="flex justify-end gap-2">
                <a href="{{ route('admin.po-warehouse.select', array_filter(['pb' => $pbId])) }}" wire:navigate class="px-4 py-2 rounded-md text-sm font-medium border border-slate-300 text-slate-700 bg-white hover:bg-slate-50">Cancel</a>
                <button type="button" wire:loading.attr="disabled" wire:target="simpan" @disabled($adaTanpaKategori)
                        x-on:click="konfirmasi({
                            title: 'Create Purchase Order?',
                            text: @js(count($grup) . ' PO will be created as draft and must be printed for signature.'),
                            confirmText: 'Yes, Create PO',
                        }).then(ok => ok && $wire.simpan())"
                        class="px-4 py-2 rounded-md text-sm font-medium bg-[#364e4c] hover:bg-[#2f4240] text-white disabled:opacity-50 disabled:cursor-not-allowed">
                    <span wire:loading.remove wire:target="simpan">Create PO</span>
                    <span wire:loading wire:target="simpan">Saving...</span>
                </button>
            </div>
        </div>
    @endif

    <div x-on:po-notif.window="Swal.fire({ icon: $event.detail.type, text: $event.detail.message, confirmButtonColor: '#364e4c' })"></div>
</div>
