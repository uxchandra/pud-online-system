@php
    $input = fn (string $field) => 'w-full rounded-lg shadow-sm text-sm focus:border-[#364e4c] focus:ring focus:ring-[#364e4c] focus:ring-opacity-20 '
        . ($errors->has($field) ? 'border-red-500' : 'border-slate-300');
@endphp

<div class="flex-1 flex flex-col">
    <div class="pb-4 flex flex-col sm:flex-row gap-3 sm:items-center sm:justify-between">
        <div>
            <h3 class="text-lg font-semibold text-slate-900">Category</h3>
            <p class="text-sm text-slate-500">PO code per category, used in warehouse PO numbers (e.g. <span class="font-mono">0043-APD/STEP/X/26</span>).</p>
        </div>
        <div class="flex gap-2">
            <x-search-input placeholder="Search name / PO code..." />
            <button type="button" wire:click="tambah" class="bg-[#364e4c] hover:bg-[#2f4240] text-white px-4 py-2 rounded-md font-medium text-sm whitespace-nowrap">
                Add Category
            </button>
        </div>
    </div>

    <x-table>
        <x-slot name="head">
            <tr>
                <x-table.th class="w-10 text-center">#</x-table.th>
                <x-table.th>Name</x-table.th>
                <x-table.th>PO Code</x-table.th>
                <x-table.th>Description</x-table.th>
                <x-table.th class="text-center">PO</x-table.th>
                <x-table.th>Next Number</x-table.th>
                <x-table.th class="w-20">Action</x-table.th>
            </tr>
        </x-slot>

        @forelse($kategori as $k)
            <x-table.row wire:key="kategori-{{ $k->id }}">
                <x-table.td class="bg-slate-50 text-center text-slate-500 tabular-nums">{{ $loop->iteration }}</x-table.td>
                <x-table.td class="whitespace-nowrap font-medium text-slate-900">{{ $k->nama }}</x-table.td>
                <x-table.td class="whitespace-nowrap font-mono">{{ $k->kode_po }}</x-table.td>
                <x-table.td class="min-w-[12rem]">{{ $k->deskripsi ?: '-' }}</x-table.td>
                <x-table.td class="text-center tabular-nums">{{ $jumlahPo[$k->kode_po] ?? 0 }}</x-table.td>
                <x-table.td class="whitespace-nowrap font-mono text-xs text-slate-600">
                    {{ sprintf('%04d', ($seqTahunIni[$k->kode_po] ?? 0) + 1) }}-{{ $k->kode_po }}/STEP/...
                </x-table.td>
                <x-table.td class="whitespace-nowrap">
                    <div class="flex items-center gap-0.5">
                        <x-icon-button wire:click="edit({{ $k->id }})" title="Edit">
                            <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                        </x-icon-button>
                        <x-icon-button variant="danger" title="Delete"
                                       x-on:click="konfirmasi({ title: @js('Delete category ' . $k->nama . '?'), icon: 'warning', variant: 'danger', confirmText: 'Yes, Delete' }).then(ok => ok && $wire.hapus({{ $k->id }}))">
                            <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                        </x-icon-button>
                    </div>
                </x-table.td>
            </x-table.row>
        @empty
            <tr><td colspan="7" class="py-8 text-center text-xs text-slate-500">{{ $search !== '' ? 'No category matches the search' : 'No category yet' }}</td></tr>
        @endforelse
    </x-table>

    {{-- Modal tambah / edit --}}
    @if($formTerbuka)
        <div class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4" x-on:keydown.escape.window="$wire.tutup()">
            <form wire:submit="simpan" class="bg-white rounded-xl shadow-2xl max-w-md w-full" x-on:click.outside="$wire.tutup()">
                <div class="bg-gradient-to-r from-[#364e4c] to-[#2f4240] text-white px-6 py-4 rounded-t-xl">
                    <h3 class="text-lg font-bold">{{ $editId ? 'Edit Category' : 'Add Category' }}</h3>
                </div>
                <div class="p-6 space-y-4">
                    <div>
                        <label for="nama" class="block text-sm font-medium text-slate-700 mb-1">Name <span class="text-red-600">*</span></label>
                        <input id="nama" type="text" wire:model="nama" placeholder="e.g. APD" class="{{ $input('nama') }}">
                        @error('nama') <div class="text-xs text-red-600 mt-1">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label for="kode_po" class="block text-sm font-medium text-slate-700 mb-1">PO Code <span class="text-red-600">*</span></label>
                        <input id="kode_po" type="text" wire:model="kode_po" placeholder="e.g. APD" maxlength="20" class="{{ $input('kode_po') }} font-mono uppercase">
                        @error('kode_po') <div class="text-xs text-red-600 mt-1">{{ $message }}</div> @enderror
                        <p class="text-xs text-slate-500 mt-1">Appears in the PO number: 0001-<b>CODE</b>/STEP/X/26. Numbering restarts every year per code.</p>
                    </div>
                    <div>
                        <label for="deskripsi" class="block text-sm font-medium text-slate-700 mb-1">Description</label>
                        <textarea id="deskripsi" wire:model="deskripsi" rows="2" class="{{ $input('deskripsi') }}"></textarea>
                    </div>
                </div>
                <div class="px-6 pb-6 flex justify-end gap-2">
                    <button type="button" wire:click="tutup" class="px-4 py-2 rounded-md text-sm font-medium border border-slate-300 text-slate-700 hover:bg-slate-50">Cancel</button>
                    <button type="submit" wire:loading.attr="disabled" class="px-4 py-2 rounded-md text-sm font-medium bg-[#364e4c] hover:bg-[#2f4240] text-white disabled:opacity-50">Save</button>
                </div>
            </form>
        </div>
    @endif

    <div x-on:kategori-notif.window="Swal.fire({
        icon: $event.detail.type,
        title: $event.detail.type === 'success' ? 'Success' : 'Failed',
        text: $event.detail.message,
        timer: $event.detail.type === 'success' ? 2000 : undefined,
        showConfirmButton: $event.detail.type !== 'success',
        confirmButtonColor: '#364e4c',
    })"></div>
</div>
