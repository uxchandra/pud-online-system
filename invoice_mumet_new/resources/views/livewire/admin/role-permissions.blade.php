<form wire:submit="save">
    {{-- Info --}}
    <div class="mb-6 bg-indigo-50 border border-indigo-200 rounded-xl p-4 text-sm text-indigo-800">
        <strong>Catatan:</strong> Menu yang dicentang tampil di sidebar dan halamannya bisa dibuka oleh role
        <strong class="capitalize">{{ $role->name }}</strong>; menu yang tidak dicentang tidak bisa dibuka (403).
        Izin aksi di bawah menu mengatur apa yang boleh dilakukan di dalam menu tersebut. Role <strong>admin</strong> selalu punya semua akses.
    </div>

    <div class="space-y-6">
        @forelse($menus as $group => $groupMenus)
            @php
                $groupIds = $groupMenus->pluck('id')->map(fn ($id) => (string) $id)->all();
                $groupChecked = count(array_intersect($groupIds, $selected));
            @endphp
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden" wire:key="menu-group-{{ $loop->index }}">
                <div class="px-6 py-4 border-b border-slate-100 bg-slate-50 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <div class="w-2 h-2 rounded-full bg-[#364e4c]"></div>
                        <h3 class="font-semibold text-slate-800 text-sm">{{ $group ?: 'Umum' }}</h3>
                        <span class="text-xs text-slate-400">({{ $groupChecked }}/{{ count($groupIds) }} menu)</span>
                    </div>
                    <button type="button" wire:click="toggleGroup(@js($groupIds))" class="text-xs text-indigo-600 hover:text-indigo-800 font-medium transition">
                        {{ $groupChecked === count($groupIds) ? 'Hapus Semua' : 'Pilih Semua' }}
                    </button>
                </div>

                <div class="divide-y divide-slate-100">
                    @foreach($groupMenus as $menu)
                        @php $checked = in_array((string) $menu->id, $selected, true); @endphp
                        <label class="flex items-center gap-4 px-6 py-4 hover:bg-slate-50 cursor-pointer transition group" wire:key="menu-{{ $menu->id }}">
                            <input type="checkbox" wire:model.live="selected" value="{{ $menu->id }}"
                                   class="w-5 h-5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">

                            <div class="w-9 h-9 rounded-lg bg-slate-100 group-hover:bg-indigo-50 flex items-center justify-center transition shrink-0">
                                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    @if($menu->icon)
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $menu->icon }}"></path>
                                    @endif
                                </svg>
                            </div>

                            <div class="flex-1 min-w-0">
                                <div class="text-sm font-semibold text-slate-800">{{ $menu->name }}</div>
                                <div class="text-xs text-slate-400 mt-0.5 font-mono">{{ $menu->route_name ?? '-' }}</div>
                            </div>

                            <span @class([
                                'shrink-0 inline-flex items-center gap-1 text-xs px-2 py-1 rounded-full font-medium',
                                'bg-emerald-100 text-emerald-700' => $checked,
                                'bg-slate-100 text-slate-500' => ! $checked,
                            ])>
                                <span @class(['w-1.5 h-1.5 rounded-full inline-block', 'bg-emerald-500' => $checked, 'bg-slate-400' => ! $checked])></span>
                                {{ $checked ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </label>

                        {{-- Izin aksi di dalam menu (hanya berlaku bila menunya aktif) --}}
                        @if($permissions->has($menu->id))
                            <div @class(['pl-[4.75rem] pr-6 pb-4 -mt-2 space-y-2', 'opacity-50' => ! $checked]) wire:key="menu-perm-{{ $menu->id }}">
                                <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Izin aksi</p>
                                @foreach($permissions[$menu->id] as $permission)
                                    <label class="flex items-start gap-3 cursor-pointer" wire:key="perm-{{ $permission->id }}">
                                        <input type="checkbox" wire:model.live="selectedPermissions" value="{{ $permission->id }}" @disabled(! $checked)
                                               class="mt-0.5 w-4 h-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 disabled:cursor-not-allowed">
                                        <span class="text-sm">
                                            <span class="font-medium text-slate-700">{{ $permission->name }}</span>
                                            <span class="text-xs font-mono text-slate-400 ml-1">{{ $permission->key }}</span>
                                            @if($permission->description)
                                                <span class="block text-xs text-slate-500">{{ $permission->description }}</span>
                                            @endif
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>
        @empty
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-12 text-center">
                <p class="text-slate-500 text-sm">Belum ada menu yang tersedia.</p>
            </div>
        @endforelse
    </div>

    <div class="mt-6 flex items-center justify-between bg-white rounded-xl border border-slate-200 px-6 py-4 shadow-sm">
        <div class="text-sm text-slate-500">
            <span class="font-semibold text-slate-800">{{ count($selected) }}</span> menu dipilih
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.roles.index') }}" wire:navigate
               class="px-5 py-2.5 text-sm font-medium text-slate-600 bg-slate-100 rounded-lg hover:bg-slate-200 transition">
                Batal
            </a>
            <button type="submit" wire:loading.attr="disabled" wire:target="save"
                    class="px-5 py-2.5 text-sm font-semibold text-white bg-indigo-600 rounded-lg hover:bg-indigo-700 transition shadow-sm disabled:opacity-60">
                <span wire:loading.remove wire:target="save">Simpan Permission</span>
                <span wire:loading wire:target="save">Menyimpan...</span>
            </button>
        </div>
    </div>
</form>
