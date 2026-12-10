@props(['variant' => 'default', 'dot' => false])

@php
$variants = [
    'default' => ['bg-slate-100 text-slate-700 ring-slate-200', 'bg-slate-400'],
    'success' => ['bg-emerald-50 text-emerald-700 ring-emerald-200', 'bg-emerald-500'],
    'warning' => ['bg-amber-50 text-amber-700 ring-amber-200', 'bg-amber-500'],
    'danger' => ['bg-red-50 text-red-700 ring-red-200', 'bg-red-500'],
    'brand' => ['bg-[#364e4c]/10 text-[#364e4c] ring-[#364e4c]/20', 'bg-[#364e4c]'],
];
[$classes, $dotClass] = $variants[$variant] ?? $variants['default'];
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset $classes"]) }}>
    @if($dot)
        <span class="size-1.5 rounded-full {{ $dotClass }}"></span>
    @endif
    {{ $slot }}
</span>
