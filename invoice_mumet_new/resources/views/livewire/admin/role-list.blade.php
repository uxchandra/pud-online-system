<div>
    {{-- Toolbar: per page, pencarian, tambah --}}
    <div class="mb-4 flex flex-col sm:flex-row gap-3 sm:items-center sm:justify-between">
        <x-per-page-select id="rolePerPage" :default="10" wire:model.live="perPage" />
        <div class="flex flex-col sm:flex-row gap-2 w-full sm:w-auto">
            <x-search-input placeholder="Cari nama / deskripsi role..." />
            <a href="{{ route('admin.roles.create') }}" wire:navigate class="bg-[#364e4c] hover:bg-[#2f4240] text-white px-4 py-2 rounded-md font-medium text-sm whitespace-nowrap text-center">
                + Tambah Role
            </a>
        </div>
    </div>

    <div wire:loading.class="opacity-60 pointer-events-none" wire:target="search,perPage,gotoPage,nextPage,previousPage,delete" class="transition-opacity">
        <x-table>
            <x-slot name="head">
                <tr>
                    <x-table.th class="w-10 text-center">#</x-table.th>
                    <x-table.th>Nama</x-table.th>
                    <x-table.th>Deskripsi</x-table.th>
                    <x-table.th class="text-center">Users</x-table.th>
                    <x-table.th class="text-center">Menu</x-table.th>
                    <x-table.th>Dibuat</x-table.th>
                    <x-table.th class="w-28">Aksi</x-table.th>
                </tr>
            </x-slot>

            @forelse($roles as $role)
                <x-table.row wire:key="role-{{ $role->id }}">
                    <x-table.td class="text-center text-slate-500 tabular-nums">{{ $roles->firstItem() + $loop->index }}</x-table.td>
                    <x-table.td class="whitespace-nowrap font-medium text-slate-900 capitalize">{{ $role->name }}</x-table.td>
                    <x-table.td class="min-w-[14rem]">{{ $role->description ?: '-' }}</x-table.td>
                    <x-table.td class="text-center tabular-nums">{{ $role->users_count }}</x-table.td>
                    <x-table.td class="text-center tabular-nums">{{ $role->menus_count }}</x-table.td>
                    <x-table.td class="whitespace-nowrap tabular-nums">{{ $role->created_at?->format('d/m/Y') ?? '-' }}</x-table.td>
                    <x-table.td class="whitespace-nowrap">
                        <x-row-actions :edit-url="route('admin.roles.edit', $role)"
                                       :delete="$role->users_count == 0 ? 'delete('.$role->id.')' : null"
                                       :confirm="'Hapus role '.$role->name.'?'"
                                       disabled-title="Masih dipakai user">
                            <a href="{{ route('admin.roles.permissions', $role) }}" wire:navigate title="Kelola permission menu" aria-label="Permission"
                               class="inline-flex size-6 items-center justify-center rounded text-slate-500 hover:bg-slate-100 hover:text-slate-900 transition-colors">
                                <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                                </svg>
                            </a>
                        </x-row-actions>
                    </x-table.td>
                </x-table.row>
            @empty
                <tr>
                    <td colspan="7" class="py-8 text-center text-xs text-slate-500">
                        {{ $search !== '' ? 'Tidak ada role yang cocok dengan pencarian' : 'Belum ada role' }}
                    </td>
                </tr>
            @endforelse
        </x-table>
    </div>

    @if($roles->hasPages())
        <div class="pt-4">{{ $roles->links() }}</div>
    @endif

    <x-toast />
</div>
