@php
    $input = fn (string $field) => 'rounded-lg shadow-sm text-sm focus:border-[#364e4c] focus:ring focus:ring-[#364e4c] focus:ring-opacity-20 '
        . ($errors->has($field) ? 'border-red-500' : 'border-slate-300');
@endphp

<div class="flex-1 flex flex-col">
    <div class="pb-4 flex flex-col sm:flex-row gap-3 sm:items-center sm:justify-between">
        <div>
            <h3 class="text-lg font-semibold text-slate-900">Approval Flows</h3>
            <p class="text-sm text-slate-500">Approval steps for each department, e.g. Checked → Approved. PB General follows the requester's department; PB Warehouse always follows PUD.</p>
        </div>
        <x-search-input placeholder="Search department..." />
    </div>

    <div wire:loading.class="opacity-60 pointer-events-none" wire:target="search" class="transition-opacity">
        <x-table>
            <x-slot name="head">
                <tr>
                    <x-table.th class="w-56">Department</x-table.th>
                    <x-table.th>Approval Steps</x-table.th>
                    <x-table.th class="w-16">Action</x-table.th>
                </tr>
            </x-slot>

            @forelse($departments as $d)
                @php $tahapDept = $flows->get($d->id)?->steps ?? collect(); @endphp
                <x-table.row wire:key="flow-{{ $d->id }}">
                    <x-table.td>
                        <div class="leading-tight">
                            <div class="font-medium text-slate-900">{{ $d->name }}</div>
                            <div class="text-xs text-slate-500">{{ $d->code }}</div>
                        </div>
                    </x-table.td>
                    <x-table.td class="whitespace-normal">
                        @if($tahapDept->isEmpty())
                            <x-badge>Not set</x-badge>
                        @else
                            <div class="flex flex-wrap items-center gap-1.5">
                                @foreach($tahapDept as $step)
                                    @if(! $loop->first)
                                        <svg class="size-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                                    @endif
                                    <span class="rounded-md border border-slate-200 px-2 py-1 text-sm">
                                        <span class="font-medium text-slate-900">{{ $step->name }}</span>
                                        @if($step->approver)
                                            <span class="text-slate-500"> · {{ $step->approver->name }}</span>
                                        @else
                                            <span class="text-red-600"> · approver deleted</span>
                                        @endif
                                    </span>
                                @endforeach
                            </div>
                        @endif
                    </x-table.td>
                    <x-table.td class="whitespace-nowrap">
                        <x-icon-button wire:click="atur({{ $d->id }})" title="Set approval flow {{ $d->name }}">
                            <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                        </x-icon-button>
                    </x-table.td>
                </x-table.row>
            @empty
                <tr><td colspan="3" class="py-8 text-center text-xs text-slate-500">{{ $search !== '' ? 'No department matches the search' : 'No department yet. Add one first in the Department menu.' }}</td></tr>
            @endforelse
        </x-table>
    </div>

    {{-- Modal atur tahap approval --}}
    @if($formTerbuka && $departmentAktif)
        <div class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4" x-on:keydown.escape.window="$wire.tutup()">
            <form wire:submit="simpan" class="bg-white rounded-xl shadow-2xl max-w-2xl w-full max-h-[90vh] overflow-y-auto" x-on:click.outside="$wire.tutup()">
                <div class="bg-gradient-to-r from-[#364e4c] to-[#2f4240] text-white px-6 py-4 rounded-t-xl">
                    <h3 class="text-lg font-bold">Approval Flow: {{ $departmentAktif->name }}</h3>
                    <p class="text-sm text-white/80 mt-0.5">Documents from this department are approved in the order of the steps below. Changes do not affect documents already in approval.</p>
                </div>
                <div class="p-6 space-y-3">
                    @if($approvers->isEmpty())
                        <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                            No user belongs to {{ $departmentAktif->name }} yet. Set the user's department first in the Users menu.
                        </div>
                    @endif
                    @foreach($steps as $i => $step)
                        <div wire:key="step-{{ $i }}" class="rounded-lg border border-slate-200 p-3">
                            <div class="flex flex-wrap sm:flex-nowrap items-center gap-2">
                                <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-slate-100 text-sm font-medium text-slate-700">{{ $i + 1 }}</span>
                                <input type="text" wire:model="steps.{{ $i }}.name" maxlength="50" placeholder="e.g. Checked"
                                       aria-label="Step name {{ $i + 1 }}" class="{{ $input("steps.$i.name") }} w-full sm:w-40">
                                <select wire:model="steps.{{ $i }}.approver_id" aria-label="Approver step {{ $i + 1 }}" class="{{ $input("steps.$i.approver_id") }} min-w-0 flex-1">
                                    <option value="">Select approver</option>
                                    @foreach($approvers as $u)
                                        <option value="{{ $u->id }}">{{ $u->name }}{{ $u->role ? ' · ' . $u->role->name : '' }}{{ $u->department_id !== $departmentAktif->id ? ' (other department)' : '' }}</option>
                                    @endforeach
                                </select>
                                <div class="flex shrink-0 items-center gap-0.5">
                                    <x-icon-button type="button" wire:click="pindahTahap({{ $i }}, -1)" title="Move up" :disabled="$loop->first" class="disabled:opacity-30 disabled:pointer-events-none">
                                        <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7" /></svg>
                                    </x-icon-button>
                                    <x-icon-button type="button" wire:click="pindahTahap({{ $i }}, 1)" title="Move down" :disabled="$loop->last" class="disabled:opacity-30 disabled:pointer-events-none">
                                        <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                                    </x-icon-button>
                                    <x-icon-button type="button" variant="danger" wire:click="hapusTahap({{ $i }})" title="Remove step">
                                        <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                    </x-icon-button>
                                </div>
                            </div>
                            @error("steps.$i.name") <div class="text-xs text-red-600 mt-1">{{ $message }}</div> @enderror
                            @error("steps.$i.approver_id") <div class="text-xs text-red-600 mt-1">{{ $message }}</div> @enderror
                        </div>
                    @endforeach

                    @if(count($steps) === 0)
                        <p class="rounded-lg border border-dashed border-slate-300 p-4 text-center text-sm text-slate-500">
                            No steps yet. Saving with no steps removes this department's approval flow.
                        </p>
                    @endif

                    @if(count($steps) < \App\Models\ApprovalFlow::MAX_STEPS)
                        <button type="button" wire:click="tambahTahap" class="px-3 py-1.5 rounded-md text-sm font-medium border border-slate-300 text-slate-700 hover:bg-slate-50">
                            + Add Step
                        </button>
                    @endif
                    @error('steps') <div class="text-xs text-red-600">{{ $message }}</div> @enderror
                </div>
                <div class="px-6 pb-6 flex justify-end gap-2">
                    <button type="button" wire:click="tutup" class="px-4 py-2 rounded-md text-sm font-medium border border-slate-300 text-slate-700 hover:bg-slate-50">Cancel</button>
                    <button type="submit" wire:loading.attr="disabled" class="px-4 py-2 rounded-md text-sm font-medium bg-[#364e4c] hover:bg-[#2f4240] text-white disabled:opacity-50">Save</button>
                </div>
            </form>
        </div>
    @endif

    <div x-on:approval-flow-notif.window="Swal.fire({
        icon: $event.detail.type,
        title: $event.detail.type === 'success' ? 'Success' : 'Failed',
        text: $event.detail.message,
        timer: $event.detail.type === 'success' ? 2000 : undefined,
        showConfirmButton: $event.detail.type !== 'success',
        confirmButtonColor: '#364e4c',
    })"></div>
</div>
