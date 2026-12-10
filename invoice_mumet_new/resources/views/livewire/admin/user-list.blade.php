@php
    $input = fn (string $field) => 'w-full rounded-lg shadow-sm focus:border-[#364e4c] focus:ring focus:ring-[#364e4c] focus:ring-opacity-20 '
        . ($errors->has($field) ? 'border-red-500' : 'border-slate-300');
@endphp

<div>
    {{-- Toolbar: per page, pencarian, tambah user --}}
    <div class="mb-4 flex flex-col sm:flex-row gap-3 sm:items-center sm:justify-between">
        <x-per-page-select id="userPerPage" :default="10" wire:model.live="perPage" />
        <div class="flex flex-col sm:flex-row gap-2 w-full sm:w-auto">
            <div class="relative w-full sm:w-80">
                <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z" />
                </svg>
                <input type="text" wire:model.live.debounce.350ms="search" placeholder="Cari nama / username / email / supplier..."
                       class="pl-9 pr-9 py-2 border-gray-300 rounded-md shadow-sm text-sm w-full focus:border-[#364e4c] focus:ring focus:ring-[#364e4c] focus:ring-opacity-20">
                <div wire:loading wire:target="search" class="absolute right-3 top-1/2 -translate-y-1/2">
                    <svg class="w-4 h-4 text-slate-400 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>
                </div>
            </div>
            <button type="button" wire:click="create" class="bg-[#364e4c] hover:bg-[#2f4240] text-white px-4 py-2 rounded-md font-medium text-sm whitespace-nowrap">
                + Tambah User
            </button>
        </div>
    </div>

    {{-- Tabel; agak transparan selama Livewire memuat data --}}
    <div wire:loading.class="opacity-60 pointer-events-none" wire:target="search,perPage,gotoPage,nextPage,previousPage,delete" class="transition-opacity">
        <x-table>
            <x-slot name="head">
                <tr>
                    <x-table.th class="w-10 text-center">#</x-table.th>
                    <x-table.th>Nama</x-table.th>
                    <x-table.th>Username</x-table.th>
                    <x-table.th>Email</x-table.th>
                    <x-table.th>Role</x-table.th>
                    <x-table.th>Department</x-table.th>
                    <x-table.th>Supplier</x-table.th>
                    <x-table.th class="w-20">Aksi</x-table.th>
                </tr>
            </x-slot>

            @forelse($users as $user)
                <x-table.row wire:key="user-{{ $user->id }}">
                    <x-table.td class="text-center text-slate-500 tabular-nums">{{ $users->firstItem() + $loop->index }}</x-table.td>
                    <x-table.td class="whitespace-nowrap font-medium text-slate-900">
                        {{ $user->name }}
                        @if($user->id === auth()->id())
                            <span class="ml-1 text-[10px] font-semibold text-[#364e4c]">(Anda)</span>
                        @endif
                    </x-table.td>
                    <x-table.td class="whitespace-nowrap">{{ $user->username }}</x-table.td>
                    <x-table.td class="whitespace-nowrap">{{ $user->email ?: '-' }}</x-table.td>
                    <x-table.td class="whitespace-nowrap">{{ ucfirst($user->role->name ?? '-') }}</x-table.td>
                    <x-table.td class="whitespace-nowrap">{{ $user->department->name ?? '-' }}</x-table.td>
                    <x-table.td class="whitespace-nowrap">{{ $user->company->name ?? '-' }}</x-table.td>
                    <x-table.td class="whitespace-nowrap">
                        <div class="flex items-center justify-start gap-0.5">
                            <x-icon-button wire:click="edit({{ $user->id }})" title="Edit">
                                <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                </svg>
                            </x-icon-button>
                            @if($user->id !== auth()->id())
                                <x-icon-button wire:click="delete({{ $user->id }})" wire:confirm="Hapus user {{ $user->name }}?" variant="danger" title="Hapus">
                                    <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                    </svg>
                                </x-icon-button>
                            @endif
                        </div>
                    </x-table.td>
                </x-table.row>
            @empty
                <tr>
                    <td colspan="8" class="py-8 text-center text-xs text-slate-500">
                        {{ $search !== '' ? 'Tidak ada user yang cocok dengan pencarian' : 'Belum ada user' }}
                    </td>
                </tr>
            @endforelse
        </x-table>
    </div>

    @if($users->hasPages())
        <div class="pt-4">
            {{ $users->links() }}
        </div>
    @endif

    {{-- Modal Tambah / Edit User --}}
    @if($showForm)
        <div class="fixed inset-0 z-50 overflow-y-auto" x-on:keydown.escape.window="$wire.closeForm()">
            <div class="flex items-center justify-center min-h-screen px-4 py-8">
                <div class="fixed inset-0 bg-black/50" wire:click="closeForm"></div>
                <form wire:submit="save" class="relative bg-white rounded-lg shadow-xl max-w-2xl w-full max-h-[90vh] flex flex-col">
                    <div class="flex justify-between items-center px-6 py-4 border-b border-slate-200 shrink-0">
                        <h3 class="text-lg font-semibold text-slate-900">{{ $editingId ? 'Edit User' : 'Tambah User' }}</h3>
                        <button type="button" wire:click="closeForm" class="text-slate-400 hover:text-slate-600">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <div class="p-6 overflow-y-auto grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Name <span class="text-red-500">*</span></label>
                            <input type="text" wire:model="form.name" x-init="$el.focus()" class="{{ $input('form.name') }}">
                            @error('form.name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Username <span class="text-red-500">*</span></label>
                            <input type="text" wire:model="form.username" autocomplete="off" class="{{ $input('form.username') }}">
                            @error('form.username') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-slate-700 mb-1">Email</label>
                            <input type="email" wire:model="form.email" class="{{ $input('form.email') }}">
                            @error('form.email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">
                                Password @unless($editingId)<span class="text-red-500">*</span>@endunless
                            </label>
                            <input type="password" wire:model="form.password" autocomplete="new-password" class="{{ $input('form.password') }}">
                            @if($editingId)
                                <p class="mt-1 text-xs text-slate-500">Kosongkan jika tidak ingin mengganti password.</p>
                            @endif
                            @error('form.password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">
                                Confirm Password @unless($editingId)<span class="text-red-500">*</span>@endunless
                            </label>
                            <input type="password" wire:model="form.password_confirmation" autocomplete="new-password" class="{{ $input('form.password_confirmation') }}">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Role <span class="text-red-500">*</span></label>
                            <select wire:model.live="form.role_id" class="{{ $input('form.role_id') }}">
                                <option value="">-- Pilih Role --</option>
                                @foreach($roles as $role)
                                    <option value="{{ $role->id }}">{{ ucfirst($role->name) }}</option>
                                @endforeach
                            </select>
                            @error('form.role_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>

                        @if($isSupplier)
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Supplier <span class="text-red-500">*</span></label>
                            <x-searchable-select wire:model="form.company_id" :options="$companyOptions" placeholder="-- Pilih Supplier --" :invalid="$errors->has('form.company_id')" />
                            @error('form.company_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        @else
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Department</label>
                            <select wire:model="form.department_id" class="{{ $input('form.department_id') }}">
                                <option value="">-- Tanpa Department --</option>
                                @foreach($departments as $department)
                                    <option value="{{ $department->id }}">{{ $department->name }} - {{ $department->code }}</option>
                                @endforeach
                            </select>
                            <p class="mt-1 text-xs text-slate-500">Untuk user internal; dipakai saat memilih approver di Approval Flows.</p>
                            @error('form.department_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        @endif
                    </div>

                    <div class="flex justify-end gap-3 px-6 py-4 border-t border-slate-200 shrink-0">
                        <button type="button" wire:click="closeForm" class="px-4 py-2 border border-slate-300 rounded-lg text-slate-700 hover:bg-slate-50 transition text-sm">Batal</button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="save" class="px-4 py-2 bg-[#364e4c] text-white rounded-lg hover:bg-[#2d403e] disabled:opacity-60 transition text-sm">
                            <span wire:loading.remove wire:target="save">{{ $editingId ? 'Update User' : 'Simpan User' }}</span>
                            <span wire:loading wire:target="save">Menyimpan...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <x-toast />
</div>
