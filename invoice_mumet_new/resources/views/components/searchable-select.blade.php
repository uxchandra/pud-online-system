@props(['options' => [], 'placeholder' => '-- Pilih --', 'invalid' => false, 'plain' => false, 'floating' => false])

{{--
    Dropdown dengan kotak pencarian (pengganti select2, tanpa jQuery).
    options: [['id' => 1, 'label' => 'Nama'], ...]. Dipakai dengan wire:model / x-model, contoh:
    <x-searchable-select wire:model="groups.0.supplier_id" :options="$supplierOptions" />
    floating: daftar pilihan dipindah ke <body> dengan posisi fixed, supaya tidak terpotong
    oleh pembungkus overflow (mis. tabel dengan overflow-x-auto).
--}}
<div x-data="{
        value: '',
        open: false,
        query: '',
        options: @js($options),
        floating: @js((bool) $floating),
        panel: null,
        pos: { top: 0, left: 0, width: 0 },
        get filtered() {
            const q = this.query.toLowerCase();
            return this.options.filter(o => o.label.toLowerCase().includes(q)).slice(0, 100);
        },
        get selectedLabel() {
            return this.options.find(o => String(o.id) === String(this.value))?.label ?? '';
        },
        place() {
            if (!this.floating) return;
            const r = this.$refs.trigger.getBoundingClientRect();
            const tinggi = 290;
            const top = r.bottom + tinggi > window.innerHeight && r.top > tinggi ? r.top - tinggi - 4 : r.bottom + 4;
            this.pos = { top, left: r.left, width: Math.max(r.width, 260) };
        },
        toggle() {
            this.open = !this.open;
            if (this.open) {
                this.place();
                this.$nextTick(() => this.panel?.querySelector('input')?.focus());
            }
        },
        choose(option) {
            this.value = String(option.id);
            this.open = false;
            this.query = '';
        },
        clickOutside(e) {
            if (this.open && !this.$el.contains(e.target) && !this.panel?.contains(e.target)) this.open = false;
        },
     }"
     x-modelable="value"
     @click.window="clickOutside($event)"
     @scroll.window.capture="open && floating && !panel?.contains($event.target) && place()"
     @resize.window="open && place()"
     {{ $attributes->merge(['class' => 'relative']) }}>
    <button type="button" x-ref="trigger" @click="toggle()"
            @class([
                'w-full flex items-center justify-between gap-2 px-3 text-left text-sm focus:outline-none',
                // plain: tanpa kotak, menyatu dengan sel tabel
                'bg-transparent py-2 hover:bg-slate-50 focus:bg-[#364e4c]/5' => $plain,
                'ring-1 ring-inset ring-red-500' => $plain && $invalid,
                'rounded-lg border bg-white py-2.5 shadow-sm focus:ring focus:ring-[#364e4c] focus:ring-opacity-20' => ! $plain,
                'border-red-500' => ! $plain && $invalid,
                'border-gray-300 focus:border-[#364e4c]' => ! $plain && ! $invalid,
            ])>
        <span class="truncate" :class="selectedLabel ? 'text-slate-900' : 'text-slate-400'" x-text="selectedLabel || @js($placeholder)"></span>
        <svg class="w-4 h-4 shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
        </svg>
    </button>

    @if($floating)
        <template x-teleport="body">
            <div x-show="open" x-cloak x-transition.opacity.duration.100ms x-init="panel = $el"
                 :style="`top:${pos.top}px;left:${pos.left}px;width:${pos.width}px`"
                 class="fixed z-[70] rounded-lg border border-slate-200 bg-white shadow-lg text-left">
                @include('components.partials.searchable-select-panel')
            </div>
        </template>
    @else
        <div x-show="open" x-cloak x-transition.opacity.duration.100ms x-init="panel = $el"
             class="absolute z-30 mt-1 w-full rounded-lg border border-slate-200 bg-white shadow-lg">
            @include('components.partials.searchable-select-panel')
        </div>
    @endif
</div>
