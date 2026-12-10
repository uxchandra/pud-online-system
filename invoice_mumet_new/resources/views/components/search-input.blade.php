@props(['model' => 'search', 'placeholder' => 'Cari...'])

{{-- Kotak pencarian untuk komponen Livewire: terikat ke properti $model, debounce 350ms, spinner saat memuat. --}}
<div {{ $attributes->merge(['class' => 'relative w-full sm:w-80']) }}>
    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z" />
    </svg>
    <input type="text" wire:model.live.debounce.350ms="{{ $model }}" placeholder="{{ $placeholder }}"
           class="pl-9 pr-9 py-2 border-gray-300 rounded-md shadow-sm text-sm w-full focus:border-[#364e4c] focus:ring focus:ring-[#364e4c] focus:ring-opacity-20">
    <div wire:loading wire:target="{{ $model }}" class="absolute right-3 top-1/2 -translate-y-1/2">
        <svg class="w-4 h-4 text-slate-400 animate-spin" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
        </svg>
    </div>
</div>
