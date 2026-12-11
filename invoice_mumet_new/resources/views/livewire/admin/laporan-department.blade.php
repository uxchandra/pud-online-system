@php
    $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ',');
    $inputClass = 'border-gray-300 rounded-md shadow-sm text-sm focus:border-[#364e4c] focus:ring focus:ring-[#364e4c] focus:ring-opacity-20';
    $badge = ['belum_po' => 'default', 'proses' => 'warning', 'sebagian' => 'brand', 'selesai' => 'success'];
    $adaFilter = $search !== '' || $dateFrom !== '' || $dateTo !== '' || $departmentId !== '' || $status !== '';
@endphp

<div class="flex-1 flex flex-col">
    <div class="pb-3 flex flex-col sm:flex-row gap-3 sm:items-center sm:justify-between shrink-0">
        <div>
            <h3 class="text-lg font-semibold text-slate-900">Rekap Department</h3>
            <p class="text-xs text-slate-500">Barang dari PB General yang sudah Approved: diminta → dipesan (PO) → diterima{{ $lihatSemua ? '' : ' · ' . (auth()->user()->department?->name ?? 'department belum diisi') }}</p>
        </div>
        <a href="{{ $exportUrl }}" class="inline-flex items-center justify-center gap-1.5 bg-[#364e4c] hover:bg-[#2f4240] text-white px-4 py-2 rounded-md font-medium text-sm whitespace-nowrap">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
            Export Excel
        </a>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 pb-4">
        @foreach($ringkasan as $label => $nilai)
            <div class="bg-white rounded-lg border border-slate-200 px-4 py-3 shadow-sm">
                <p class="text-xs uppercase tracking-wide text-slate-500">{{ $label }}</p>
                <p class="text-xl font-bold text-slate-900 tabular-nums">{{ $nilai }}</p>
            </div>
        @endforeach
    </div>

    <div class="pb-3 flex flex-col lg:flex-row gap-2 lg:items-center shrink-0">
        <x-search-input placeholder="Cari barang / no PB..." />
        <input type="date" wire:model.live="dateFrom" aria-label="Tanggal PB dari" class="{{ $inputClass }}">
        <span class="hidden lg:inline text-slate-400 text-sm">s/d</span>
        <input type="date" wire:model.live="dateTo" aria-label="Tanggal PB sampai" class="{{ $inputClass }}">
        @if($lihatSemua)
            <select wire:model.live="departmentId" aria-label="Department" class="{{ $inputClass }} lg:w-48">
                <option value="">Semua department</option>
                @foreach($departments as $d)
                    <option value="{{ $d->id }}">{{ $d->name }}</option>
                @endforeach
            </select>
        @endif
        <select wire:model.live="status" aria-label="Status" class="{{ $inputClass }} lg:w-44">
            <option value="">Semua status</option>
            @foreach(\App\Http\Controllers\Admin\LaporanDepartmentController::STATUS_BARIS as $key => $label)
                <option value="{{ $key }}">{{ $label }}</option>
            @endforeach
        </select>
        @if($adaFilter)
            <button type="button" wire:click="resetFilter" class="text-sm font-medium text-slate-500 hover:text-[#364e4c] whitespace-nowrap px-2">Reset filter</button>
        @endif
    </div>

    <div wire:loading.class="opacity-60 pointer-events-none" class="transition-opacity">
        <x-table>
            <x-slot name="head">
                <tr>
                    <x-table.th class="w-10 text-center">#</x-table.th>
                    <x-table.th>PB</x-table.th>
                    @if($lihatSemua)<x-table.th>Department</x-table.th>@endif
                    <x-table.th>Barang</x-table.th>
                    <x-table.th class="text-right">Diminta</x-table.th>
                    <x-table.th class="text-right">Dipesan</x-table.th>
                    <x-table.th class="text-right">Diterima</x-table.th>
                    <x-table.th class="text-right">Sisa</x-table.th>
                    <x-table.th>PO / Supplier</x-table.th>
                    <x-table.th>Status</x-table.th>
                </tr>
            </x-slot>

            @forelse($baris as $row)
                <x-table.row wire:key="baris-{{ $baris->firstItem() + $loop->index }}">
                    <x-table.td class="bg-slate-50 text-center text-slate-500 tabular-nums">{{ $baris->firstItem() + $loop->index }}</x-table.td>
                    <x-table.td class="whitespace-nowrap">
                        <div class="font-medium text-slate-900">{{ $row->pb_nomor }}</div>
                        <div class="text-xs text-slate-500">{{ $row->pb_tanggal?->format('d/m/Y') }}</div>
                    </x-table.td>
                    @if($lihatSemua)<x-table.td class="whitespace-nowrap">{{ $row->department }}</x-table.td>@endif
                    <x-table.td>
                        <div class="font-medium text-slate-900">{{ $row->nama_barang }}</div>
                        <div class="text-xs text-slate-500">{{ $row->kode_barang ?: '-' }} · {{ $row->satuan }}</div>
                    </x-table.td>
                    <x-table.td class="text-right tabular-nums">{{ $fmt($row->diminta) }}</x-table.td>
                    <x-table.td class="text-right tabular-nums">{{ $fmt($row->dipesan) }}</x-table.td>
                    <x-table.td class="text-right tabular-nums font-semibold text-emerald-700">{{ $fmt($row->diterima) }}</x-table.td>
                    <x-table.td class="text-right tabular-nums">{{ $fmt($row->sisa) }}</x-table.td>
                    <x-table.td>
                        <div class="text-sm">{{ $row->po ?: '-' }}</div>
                        <div class="text-xs text-slate-500">{{ $row->supplier }}</div>
                    </x-table.td>
                    <x-table.td class="whitespace-nowrap">
                        <x-badge :variant="$badge[$row->status] ?? 'default'" dot>{{ \App\Http\Controllers\Admin\LaporanDepartmentController::STATUS_BARIS[$row->status] }}</x-badge>
                    </x-table.td>
                </x-table.row>
            @empty
                <tr><td colspan="10" class="py-10 text-center text-xs text-slate-500">{{ $adaFilter ? 'Tidak ada data yang cocok dengan filter.' : 'Belum ada PB yang Approved.' }}</td></tr>
            @endforelse
        </x-table>
    </div>

    @if($baris->hasPages())
        <div class="pt-4 shrink-0">{{ $baris->links() }}</div>
    @endif
</div>
