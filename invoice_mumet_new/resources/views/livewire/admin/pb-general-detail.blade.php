<div class="flex-1 flex flex-col gap-4">
    <div class="flex items-center justify-between gap-3">
        <a href="{{ route('admin.permintaan-barang.general') }}" wire:navigate class="text-sm text-slate-600 hover:text-[#364e4c]">&larr; Back to list</a>
        <x-badge :variant="\App\Models\PbGeneral::STATUS_BADGE[$pb->status] ?? 'default'" dot>{{ \App\Models\PbGeneral::STATUS_LABEL[$pb->status] ?? $pb->status }}</x-badge>
    </div>

    {{-- Tindakan --}}
    @if($bisaUbah || $bisaSetuju)
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 rounded-xl border px-5 py-3
                    {{ $bisaSetuju ? 'border-amber-200 bg-amber-50' : ($pb->status === 'returned' ? 'border-red-200 bg-red-50' : 'border-slate-200 bg-slate-50') }}">
            <div class="text-sm">
                @if($bisaSetuju)
                    <span class="font-medium text-amber-900">This PB is waiting for your approval</span>
                    <span class="text-amber-800">(step {{ $tahapAktif->step_name }}).</span>
                @elseif($pb->status === 'returned')
                    <span class="font-medium text-red-900">This PB was returned.</span>
                    <span class="text-red-800">Revise it and submit again.</span>
                @else
                    <span class="text-slate-700">This PB is still a draft and has not been submitted.</span>
                @endif
            </div>
            <div class="flex flex-wrap gap-2">
                @if($bisaSetuju)
                    <button type="button" wire:click="bukaAksi('reject')" class="px-4 py-2 rounded-md text-sm font-medium border border-red-300 bg-white text-red-700 hover:bg-red-50">Return</button>
                    <button type="button" wire:click="bukaAksi('approve')" class="px-4 py-2 rounded-md text-sm font-medium bg-[#364e4c] hover:bg-[#2f4240] text-white">Approve</button>
                @endif
                @if($bisaUbah)
                    <button type="button" wire:loading.attr="disabled"
                            x-on:click="konfirmasi({ title: @js('Cancel PB ' . $pb->nomor . '?'), text: 'The PB number will not be reused.', icon: 'warning', variant: 'danger', confirmText: 'Yes, Cancel PB' }).then(ok => ok && $wire.batalkan())"
                            class="px-4 py-2 rounded-md text-sm font-medium border border-slate-300 bg-white text-slate-700 hover:bg-slate-50">Cancel PB</button>
                    <a href="{{ route('admin.permintaan-barang.general.edit', $pb) }}" wire:navigate
                       class="px-4 py-2 rounded-md text-sm font-medium border border-[#364e4c] bg-white text-[#364e4c] hover:bg-[#364e4c]/5">Edit</a>
                    <button type="button" wire:loading.attr="disabled"
                            x-on:click="konfirmasi({ title: @js('Submit PB ' . $pb->nomor . '?'), text: 'After submitting, the PB cannot be edited unless it is returned.', confirmText: 'Yes, Submit' }).then(ok => ok && $wire.ajukan())"
                            class="px-4 py-2 rounded-md text-sm font-medium bg-[#364e4c] hover:bg-[#2f4240] text-white disabled:opacity-50">Submit</button>
                @endif
            </div>
        </div>
    @endif

    {{-- Info PB --}}
    <div class="bg-white rounded-xl border border-slate-200 p-5 grid grid-cols-2 md:grid-cols-4 gap-4 text-sm">
        <div>
            <div class="text-xs text-slate-500">No.</div>
            <div class="font-semibold text-slate-900">{{ $pb->nomor }}</div>
        </div>
        <div>
            <div class="text-xs text-slate-500">Date</div>
            <div class="font-medium">{{ $pb->tanggal->format('d/m/Y') }}</div>
        </div>
        <div>
            <div class="text-xs text-slate-500">No. Tehai hyou</div>
            <div class="font-medium">{{ $pb->tehai_hyou_no ?: '-' }}</div>
        </div>
        <div>
            <div class="text-xs text-slate-500">Dept./Group</div>
            <div class="font-medium">{{ $pb->department->name ?? '-' }} <span class="text-slate-500">· {{ $pb->department->code ?? '' }}</span></div>
        </div>
        <div>
            <div class="text-xs text-slate-500">Requested By</div>
            <div class="font-medium">{{ $pb->createdBy->name ?? '-' }}</div>
        </div>
        <div>
            <div class="text-xs text-slate-500">Submitted</div>
            <div class="font-medium">{{ $pb->submitted_at?->format('d/m/Y H:i') ?? '-' }}</div>
        </div>
        <div>
            <div class="text-xs text-slate-500">Approved</div>
            <div class="font-medium">{{ $pb->approved_at?->format('d/m/Y H:i') ?? '-' }}</div>
        </div>
        <div>
            <div class="text-xs text-slate-500">Waiting for</div>
            <div class="font-medium">{{ $tahapAktif ? $tahapAktif->step_name . ' · ' . ($tahapAktif->approver->name ?? '-') : '-' }}</div>
        </div>
    </div>

    {{-- Barang --}}
    <x-table>
        <x-slot name="head">
            <tr>
                <x-table.th class="w-10 text-center">No.</x-table.th>
                <x-table.th>Machine/Unit Code</x-table.th>
                <x-table.th>Account Code</x-table.th>
                <x-table.th>Item Name</x-table.th>
                <x-table.th>Item Code</x-table.th>
                <x-table.th class="text-right">Qty</x-table.th>
                <x-table.th>Unit</x-table.th>
                <x-table.th>Usage Date</x-table.th>
                <x-table.th>Remarks</x-table.th>
            </tr>
        </x-slot>
        @foreach($pb->items as $item)
            <x-table.row wire:key="item-{{ $item->id }}">
                <x-table.td class="bg-slate-50 text-center text-slate-500 tabular-nums">{{ $item->line_no }}</x-table.td>
                <x-table.td class="whitespace-nowrap">{{ $item->mesin ?: '-' }}</x-table.td>
                <x-table.td class="whitespace-nowrap font-mono">{{ $item->kode_account }}</x-table.td>
                <x-table.td class="min-w-[14rem] font-medium text-slate-900">{{ $item->nama_barang }}</x-table.td>
                <x-table.td class="whitespace-nowrap font-mono">{{ $item->kode_barang ?: '-' }}</x-table.td>
                <x-table.td class="whitespace-nowrap text-right tabular-nums">{{ rtrim(rtrim(number_format((float) $item->qty, 2, ',', '.'), '0'), ',') }}</x-table.td>
                <x-table.td class="whitespace-nowrap">{{ $item->satuan }}</x-table.td>
                <x-table.td class="whitespace-nowrap tabular-nums">{{ $item->tanggal_pemakaian->format('d/m/Y') }}</x-table.td>
                <x-table.td class="min-w-[10rem] whitespace-pre-line">{{ $item->keterangan ?: '-' }}</x-table.td>
            </x-table.row>
        @endforeach
    </x-table>

    {{-- Riwayat approval --}}
    <div class="bg-white rounded-xl border border-slate-200 p-5">
        <h4 class="text-sm font-semibold text-slate-900 mb-3">Approval History</h4>
        @forelse($riwayat as $round => $tahapan)
            <div class="{{ $loop->first ? '' : 'mt-4 pt-4 border-t border-slate-100' }}">
                <div class="text-xs font-medium text-slate-500 mb-2">Submission #{{ $round }}</div>
                <ol class="space-y-2">
                    @foreach($tahapan as $t)
                        <li class="flex flex-col sm:flex-row sm:items-start gap-1 sm:gap-3 text-sm">
                            <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-slate-100 text-xs font-medium text-slate-700">{{ $t->step_order }}</span>
                            <div class="flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-medium text-slate-900">{{ $t->step_name }}</span>
                                    <span class="text-slate-500">· {{ $t->approver->name ?? 'approver deleted' }}</span>
                                    <x-badge :variant="\App\Models\DocumentApproval::STATUS_BADGE[$t->status] ?? 'default'">{{ \App\Models\DocumentApproval::STATUS_LABEL[$t->status] ?? $t->status }}</x-badge>
                                    @if($t->acted_at)
                                        <span class="text-xs text-slate-400">{{ $t->acted_at->format('d/m/Y H:i') }}</span>
                                    @endif
                                </div>
                                @if($t->notes)
                                    <div class="mt-0.5 text-slate-600 whitespace-pre-line">"{{ $t->notes }}"</div>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>
        @empty
            <p class="text-sm text-slate-500">Not submitted yet.</p>
        @endforelse
    </div>

    {{-- Modal approve / return --}}
    @if($aksi)
        <div class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4" x-on:keydown.escape.window="$wire.tutupAksi()">
            <form wire:submit="kirimAksi" class="bg-white rounded-xl shadow-2xl max-w-md w-full" x-on:click.outside="$wire.tutupAksi()">
                <div class="px-6 py-4 rounded-t-xl text-white {{ $aksi === 'reject' ? 'bg-gradient-to-r from-red-600 to-red-700' : 'bg-gradient-to-r from-[#364e4c] to-[#2f4240]' }}">
                    <h3 class="text-lg font-bold">{{ $aksi === 'reject' ? 'Return PB' : 'Approve PB' }} {{ $pb->nomor }}</h3>
                    <p class="text-sm text-white/80 mt-0.5">Step {{ $tahapAktif?->step_name }}</p>
                </div>
                <div class="p-6">
                    <label for="notes" class="block text-sm font-medium text-slate-700 mb-1">
                        {{ $aksi === 'reject' ? 'Reason' : 'Notes' }} @if($aksi === 'reject')<span class="text-red-600">*</span>@else<span class="text-slate-400 font-normal">(optional)</span>@endif
                    </label>
                    <textarea id="notes" wire:model="notes" rows="3" x-init="$el.focus()"
                              class="w-full rounded-lg shadow-sm text-sm focus:border-[#364e4c] focus:ring focus:ring-[#364e4c] focus:ring-opacity-20 {{ $errors->has('notes') ? 'border-red-500' : 'border-slate-300' }}"></textarea>
                    @error('notes') <div class="text-xs text-red-600 mt-1">{{ $message }}</div> @enderror
                    @if($aksi === 'reject')
                        <p class="text-xs text-slate-500 mt-2">The PB goes back to the requester for revision; the remaining steps are skipped.</p>
                    @endif
                </div>
                <div class="px-6 pb-6 flex justify-end gap-2">
                    <button type="button" wire:click="tutupAksi" class="px-4 py-2 rounded-md text-sm font-medium border border-slate-300 text-slate-700 hover:bg-slate-50">Cancel</button>
                    <button type="submit" wire:loading.attr="disabled"
                            class="px-4 py-2 rounded-md text-sm font-medium text-white disabled:opacity-50 {{ $aksi === 'reject' ? 'bg-red-600 hover:bg-red-700' : 'bg-[#364e4c] hover:bg-[#2f4240]' }}">
                        {{ $aksi === 'reject' ? 'Return' : 'Approve' }}
                    </button>
                </div>
            </form>
        </div>
    @endif

    <div x-data x-init="@if(session('pb-notif')) $nextTick(() => Swal.fire({ icon: @js(session('pb-notif')['type']), title: @js(session('pb-notif')['type'] === 'success' ? 'Success' : 'Failed'), text: @js(session('pb-notif')['message']), confirmButtonColor: '#364e4c' })) @endif"
         x-on:pb-notif.window="Swal.fire({
            icon: $event.detail.type,
            title: $event.detail.type === 'success' ? 'Success' : 'Failed',
            text: $event.detail.message,
            timer: $event.detail.type === 'success' ? 2500 : undefined,
            showConfirmButton: $event.detail.type !== 'success',
            confirmButtonColor: '#364e4c',
        })"></div>
</div>
