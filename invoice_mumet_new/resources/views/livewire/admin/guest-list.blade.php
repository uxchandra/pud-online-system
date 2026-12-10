<div>
    {{-- Toolbar: per page & pencarian --}}
    <div class="mb-4 flex flex-col sm:flex-row gap-3 sm:items-center sm:justify-between">
        <x-per-page-select id="guestPerPage" :default="10" wire:model.live="perPage" />
        <div class="relative w-full sm:w-80">
            <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z" />
            </svg>
            <input type="text" wire:model.live.debounce.350ms="search" placeholder="Cari company / purpose / genba / karyawan..."
                   class="pl-9 pr-9 py-2 border-gray-300 rounded-md shadow-sm text-sm w-full focus:border-[#364e4c] focus:ring focus:ring-[#364e4c] focus:ring-opacity-20">
            <div wire:loading wire:target="search" class="absolute right-3 top-1/2 -translate-y-1/2">
                <svg class="w-4 h-4 text-slate-400 animate-spin" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                </svg>
            </div>
        </div>
    </div>

    {{-- Tabel; agak transparan selama Livewire memuat data --}}
    <div wire:loading.class="opacity-60 pointer-events-none" wire:target="search,perPage,gotoPage,nextPage,previousPage,delete" class="transition-opacity">
        <x-table>
            <x-slot name="head">
                <tr>
                    <x-table.th class="w-10 text-center">#</x-table.th>
                    <x-table.th>Tanggal</x-table.th>
                    <x-table.th>Jam</x-table.th>
                    <x-table.th>Register By</x-table.th>
                    <x-table.th>Company</x-table.th>
                    <x-table.th class="text-center">Total Person</x-table.th>
                    <x-table.th>Purpose</x-table.th>
                    <x-table.th>Genba</x-table.th>
                    <x-table.th>Check In</x-table.th>
                    <x-table.th>Check Out</x-table.th>
                    <x-table.th class="w-20">Aksi</x-table.th>
                </tr>
            </x-slot>

            @forelse($guests as $guest)
                <x-table.row wire:key="guest-{{ $guest->id }}">
                    <x-table.td class="text-center text-slate-500 tabular-nums">{{ $guests->firstItem() + $loop->index }}</x-table.td>
                    <x-table.td class="whitespace-nowrap tabular-nums">{{ $guest->date->format('d/m/Y') }}</x-table.td>
                    <x-table.td class="whitespace-nowrap tabular-nums">{{ $guest->time }}</x-table.td>
                    <x-table.td class="whitespace-nowrap font-medium text-slate-900">{{ $guest->karyawan->nama ?? '-' }}</x-table.td>
                    <x-table.td class="whitespace-nowrap">{{ $guest->company }}</x-table.td>
                    <x-table.td class="text-center tabular-nums">{{ $guest->total_person }}</x-table.td>
                    <x-table.td class="min-w-[12rem]" title="{{ $guest->purpose }}">{{ Str::limit($guest->purpose, 40) }}</x-table.td>
                    <x-table.td class="whitespace-nowrap">{{ $guest->genba === 'yes' ? 'Yes' : 'No' }}</x-table.td>
                    <x-table.td class="whitespace-nowrap tabular-nums font-semibold">
                        @if($guest->check_in)
                            <span class="text-green-700">{{ $guest->check_in->format('H:i') }}</span>
                        @else
                            <span class="font-normal text-slate-400">-</span>
                        @endif
                    </x-table.td>
                    <x-table.td class="whitespace-nowrap tabular-nums font-semibold">
                        @if($guest->check_out)
                            <span class="text-blue-700">{{ $guest->check_out->format('H:i') }}</span>
                        @else
                            <span class="font-normal text-slate-400">-</span>
                        @endif
                    </x-table.td>
                    <x-table.td class="whitespace-nowrap">
                        <div class="flex items-center justify-start gap-0.5">
                            <a href="{{ route('admin.guests.edit', $guest->id) }}" wire:navigate title="Edit" aria-label="Edit"
                               class="inline-flex size-6 items-center justify-center rounded text-slate-500 hover:bg-slate-100 hover:text-slate-900 transition-colors">
                                <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                </svg>
                            </a>
                            <x-icon-button wire:click="delete({{ $guest->id }})" wire:confirm="Hapus data tamu {{ $guest->company }}?" variant="danger" title="Hapus">
                                <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                </svg>
                            </x-icon-button>
                        </div>
                    </x-table.td>
                </x-table.row>
            @empty
                <tr>
                    <td colspan="11" class="py-8 text-center text-xs text-slate-500">
                        {{ $search !== '' ? 'Tidak ada tamu yang cocok dengan pencarian' : 'Belum ada data tamu' }}
                    </td>
                </tr>
            @endforelse
        </x-table>
    </div>

    @if($guests->hasPages())
        <div class="pt-4">
            {{ $guests->links() }}
        </div>
    @endif

    <x-toast />
</div>
