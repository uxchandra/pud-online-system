{{-- Notifikasi singkat; dipicu dari Livewire: $this->dispatch('toast', type: 'success'|'error', message: '...') --}}
<div x-data="{ show: false, type: 'success', message: '', timer: null }"
     x-on:toast.window="type = $event.detail.type; message = $event.detail.message; show = true; clearTimeout(timer); timer = setTimeout(() => show = false, 3000)"
     x-show="show" x-transition x-cloak
     class="fixed bottom-6 right-6 z-[60]">
    <div class="px-4 py-3 rounded-lg shadow-lg border text-sm font-medium flex items-center gap-2"
         :class="{ success: 'bg-emerald-50 border-emerald-200 text-emerald-800', warning: 'bg-amber-50 border-amber-200 text-amber-800' }[type] ?? 'bg-red-50 border-red-200 text-red-800'">
        <span x-text="message"></span>
    </div>
</div>
