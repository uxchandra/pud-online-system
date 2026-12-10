<div>
    {{-- Toolbar: per page, pencarian, tambah --}}
    <div class="mb-4 flex flex-col sm:flex-row gap-3 sm:items-center sm:justify-between">
        <x-per-page-select id="departmentPerPage" :default="10" wire:model.live="perPage" />
        <div class="flex flex-col sm:flex-row gap-2 w-full sm:w-auto">
            <x-search-input placeholder="Cari nama / kode / deskripsi..." />
            <a href="{{ route('admin.departments.create') }}" wire:navigate class="bg-[#364e4c] hover:bg-[#2f4240] text-white px-4 py-2 rounded-md font-medium text-sm whitespace-nowrap text-center">
                + Tambah Department
            </a>
        </div>
    </div>

    <div wire:loading.class="opacity-60 pointer-events-none" wire:target="search,perPage,gotoPage,nextPage,previousPage,delete" class="transition-opacity">
        <x-table>
            <x-slot name="head">
                <tr>
                    <x-table.th class="w-10 text-center">#</x-table.th>
                    <x-table.th>Nama</x-table.th>
                    <x-table.th>Kode</x-table.th>
                    <x-table.th>Deskripsi</x-table.th>
                    <x-table.th>Pejabat</x-table.th>
                    <x-table.th class="text-center">Karyawan</x-table.th>
                    <x-table.th>Status</x-table.th>
                    <x-table.th class="w-20">Aksi</x-table.th>
                </tr>
            </x-slot>

            @forelse($departments as $department)
                <x-table.row wire:key="department-{{ $department->id }}">
                    <x-table.td class="text-center text-slate-500 tabular-nums">{{ $departments->firstItem() + $loop->index }}</x-table.td>
                    <x-table.td class="whitespace-nowrap font-medium text-slate-900">{{ $department->name }}</x-table.td>
                    <x-table.td class="whitespace-nowrap font-mono">{{ $department->code }}</x-table.td>
                    <x-table.td class="min-w-[14rem]">{{ $department->description ?: '-' }}</x-table.td>
                    <x-table.td class="whitespace-nowrap">
                        @if($department->nama_pejabat)
                            <div class="text-slate-900">{{ $department->nama_pejabat }}</div>
                            <div class="text-xs text-slate-500">{{ $department->jabatan }}</div>
                        @else
                            -
                        @endif
                    </x-table.td>
                    <x-table.td class="text-center tabular-nums">{{ $department->karyawans_count }}</x-table.td>
                    <x-table.td class="whitespace-nowrap font-semibold">
                        <span class="{{ $department->is_active ? 'text-green-700' : 'text-slate-500' }}">{{ $department->is_active ? 'Active' : 'Inactive' }}</span>
                    </x-table.td>
                    <x-table.td class="whitespace-nowrap">
                        <x-row-actions :edit-url="route('admin.departments.edit', $department)"
                                       :delete="$department->karyawans_count == 0 ? 'delete('.$department->id.')' : null"
                                       :confirm="'Hapus department '.$department->name.'?'"
                                       disabled-title="Masih memiliki karyawan" />
                    </x-table.td>
                </x-table.row>
            @empty
                <tr>
                    <td colspan="8" class="py-8 text-center text-xs text-slate-500">
                        {{ $search !== '' ? 'Tidak ada department yang cocok dengan pencarian' : 'Belum ada department' }}
                    </td>
                </tr>
            @endforelse
        </x-table>
    </div>

    @if($departments->hasPages())
        <div class="pt-4">{{ $departments->links() }}</div>
    @endif

    <x-toast />
</div>
