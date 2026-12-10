@props(['title', 'submit' => 'save', 'submitLabel' => 'Simpan', 'cancelUrl'])

{{-- Kartu form halaman tambah/edit (Livewire): wire:submit ke $submit, tombol batal kembali via wire:navigate. --}}
<div class="bg-white rounded-lg shadow overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-200">
        <h3 class="text-lg font-semibold text-slate-900">{{ $title }}</h3>
    </div>

    <form wire:submit="{{ $submit }}" class="p-6">
        <div class="space-y-4">
            {{ $slot }}
        </div>

        <div class="flex justify-end space-x-3 mt-6 pt-6 border-t border-slate-200">
            <a href="{{ $cancelUrl }}" wire:navigate
               class="px-4 py-2 border border-slate-300 rounded-lg text-slate-700 hover:bg-slate-50 transition">
                Batal
            </a>
            <button type="submit" wire:loading.attr="disabled" wire:target="{{ $submit }}"
                    class="px-4 py-2 bg-[#364e4c] text-white rounded-lg hover:bg-[#2d403e] transition disabled:opacity-60">
                <span wire:loading.remove wire:target="{{ $submit }}">{{ $submitLabel }}</span>
                <span wire:loading wire:target="{{ $submit }}">Menyimpan...</span>
            </button>
        </div>
    </form>
</div>
