{{-- Isi daftar pilihan x-searchable-select (kotak cari + daftar), dipakai mode biasa & floating. --}}
<div class="p-2 border-b border-slate-100">
    <input type="text" x-ref="search" x-model="query" placeholder="Cari..."
           @keydown.enter.prevent="filtered.length && choose(filtered[0])"
           @keydown.escape.stop="open = false"
           class="w-full rounded-md border-gray-300 text-sm py-1.5 focus:border-[#364e4c] focus:ring focus:ring-[#364e4c] focus:ring-opacity-20">
</div>
<ul class="max-h-56 overflow-y-auto py-1 text-sm">
    <template x-for="option in filtered" :key="option.id">
        <li>
            <button type="button" @click="choose(option)" x-text="option.label"
                    class="w-full px-3 py-2 text-left hover:bg-slate-100"
                    :class="String(option.id) === String(value) && 'bg-[#364e4c]/10 font-medium text-[#364e4c]'"></button>
        </li>
    </template>
    <li x-show="!filtered.length" class="px-3 py-2 text-slate-400">Tidak ditemukan</li>
</ul>
