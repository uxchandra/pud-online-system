<div>
    {{-- Toolbar: per page, filter status, pencarian, tambah --}}
    <div class="mb-4 flex flex-col sm:flex-row gap-3 sm:items-center sm:justify-between">
        <x-per-page-select id="karyawanPerPage" :default="10" wire:model.live="perPage" />
        <div class="flex flex-col sm:flex-row gap-2 w-full sm:w-auto">
            <select wire:model.live="status" class="border-gray-300 rounded-md shadow-sm text-sm focus:border-[#364e4c] focus:ring focus:ring-[#364e4c] focus:ring-opacity-20">
                <option value="">Semua Status</option>
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
            </select>
            <x-search-input placeholder="Cari NIK / nama / jabatan / department..." />
            <a href="{{ route('admin.karyawan.create') }}" wire:navigate class="bg-[#364e4c] hover:bg-[#2f4240] text-white px-4 py-2 rounded-md font-medium text-sm whitespace-nowrap text-center">
                + Tambah Karyawan
            </a>
        </div>
    </div>

    <div wire:loading.class="opacity-60 pointer-events-none" wire:target="search,status,perPage,gotoPage,nextPage,previousPage,delete" class="transition-opacity">
        <x-table>
            <x-slot name="head">
                <tr>
                    <x-table.th class="w-10 text-center">#</x-table.th>
                    <x-table.th>NIK</x-table.th>
                    <x-table.th>Nama</x-table.th>
                    <x-table.th>Department</x-table.th>
                    <x-table.th>Jabatan</x-table.th>
                    <x-table.th>No. Polisi</x-table.th>
                    <x-table.th>Status</x-table.th>
                    <x-table.th class="w-20">Aksi</x-table.th>
                </tr>
            </x-slot>

            @forelse($karyawans as $karyawan)
                <x-table.row wire:key="karyawan-{{ $karyawan->id }}">
                    <x-table.td class="text-center text-slate-500 tabular-nums">{{ $karyawans->firstItem() + $loop->index }}</x-table.td>
                    <x-table.td class="whitespace-nowrap tabular-nums">{{ $karyawan->nik }}</x-table.td>
                    <x-table.td class="whitespace-nowrap font-medium text-slate-900">{{ $karyawan->nama }}</x-table.td>
                    <x-table.td class="whitespace-nowrap">{{ $karyawan->department->name ?? '-' }}</x-table.td>
                    <x-table.td class="whitespace-nowrap">{{ $karyawan->jabatan ?: '-' }}</x-table.td>
                    <x-table.td class="whitespace-nowrap">{{ $karyawan->nopol ?: '-' }}</x-table.td>
                    <x-table.td class="whitespace-nowrap font-semibold">
                        <span class="{{ $karyawan->status === 'active' ? 'text-green-700' : 'text-slate-500' }}">{{ ucfirst($karyawan->status) }}</span>
                    </x-table.td>
                    <x-table.td class="whitespace-nowrap">
                        <x-row-actions :edit-url="route('admin.karyawan.edit', $karyawan)"
                                       :delete="'delete('.$karyawan->id.')'"
                                       :confirm="'Hapus karyawan '.$karyawan->nama.'?'
                                           .($karyawan->guest_registrations_count ? ' '.$karyawan->guest_registrations_count.' data tamu yang didaftarkan karyawan ini juga akan ikut terhapus.' : '')" />
                    </x-table.td>
                </x-table.row>
            @empty
                <tr>
                    <td colspan="8" class="py-8 text-center text-xs text-slate-500">
                        {{ $search !== '' || $status !== '' ? 'Tidak ada karyawan yang cocok dengan filter' : 'Belum ada karyawan' }}
                    </td>
                </tr>
            @endforelse
        </x-table>
    </div>

    @if($karyawans->hasPages())
        <div class="pt-4">{{ $karyawans->links() }}</div>
    @endif

    <x-toast />
</div>
