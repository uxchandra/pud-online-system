{{-- wire:poll: PB baru dari gudang & perubahan status langsung tampil tanpa refresh --}}
<div class="flex-1 flex flex-col" wire:poll.5s.visible>
    {{-- Toolbar --}}
    <div class="pb-4 flex flex-col sm:flex-row gap-3 sm:items-center sm:justify-between shrink-0">
        <div>
            <h3 class="text-lg font-semibold text-slate-900">PB dari Gudang</h3>
            @if($jumlahMenunggu)
                <p class="text-sm text-amber-700">{{ $jumlahMenunggu }} PB pending approval</p>
            @endif
        </div>
        <div class="flex flex-col sm:flex-row gap-2 sm:items-center">
            <select wire:model.live="status" class="border-gray-300 rounded-md shadow-sm text-sm focus:border-[#364e4c] focus:ring focus:ring-[#364e4c] focus:ring-opacity-20">
                <option value="">All statuses</option>
                @foreach(\App\Models\PbWarehouse::STATUS_LABEL as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
            <x-per-page-select id="pbPerPage" wire:model.live="perPage" />
            <x-search-input placeholder="Cari No PB / barang / pembuat..." />
        </div>
    </div>

    <div wire:loading.class="opacity-60 pointer-events-none" wire:target="search,status,perPage,gotoPage,nextPage,previousPage" class="transition-opacity">
        <x-table>
            <x-slot name="head">
                <tr>
                    <x-table.th class="w-10 text-center">#</x-table.th>
                    <x-table.th>No PB</x-table.th>
                    <x-table.th>Tanggal Pengajuan</x-table.th>
                    <x-table.th>Dibuat Oleh</x-table.th>
                    <x-table.th class="text-center">Item</x-table.th>
                    <x-table.th>Status</x-table.th>
                    <x-table.th>Disetujui</x-table.th>
                    <x-table.th class="w-20">Aksi</x-table.th>
                </tr>
            </x-slot>

            @forelse($pbs as $pb)
                <x-table.row wire:key="pb-{{ $pb->id }}">
                    <x-table.td class="bg-slate-50 text-center text-slate-500 tabular-nums">{{ $pbs->firstItem() + $loop->index }}</x-table.td>
                    <x-table.td class="whitespace-nowrap">
                        <a href="{{ route('admin.permintaan-barang.warehouse.show', $pb) }}" wire:navigate class="font-medium text-slate-900 hover:text-[#364e4c] hover:underline">
                            {{ $pb->nomor_pb }}
                        </a>
                    </x-table.td>
                    <x-table.td class="whitespace-nowrap tabular-nums">{{ $pb->tanggal_pengajuan->format('d/m/Y H:i') }}</x-table.td>
                    <x-table.td class="whitespace-nowrap">{{ $pb->dibuat_oleh ?: '-' }}</x-table.td>
                    <x-table.td class="text-center tabular-nums">{{ $pb->items_count }}</x-table.td>
                    <x-table.td class="whitespace-nowrap">
                        <x-badge :variant="\App\Models\PbWarehouse::STATUS_BADGE[$pb->status] ?? 'default'" dot>
                            {{ \App\Models\PbWarehouse::STATUS_LABEL[$pb->status] ?? $pb->status }}
                        </x-badge>
                    </x-table.td>
                    <x-table.td class="whitespace-nowrap text-xs text-slate-500">
                        @if($pb->approved_at)
                            {{ $pb->approvedBy->name ?? '-' }}<br>{{ $pb->approved_at->format('d/m/Y H:i') }}
                        @else
                            -
                        @endif
                    </x-table.td>
                    <x-table.td class="whitespace-nowrap">
                        <a href="{{ route('admin.permintaan-barang.warehouse.show', $pb) }}" wire:navigate title="Detail" aria-label="Detail"
                           class="inline-flex size-6 items-center justify-center rounded transition-colors text-slate-500 hover:bg-slate-100 hover:text-slate-900">
                            <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                        </a>
                    </x-table.td>
                </x-table.row>
            @empty
                <tr>
                    <td colspan="8" class="py-8 text-center text-xs text-slate-500">
                        {{ $search !== '' || $status !== '' ? 'Tidak ada PB yang cocok dengan filter' : 'Belum ada PB dari gudang' }}
                    </td>
                </tr>
            @endforelse
        </x-table>
    </div>

    @if($pbs->hasPages())
        <div class="pt-4 shrink-0">
            {{ $pbs->links() }}
        </div>
    @endif
</div>
