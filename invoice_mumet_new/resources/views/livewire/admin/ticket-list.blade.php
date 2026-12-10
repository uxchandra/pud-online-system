@php
    $filterClass = 'border-gray-300 rounded-md shadow-sm text-sm focus:border-[#364e4c] focus:ring focus:ring-[#364e4c] focus:ring-opacity-20';
    $hasFilter = $search !== '' || $status !== '' || $deliveryDate !== '';
@endphp

{{-- opening: modal langsung tampil "Memuat..." saat tombol detail diklik, sebelum respons Livewire datang --}}
<div x-data="{ opening: false }">
    {{-- Toolbar: per page, filter status, rencana kirim, pencarian --}}
    <div class="mb-4 flex flex-col lg:flex-row gap-3 lg:items-center lg:justify-between">
        <x-per-page-select id="ticketsPerPage" wire:model.live="perPage" />
        <div class="flex flex-col sm:flex-row gap-2 w-full lg:w-auto">
            <select wire:model.live="status" class="{{ $filterClass }}">
                <option value="">Semua Status</option>
                <option value="draft">Draft</option>
                <option value="submitted">Submitted</option>
                <option value="received">Received</option>
            </select>
            <input type="date" wire:model.live="deliveryDate" title="Rencana kirim" class="{{ $filterClass }}">
            <div class="relative w-full sm:w-72">
                <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z" />
                </svg>
                <input type="text" wire:model.live.debounce.350ms="search" placeholder="Cari no tiket / supplier..."
                       class="pl-9 pr-9 py-2 w-full {{ $filterClass }}">
                <div wire:loading wire:target="search" class="absolute right-3 top-1/2 -translate-y-1/2">
                    <svg class="w-4 h-4 text-slate-400 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>
                </div>
            </div>
            @if($hasFilter)
                <button type="button" wire:click="resetFilters"
                        class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50 text-sm whitespace-nowrap">
                    Reset
                </button>
            @endif
        </div>
    </div>

    {{-- Tabel; agak transparan selama Livewire memuat data --}}
    <div wire:loading.class="opacity-60 pointer-events-none" wire:target="search,status,deliveryDate,perPage,resetFilters,gotoPage,nextPage,previousPage" class="transition-opacity">
        <x-table>
            <x-slot name="head">
                <tr>
                    <x-table.th class="w-10 text-center">#</x-table.th>
                    <x-table.th>No Tiket</x-table.th>
                    <x-table.th>Supplier</x-table.th>
                    <x-table.th>Status</x-table.th>
                    <x-table.th>Dibuat</x-table.th>
                    <x-table.th>Rencana Kirim</x-table.th>
                    <x-table.th class="text-center">Invoice</x-table.th>
                    <x-table.th class="text-right">Total Amount</x-table.th>
                    <x-table.th>Received At</x-table.th>
                    <x-table.th class="w-20">Aksi</x-table.th>
                </tr>
            </x-slot>

            @forelse($tickets as $ticket)
                <x-table.row wire:key="ticket-{{ $ticket->id }}">
                    <x-table.td class="text-center text-slate-500 tabular-nums">{{ $tickets->firstItem() + $loop->index }}</x-table.td>
                    <x-table.td class="whitespace-nowrap">
                        <button type="button" @click="opening = true" wire:click="showDetail({{ $ticket->id }})"
                                class="font-medium text-slate-900 hover:text-[#364e4c] hover:underline">
                            {{ $ticket->ticket_number }}
                        </button>
                    </x-table.td>
                    <x-table.td class="whitespace-nowrap">{{ $ticket->company->name ?? '-' }}</x-table.td>
                    <x-table.td class="whitespace-nowrap font-semibold">
                        @switch($ticket->status)
                            @case('received') <span class="text-green-700">Received</span> @break
                            @case('submitted') <span class="text-amber-600">Submitted</span> @break
                            @case('draft') <span class="text-slate-500">Draft</span> @break
                            @default <span class="text-slate-500">{{ ucfirst($ticket->status) }}</span>
                        @endswitch
                    </x-table.td>
                    <x-table.td class="whitespace-nowrap tabular-nums">{{ $ticket->created_at->format('d/m/Y') }}</x-table.td>
                    <x-table.td class="whitespace-nowrap tabular-nums">{{ $ticket->planned_delivery_date?->format('d/m/Y') ?? '-' }}</x-table.td>
                    <x-table.td class="text-center tabular-nums">{{ $ticket->invoice_count }}</x-table.td>
                    <x-table.td class="whitespace-nowrap text-right tabular-nums font-medium text-slate-900">Rp {{ number_format($ticket->total_amount, 0, ',', '.') }}</x-table.td>
                    <x-table.td class="whitespace-nowrap tabular-nums">{{ $ticket->received_at?->format('d/m/Y H:i') ?? '-' }}</x-table.td>
                    <x-table.td class="whitespace-nowrap">
                        <x-icon-button @click="opening = true" wire:click="showDetail({{ $ticket->id }})" title="Detail">
                            <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                        </x-icon-button>
                        @if(in_array($ticket->status, ['submitted', 'received'], true))
                            <x-icon-button wire:click="openReceive({{ $ticket->id }})" title="{{ $ticket->status === 'received' ? 'Ubah Tgl Terima' : 'Set Tgl Terima (manual)' }}">
                                <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                            </x-icon-button>
                        @endif
                    </x-table.td>
                </x-table.row>
            @empty
                <tr>
                    <td colspan="10" class="py-8 text-center text-xs text-slate-500">
                        {{ $hasFilter ? 'Tidak ada tiket yang cocok dengan filter' : 'Belum ada tiket' }}
                    </td>
                </tr>
            @endforelse
        </x-table>
    </div>

    @if($tickets->hasPages())
        <div class="pt-4">
            {{ $tickets->links() }}
        </div>
    @endif

    {{-- Modal Detail Tiket --}}
    <div x-show="opening || $wire.detailId" x-cloak
         class="fixed inset-0 z-50 overflow-y-auto"
         x-on:keydown.escape.window="opening = false; $wire.closeDetail()">
        <div class="flex items-center justify-center min-h-screen px-4 py-8">
            <div class="fixed inset-0 bg-black/50" @click="opening = false; $wire.closeDetail()"></div>
            <div class="relative bg-white rounded-lg shadow-xl max-w-4xl w-full max-h-[85vh] flex flex-col">
                <div class="flex justify-between items-center px-6 py-4 border-b border-slate-200 shrink-0">
                    <h3 class="text-lg font-semibold text-slate-900">Detail Tiket</h3>
                    <button type="button" @click="opening = false; $wire.closeDetail()" class="text-slate-400 hover:text-slate-600">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
                <div class="p-6 overflow-y-auto">
                    @if($detailTicket)
                        <div wire:key="ticket-detail-{{ $detailTicket->id }}" x-init="opening = false">
                            @include('admin.tickets._detail', ['ticket' => $detailTicket])
                        </div>
                    @else
                        <div class="text-center py-8 text-slate-500 text-sm">Memuat...</div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Set Tanggal Terima (manual) --}}
    @if($receiveId)
        <div class="fixed inset-0 z-50 overflow-y-auto" x-on:keydown.escape.window="$wire.closeReceive()">
            <div class="flex items-center justify-center min-h-screen px-4 py-8">
                <div class="fixed inset-0 bg-black/50" wire:click="closeReceive"></div>
                <form wire:submit="saveReceive" class="relative bg-white rounded-lg shadow-xl max-w-md w-full p-6">
                    <h3 class="text-lg font-semibold text-slate-900">Set Tanggal Terima</h3>
                    <p class="mt-1 mb-4 text-sm text-gray-500">
                        Untuk tiket yang diterima dengan catatan manual (tidak lewat scan). Status tiket akan menjadi <b>Received</b>.
                    </p>

                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Tanggal &amp; Jam Terima <span class="text-red-500">*</span></label>
                            <input type="text" wire:model="receivedAt" x-mask="99/99/9999 99:99" placeholder="dd/mm/yyyy hh:mm" inputmode="numeric"
                                   @class([$filterClass, 'w-full', 'border-red-500' => $errors->has('receivedAt')])>
                            @error('receivedAt') <p class="mt-1 text-sm text-red-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Diterima Oleh <span class="text-red-500">*</span></label>
                            <input type="text" wire:model="receivedBy"
                                   @class([$filterClass, 'w-full', 'border-red-500' => $errors->has('receivedBy')])>
                            @error('receivedBy') <p class="mt-1 text-sm text-red-500">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="mt-6 flex justify-end gap-3">
                        <button type="button" wire:click="closeReceive" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-md font-medium text-sm">Batal</button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="saveReceive" class="bg-[#364e4c] hover:bg-[#2f4240] disabled:opacity-60 text-white px-4 py-2 rounded-md font-medium text-sm">
                            <span wire:loading.remove wire:target="saveReceive">Simpan</span>
                            <span wire:loading wire:target="saveReceive">Menyimpan...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <x-toast />
</div>
