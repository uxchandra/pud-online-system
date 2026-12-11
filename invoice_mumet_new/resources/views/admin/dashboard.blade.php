<x-app-layout>
    @php
        $role = auth()->user()->role;
        // Tanpa izin dashboard.overview: dashboard hanya berisi data department user
        $overview = auth()->user()->can('dashboard.overview');
    @endphp
    {{-- Slot header wajib ada agar bar atas (jam & menu user) tampil; isinya tidak dirender layout --}}
    <x-slot name="header"></x-slot>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mb-4 flex flex-wrap items-end justify-between gap-3">
            <div>
                <nav class="flex items-center gap-1.5 text-xs text-slate-400">
                    <span>Procurement</span>
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    <span class="text-slate-600 font-medium">{{ $overview ? 'Dashboard' : 'Dashboard Department' }}</span>
                </nav>
                <h2 class="font-semibold text-xl text-slate-900 leading-tight mt-1">{{ $overview ? 'Procurement Overview' : 'Department ' . (auth()->user()->department?->name ?? '-') }}</h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    {{ now()->translatedFormat('l, d F Y') }} &middot; Periode berjalan: {{ now()->translatedFormat('F Y') }}
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if($overview && $role->hasMenuAccess('admin_laporan'))
                    <a href="{{ route('admin.laporan.index') }}" wire:navigate
                       class="inline-flex items-center gap-1.5 h-9 px-3 rounded-md border border-slate-300 bg-white text-sm font-medium text-slate-700 hover:bg-slate-50">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        Laporan
                    </a>
                @endif
                @if($role->hasMenuAccess('admin_permintaan_general') && auth()->user()->department_id)
                    <a href="{{ route('admin.permintaan-barang.general.create') }}" wire:navigate
                       class="inline-flex items-center gap-1.5 h-9 px-3 rounded-md border border-slate-300 bg-white text-sm font-medium text-slate-700 hover:bg-slate-50">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        Buat PB
                    </a>
                @endif
                @if($role->hasMenuAccess('admin_po_list') && auth()->user()->can('po.create'))
                    <a href="{{ route('admin.purchase-orders.create') }}"
                       class="inline-flex items-center gap-1.5 h-9 px-3 rounded-md bg-primary text-sm font-medium text-white hover:bg-[#2d403e]">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        Buat PO
                    </a>
                @endif
            </div>
        </div>

    @if($overview)
        <livewire:admin.admin-dashboard />
    @else
        <livewire:admin.department-dashboard />
    @endif
</x-app-layout>
