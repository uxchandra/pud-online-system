<div class="flex-1 flex flex-col">
    {{-- Toolbar --}}
    <div class="pb-4 flex flex-col sm:flex-row gap-3 sm:items-center sm:justify-between">
        <div>
            <h3 class="text-lg font-semibold text-slate-900">PB General</h3>
            <p class="text-sm text-slate-500">Requests for non-warehouse items, approved according to each department's approval flow.</p>
        </div>
        @if($bisaBuat)
            <a href="{{ route('admin.permintaan-barang.general.create') }}" wire:navigate
               class="bg-[#364e4c] hover:bg-[#2f4240] text-white px-4 py-2 rounded-md font-medium text-sm whitespace-nowrap text-center">
                + Create PB
            </a>
        @else
            <p class="text-xs text-amber-700 sm:max-w-xs sm:text-right">Your account has no department yet, so you cannot create a PB. Contact the administrator.</p>
        @endif
    </div>

    {{-- Tab --}}
    <div class="mb-4 flex gap-1 border-b border-slate-200">
        @foreach(['all' => 'All PB', 'pending' => 'Waiting My Approval'] as $value => $label)
            <button type="button" wire:click="pilihScope('{{ $value }}')"
                    class="-mb-px px-4 py-2 text-sm font-medium border-b-2 transition-colors {{ $scope === $value ? 'border-[#364e4c] text-[#364e4c]' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
                {{ $label }}
                @if($value === 'pending' && $jumlahMenunggu)
                    <span class="ml-1 inline-flex min-w-5 justify-center rounded-full bg-amber-500 px-1.5 text-xs font-semibold text-white">{{ $jumlahMenunggu }}</span>
                @endif
            </button>
        @endforeach
    </div>

    <div class="pb-4 flex flex-col sm:flex-row gap-3 sm:items-center sm:justify-between">
        <x-per-page-select id="pbGeneralPerPage" :default="20" wire:model.live="perPage" />
        <div class="flex flex-col sm:flex-row gap-2">
            @if($scope === 'all')
                <select wire:model.live="status" class="border-gray-300 rounded-md shadow-sm text-sm focus:border-[#364e4c] focus:ring focus:ring-[#364e4c] focus:ring-opacity-20">
                    <option value="">All statuses</option>
                    @foreach(\App\Models\PbGeneral::STATUS_LABEL as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            @endif
            <x-search-input placeholder="Search PB no / Tehai hyou / item..." />
        </div>
    </div>

    <div wire:loading.class="opacity-60 pointer-events-none" wire:target="scope,pilihScope,search,status,perPage,gotoPage,nextPage,previousPage" class="transition-opacity">
        <x-table>
            <x-slot name="head">
                <tr>
                    <x-table.th class="w-10 text-center">#</x-table.th>
                    <x-table.th>PB No</x-table.th>
                    <x-table.th>Date</x-table.th>
                    <x-table.th>Department</x-table.th>
                    <x-table.th>Requested By</x-table.th>
                    <x-table.th class="text-center">Items</x-table.th>
                    <x-table.th>Status</x-table.th>
                    <x-table.th class="w-16">Action</x-table.th>
                </tr>
            </x-slot>

            @forelse($pbs as $pb)
                <x-table.row wire:key="pbg-{{ $pb->id }}">
                    <x-table.td class="bg-slate-50 text-center text-slate-500 tabular-nums">{{ $pbs->firstItem() + $loop->index }}</x-table.td>
                    <x-table.td class="whitespace-nowrap">
                        <a href="{{ route('admin.permintaan-barang.general.show', $pb) }}" wire:navigate class="font-medium text-slate-900 hover:text-[#364e4c] hover:underline">{{ $pb->nomor }}</a>
                        @if($pb->tehai_hyou_no)
                            <div class="text-xs text-slate-500">Tehai hyou: {{ $pb->tehai_hyou_no }}</div>
                        @endif
                    </x-table.td>
                    <x-table.td class="whitespace-nowrap tabular-nums">{{ $pb->tanggal->format('d/m/Y') }}</x-table.td>
                    <x-table.td class="whitespace-nowrap">{{ $pb->department->name ?? '-' }}</x-table.td>
                    <x-table.td class="whitespace-nowrap">{{ $pb->createdBy->name ?? '-' }}</x-table.td>
                    <x-table.td class="text-center tabular-nums">{{ $pb->items_count }}</x-table.td>
                    <x-table.td class="whitespace-nowrap">
                        <x-badge :variant="\App\Models\PbGeneral::STATUS_BADGE[$pb->status] ?? 'default'" dot>{{ \App\Models\PbGeneral::STATUS_LABEL[$pb->status] ?? $pb->status }}</x-badge>
                        @if($tahap = $tahapAktif->get($pb->id))
                            <div class="mt-0.5 text-xs text-slate-500">Waiting {{ $tahap->step_name }} · {{ $tahap->approver->name ?? '-' }}</div>
                        @endif
                    </x-table.td>
                    <x-table.td class="whitespace-nowrap">
                        <a href="{{ route('admin.permintaan-barang.general.show', $pb) }}" wire:navigate title="Detail" aria-label="Detail"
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
                        @if($scope === 'pending')
                            No PB is waiting for your approval
                        @else
                            {{ $search !== '' || $status !== '' ? 'No PB matches the filter' : 'No PB yet' }}
                        @endif
                    </td>
                </tr>
            @endforelse
        </x-table>
    </div>

    @if($pbs->hasPages())
        <div class="pt-4">{{ $pbs->links() }}</div>
    @endif
</div>
