@php
    $inputClass = 'w-full rounded-lg shadow-sm text-sm py-2.5 focus:border-[#364e4c] focus:ring focus:ring-[#364e4c] focus:ring-opacity-20';
@endphp

<form wire:submit="store">
    <div class="space-y-4">
        @foreach($groups as $g => $group)
            <div class="border border-slate-200 rounded-lg bg-white shadow-sm p-4 sm:p-5" wire:key="po-group-{{ $g }}-{{ count($groups) }}">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-sm font-bold text-slate-800">Supplier #{{ $g + 1 }}</h3>
                    @if(count($groups) > 1)
                        <button type="button" wire:click="removeGroup({{ $g }})" class="text-red-500 hover:text-red-700 text-xs font-medium">
                            Hapus Supplier
                        </button>
                    @endif
                </div>

                <div class="mb-4">
                    <label class="block text-xs font-semibold text-gray-500 uppercase mb-1.5">Supplier <span class="text-red-500">*</span></label>
                    <x-searchable-select wire:model="groups.{{ $g }}.supplier_id" :options="$supplierOptions"
                                         placeholder="-- Pilih Supplier --" :invalid="$errors->has('groups.'.$g.'.supplier_id')" />
                    @error('groups.'.$g.'.supplier_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="hidden sm:grid grid-cols-[1fr_1fr_1.5fr_2.25rem] gap-2 mb-1.5">
                    <label class="block text-xs font-semibold text-gray-500 uppercase">Nomor PO <span class="text-red-500">*</span></label>
                    <label class="block text-xs font-semibold text-gray-500 uppercase">Tanggal PO <span class="text-red-500">*</span></label>
                    <label class="block text-xs font-semibold text-gray-500 uppercase">PB General <span class="font-normal normal-case text-slate-400">(department ikut PB ini)</span></label>
                </div>

                <div class="space-y-2">
                    @foreach($group['pos'] as $r => $row)
                        <div wire:key="po-row-{{ $g }}-{{ $r }}-{{ count($group['pos']) }}">
                            <div class="grid grid-cols-1 sm:grid-cols-[1fr_1fr_1.5fr_2.25rem] gap-2 items-center">
                                <input type="text" wire:model="groups.{{ $g }}.pos.{{ $r }}.po_number" placeholder="Nomor PO"
                                       @class([$inputClass, 'border-red-500' => $errors->has("groups.$g.pos.$r.po_number"), 'border-gray-300' => ! $errors->has("groups.$g.pos.$r.po_number")])>
                                <input type="date" wire:model="groups.{{ $g }}.pos.{{ $r }}.po_date"
                                       @class([$inputClass, 'border-red-500' => $errors->has("groups.$g.pos.$r.po_date"), 'border-gray-300' => ! $errors->has("groups.$g.pos.$r.po_date")])>
                                <x-searchable-select wire:model="groups.{{ $g }}.pos.{{ $r }}.pb_general_id" :options="$pbGeneralOptions"
                                                     placeholder="-- Pilih PB General (opsional) --" :invalid="$errors->has('groups.'.$g.'.pos.'.$r.'.pb_general_id')" />
                                @if(count($group['pos']) > 1)
                                    <button type="button" wire:click="removeRow({{ $g }}, {{ $r }})" title="Hapus baris" class="text-red-500 hover:text-red-700 p-2">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                        </svg>
                                    </button>
                                @endif
                            </div>
                            @error("groups.$g.pos.$r.po_number") <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            @error("groups.$g.pos.$r.po_date") <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            @error("groups.$g.pos.$r.pb_general_id") <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                    @endforeach
                </div>

                <button type="button" wire:click="addRow({{ $g }})"
                        class="mt-3 inline-flex items-center gap-1.5 text-xs font-semibold text-[#364e4c] hover:text-[#2f4240]">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    Tambah Baris PO
                </button>
            </div>
        @endforeach
    </div>

    <button type="button" wire:click="addGroup"
            class="mt-4 inline-flex items-center gap-2 px-4 py-2.5 border-2 border-dashed border-[#364e4c] text-[#364e4c] rounded-lg text-sm font-semibold hover:bg-[#364e4c]/5 transition-colors">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
        </svg>
        Tambah Supplier Lain
    </button>

    <div class="mt-6 flex justify-end gap-3 pb-10">
        <a href="{{ route('admin.purchase-orders.index') }}" wire:navigate
           class="px-5 py-2.5 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-colors font-medium text-sm">
            Batal
        </a>
        <button type="submit" wire:loading.attr="disabled" wire:target="store"
                class="px-5 py-2.5 bg-[#364e4c] text-white rounded-lg hover:bg-[#2f4240] transition-colors font-medium text-sm disabled:opacity-60">
            <span wire:loading.remove wire:target="store">Simpan Semua PO</span>
            <span wire:loading wire:target="store">Menyimpan...</span>
        </button>
    </div>
</form>
