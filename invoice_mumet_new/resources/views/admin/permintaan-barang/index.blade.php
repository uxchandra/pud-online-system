{{-- Halaman sementara: fitur permintaan barang belum dibuat. Variabel: $jenis ('Warehouse' / 'General') --}}
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Permintaan Barang &mdash; {{ $jenis }}
        </h2>
    </x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 px-6 py-12 text-center">
            <h3 class="text-lg font-semibold text-slate-800">Permintaan Barang {{ $jenis }}</h3>
            <p class="mt-2 text-sm text-slate-500">Halaman ini masih dalam pengembangan.</p>
        </div>
    </div>
</x-app-layout>
