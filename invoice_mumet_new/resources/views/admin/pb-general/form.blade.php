<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Permintaan Barang General &mdash; {{ $pb ? 'Edit ' . $pb->nomor : 'Create PB' }}
        </h2>
    </x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col">
        <livewire:admin.pb-general-form :pb="$pb" />
    </div>
</x-app-layout>
