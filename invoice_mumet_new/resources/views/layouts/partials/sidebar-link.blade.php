{{-- Satu item menu sidebar. Variabel: $menu (App\Models\Menu), $spaRoutes dari layouts.app --}}
<a href="{{ $menu->route_name ? route($menu->route_name) : '#' }}"
   @if(in_array($menu->route_name, $spaRoutes)) wire:navigate @endif
   wire:current
   :title="!sidebarOpen ? '{{ $menu->name }}' : ''"
   class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg transition group text-white/80 hover:bg-white/5 hover:text-white data-[current]:text-white data-[current]:shadow-lg data-[current]:hover:bg-transparent">
    <svg class="w-5 h-5 shrink-0" :class="sidebarOpen ? 'mr-3' : 'mx-auto'" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        @if($menu->icon)
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $menu->icon }}"></path>
        @endif
    </svg>
    <span x-show="sidebarOpen" x-transition class="truncate">{{ $menu->name }}</span>
</a>
