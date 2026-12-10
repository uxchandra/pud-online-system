<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Create PO — Warehouse
        </h2>
    </x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col">
        <livewire:admin.po-warehouse-form :items="$items" />
    </div>
</x-app-layout>
