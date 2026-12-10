@props(['variant' => 'default'])

@php
$variants = [
    'default' => 'text-slate-500 hover:bg-slate-100 hover:text-slate-900',
    'danger' => 'text-slate-500 hover:bg-red-50 hover:text-red-600',
];
@endphp

{{-- Tombol ikon "ghost" gaya shadcn; label diambil dari atribut title. --}}
<button {{ $attributes->merge([
    'type' => 'button',
    'class' => 'inline-flex size-6 items-center justify-center rounded transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#364e4c]/40 ' . ($variants[$variant] ?? $variants['default']),
    'aria-label' => $attributes->get('title'),
]) }}>
    {{ $slot }}
</button>
