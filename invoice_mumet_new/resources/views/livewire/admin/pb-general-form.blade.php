@php
    $cell = fn (string $field) => 'w-full rounded-md shadow-sm text-sm py-1.5 focus:border-[#364e4c] focus:ring focus:ring-[#364e4c] focus:ring-opacity-20 '
        . ($errors->has($field) ? 'border-red-500' : 'border-slate-300');
@endphp

<div class="flex-1 flex flex-col gap-4">
    <div class="flex items-center justify-between gap-3">
        <a href="{{ $pb ? route('admin.permintaan-barang.general.show', $pb) : route('admin.permintaan-barang.general') }}" wire:navigate class="text-sm text-slate-600 hover:text-[#364e4c]">&larr; Back</a>
        @if($pb)
            <x-badge :variant="\App\Models\PbGeneral::STATUS_BADGE[$pb->status] ?? 'default'" dot>{{ \App\Models\PbGeneral::STATUS_LABEL[$pb->status] }}</x-badge>
        @endif
    </div>

    @unless($punyaAlur)
        <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            The approval flow for department {{ $department?->name }} has not been set. You can save this PB as a draft, but it cannot be submitted until the administrator sets it in Data Master &gt; Approval Flows.
        </div>
    @endunless

    <form wire:submit="simpan(false)" class="flex flex-col gap-4">
        {{-- Header PB --}}
        <div class="bg-white rounded-xl border border-slate-200 p-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 text-sm">
            <div>
                <div class="text-xs text-slate-500 mb-1">No.</div>
                <div class="font-semibold text-slate-900">
                    @if($pb)
                        {{ $pb->nomor }}
                    @else
                        <span class="text-slate-500">{{ $perkiraanNomor }}</span>
                        <div class="text-xs font-normal text-slate-400">Final number is assigned when saved</div>
                    @endif
                </div>
            </div>
            <div>
                <div class="text-xs text-slate-500 mb-1">Date</div>
                <div class="font-medium">{{ ($pb?->tanggal ?? now())->format('d/m/Y') }}</div>
            </div>
            <div>
                <label for="tehai_hyou_no" class="block text-xs text-slate-500 mb-1">No. Tehai hyou</label>
                <input id="tehai_hyou_no" type="text" wire:model="tehai_hyou_no" maxlength="50" class="{{ $cell('tehai_hyou_no') }}">
                @error('tehai_hyou_no') <div class="text-xs text-red-600 mt-1">{{ $message }}</div> @enderror
            </div>
            <div>
                <div class="text-xs text-slate-500 mb-1">Dept./Group</div>
                <div class="font-medium">{{ $department?->name ?? '-' }}</div>
            </div>
            <div>
                <div class="text-xs text-slate-500 mb-1">Dept./Group Code</div>
                <div class="font-medium">{{ $department?->code ?? '-' }}</div>
            </div>
        </div>

        {{-- Baris barang --}}
        <div class="bg-white rounded-xl border border-slate-200">
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-600">
                        <tr>
                            <th class="px-2 py-2 w-10 text-center">No.</th>
                            <th class="px-2 py-2 text-left min-w-40">Machine/Unit Code</th>
                            <th class="px-2 py-2 text-left min-w-28">Account Code <span class="text-red-600">*</span></th>
                            <th class="px-2 py-2 text-left min-w-72">Item Name <span class="text-red-600">*</span></th>
                            <th class="px-2 py-2 text-left min-w-28">Item Code</th>
                            <th class="px-2 py-2 text-left min-w-24">Qty <span class="text-red-600">*</span></th>
                            <th class="px-2 py-2 text-left min-w-24">Unit <span class="text-red-600">*</span></th>
                            <th class="px-2 py-2 text-left min-w-36">Usage Date <span class="text-red-600">*</span></th>
                            <th class="px-2 py-2 text-left min-w-52">Remarks</th>
                            <th class="px-2 py-2 w-10"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($lines as $i => $line)
                            @php $dariMaster = filled($line['barang_id'] ?? ''); @endphp
                            <tr wire:key="line-{{ $i }}-{{ count($lines) }}" class="align-top">
                                <td class="px-2 py-2 pt-3.5 text-center text-slate-500 tabular-nums">{{ $i + 1 }}</td>
                                <td class="px-2 py-2">
                                    <input type="text" wire:model="lines.{{ $i }}.mesin" list="pbg-mesin" maxlength="255" aria-label="Machine/unit code line {{ $i + 1 }}" class="{{ $cell("lines.$i.mesin") }}">
                                </td>
                                <td class="px-2 py-2">
                                    <input type="text" wire:model="lines.{{ $i }}.kode_account" maxlength="30" aria-label="Account code line {{ $i + 1 }}" class="{{ $cell("lines.$i.kode_account") }}">
                                </td>
                                <td class="px-2 py-2 space-y-1">
                                    <x-searchable-select wire:model.live="lines.{{ $i }}.barang_id" :options="$barangOptions" placeholder="Pick from Item List (optional)" floating
                                                         class="text-sm [&>button]:py-1.5" />
                                    <div class="flex gap-1">
                                        <input type="text" wire:model="lines.{{ $i }}.nama_barang" maxlength="255" @readonly($dariMaster)
                                               placeholder="{{ $dariMaster ? '' : 'or type the item name manually' }}" aria-label="Item name line {{ $i + 1 }}"
                                               class="{{ $cell("lines.$i.nama_barang") }} {{ $dariMaster ? 'bg-slate-50 text-slate-600' : '' }}">
                                        @if($dariMaster)
                                            <button type="button" wire:click="$set('lines.{{ $i }}.barang_id', '')" title="Clear item, type manually" aria-label="Clear item line {{ $i + 1 }}"
                                                    class="shrink-0 rounded-md border border-slate-300 px-2 text-slate-500 hover:bg-slate-50">&times;</button>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-2 py-2">
                                    <input type="text" wire:model="lines.{{ $i }}.kode_barang" maxlength="50" @readonly($dariMaster) aria-label="Item code line {{ $i + 1 }}"
                                           class="{{ $cell("lines.$i.kode_barang") }} font-mono {{ $dariMaster ? 'bg-slate-50 text-slate-600' : '' }}">
                                </td>
                                <td class="px-2 py-2">
                                    <input type="number" step="0.01" min="0" wire:model="lines.{{ $i }}.qty" aria-label="Quantity line {{ $i + 1 }}" class="{{ $cell("lines.$i.qty") }} text-right tabular-nums">
                                </td>
                                <td class="px-2 py-2">
                                    <input type="text" wire:model="lines.{{ $i }}.satuan" list="pbg-satuan" maxlength="20" aria-label="Unit line {{ $i + 1 }}" class="{{ $cell("lines.$i.satuan") }}">
                                </td>
                                <td class="px-2 py-2">
                                    <input type="date" wire:model="lines.{{ $i }}.tanggal_pemakaian" aria-label="Usage date line {{ $i + 1 }}" class="{{ $cell("lines.$i.tanggal_pemakaian") }}">
                                </td>
                                <td class="px-2 py-2">
                                    <textarea wire:model="lines.{{ $i }}.keterangan" rows="1" aria-label="Remarks line {{ $i + 1 }}" class="{{ $cell("lines.$i.keterangan") }}"></textarea>
                                </td>
                                <td class="px-2 py-2 pt-3">
                                    <x-icon-button variant="danger" wire:click="hapusBaris({{ $i }})" title="Remove line {{ $i + 1 }}">
                                        <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                    </x-icon-button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <datalist id="pbg-mesin">
                @foreach($mesinOptions as $m)
                    <option value="{{ $m->kode_barang }}">{{ $m->nama_barang }}</option>
                @endforeach
            </datalist>
            <datalist id="pbg-satuan">
                @foreach(\App\Models\PbGeneral::UNITS as $u)
                    <option value="{{ $u }}"></option>
                @endforeach
            </datalist>

            <div class="border-t border-slate-100 px-4 py-3 space-y-2">
                @if(count($lines) < \App\Models\PbGeneral::MAX_LINES)
                    <button type="button" wire:click="tambahBaris" class="px-3 py-1.5 rounded-md text-sm font-medium border border-slate-300 text-slate-700 hover:bg-slate-50">+ Add Line</button>
                @endif
                @if($errors->any())
                    <ul class="text-xs text-red-600 list-disc pl-4 space-y-0.5">
                        @foreach($errors->all() as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>

        <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2">
            <a href="{{ $pb ? route('admin.permintaan-barang.general.show', $pb) : route('admin.permintaan-barang.general') }}" wire:navigate
               class="px-4 py-2 rounded-md text-sm font-medium border border-slate-300 text-slate-700 hover:bg-slate-50 text-center">Cancel</a>
            <button type="submit" wire:loading.attr="disabled" wire:target="simpan"
                    class="px-4 py-2 rounded-md text-sm font-medium border border-[#364e4c] text-[#364e4c] hover:bg-[#364e4c]/5 disabled:opacity-50">Save Draft</button>
            <button type="button" wire:loading.attr="disabled" wire:target="simpan" @disabled(! $punyaAlur)
                    x-on:click="konfirmasi({ title: 'Submit this PB for approval?', text: 'After submitting, the PB cannot be edited unless it is returned.', confirmText: 'Yes, Submit' }).then(ok => ok && $wire.simpan(true))"
                    class="px-4 py-2 rounded-md text-sm font-medium bg-[#364e4c] hover:bg-[#2f4240] text-white disabled:opacity-50">Save &amp; Submit</button>
        </div>
    </form>

    <div x-on:pb-notif.window="Swal.fire({
        icon: $event.detail.type,
        title: $event.detail.type === 'success' ? 'Success' : 'Failed',
        text: $event.detail.message,
        confirmButtonColor: '#364e4c',
    })"></div>
</div>
