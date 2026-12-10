<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Supplier
            </h2>
            <div class="flex gap-2 mr-3">
            <button type="button" x-on:click="Livewire.dispatch('supplier-categories')" class="inline-flex items-center px-3 py-1.5 border border-[#304442] text-[#304442] bg-white rounded-md text-xs font-semibold hover:bg-[#304442] hover:text-white transition-all duration-200">
                Kelola Kategori
            </button>
            <button type="button" x-on:click="Livewire.dispatch('supplier-import')" class="inline-flex items-center px-3 py-1.5 border border-[#304442] text-[#304442] bg-white rounded-md text-xs font-semibold hover:bg-[#304442] hover:text-white transition-all duration-200">
                Import Excel
            </button>
            <button type="button" x-on:click="Livewire.dispatch('supplier-create')" class="inline-flex items-center px-3 py-1.5 border border-[#304442] text-[#304442] bg-white rounded-md text-xs font-semibold hover:bg-[#304442] hover:text-white transition-all duration-200">
                Tambah Supplier
            </button>
            </div>
        </div>
    </x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <livewire:admin.supplier-list />
    </div>
</x-app-layout>
