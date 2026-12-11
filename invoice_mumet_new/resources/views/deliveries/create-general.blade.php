<x-app-layout>
    <div class="py-4">
        <div class="mx-auto px-4 max-w-5xl">
            <a href="{{ route('deliveries.index') }}" class="text-sm text-gray-500 hover:text-gray-700">&larr; Kembali</a>

            <form method="POST" action="{{ route('deliveries.general.store', $po) }}" class="mt-3 space-y-4"
                  x-data="{ qty: @js($po->items->mapWithKeys(fn ($item) => [$item->id => old('qty.' . $item->id, $item->sisaKirim())])) }">
                @csrf

                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
                    <h3 class="text-lg font-bold text-gray-900">Buat Surat Jalan</h3>
                    <p class="text-sm text-gray-500 mt-0.5">
                        PO <b class="text-[#364e4c]">{{ $po->po_number }}</b> · tanggal PO {{ $po->po_date->format('d/m/Y') }}
                        · dikirim ke department <b>{{ $po->pbGeneral?->department?->name ?? '-' }}</b>
                    </p>

                    <div class="mt-5 grid grid-cols-1 sm:grid-cols-4 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Tanggal Kirim</label>
                            {{-- Tampil dd/mm/yyyy (flatpickr altInput), nilai terkirim tetap Y-m-d --}}
                            <input type="text" id="tanggal_kirim" name="tanggal_kirim" value="{{ old('tanggal_kirim', now()->toDateString()) }}" required
                                   placeholder="dd/mm/yyyy"
                                   class="w-full border-gray-300 rounded-md shadow-sm text-sm focus:border-[#364e4c] focus:ring-[#364e4c]">
                            @error('tanggal_kirim') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-3">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Catatan <span class="text-gray-400 font-normal">(opsional)</span></label>
                            <input type="text" name="catatan" value="{{ old('catatan') }}" maxlength="1000"
                                   class="w-full border-gray-300 rounded-md shadow-sm text-sm focus:border-[#364e4c] focus:ring-[#364e4c]">
                        </div>
                    </div>
                </div>

                <div>
                    <p class="text-sm text-gray-600 mb-2">
                        Isi qty yang dikirim sekarang. Boleh kirim sebagian; sisanya bisa dikirim dengan surat jalan berikutnya. Isi 0 untuk barang yang tidak dikirim.
                    </p>
                    <x-table max-height="max-h-none">
                        <x-slot name="head">
                            <tr>
                                <x-table.th class="w-10 text-center">#</x-table.th>
                                <x-table.th>Barang</x-table.th>
                                <x-table.th>Satuan</x-table.th>
                                <x-table.th class="text-right">Qty PO</x-table.th>
                                <x-table.th class="text-right">Sudah Dikirim</x-table.th>
                                <x-table.th class="text-right">Sisa</x-table.th>
                                <x-table.th class="text-right w-32">Qty Kirim</x-table.th>
                            </tr>
                        </x-slot>

                        @foreach($po->items as $item)
                            @php $sisa = $item->sisaKirim(); @endphp
                            <x-table.row class="{{ $sisa <= 0 ? 'text-slate-400' : '' }}">
                                <x-table.td class="text-center text-slate-500 tabular-nums">{{ $loop->iteration }}</x-table.td>
                                <x-table.td>
                                    <div class="font-medium {{ $sisa <= 0 ? 'text-slate-400' : 'text-slate-900' }}">{{ $item->nama_barang }}</div>
                                    <div class="text-slate-500">{{ $item->kode_barang }}</div>
                                </x-table.td>
                                <x-table.td>{{ $item->satuan }}</x-table.td>
                                <x-table.td class="text-right tabular-nums">{{ $item->qty + 0 }}</x-table.td>
                                <x-table.td class="text-right tabular-nums">{{ round($item->qty - $sisa, 2) + 0 }}</x-table.td>
                                <x-table.td class="text-right tabular-nums font-semibold">{{ $sisa + 0 }}</x-table.td>
                                <x-table.td class="text-right">
                                    @if($sisa > 0)
                                        <input type="number" name="qty[{{ $item->id }}]" x-model.number="qty[{{ $item->id }}]" min="0" max="{{ $sisa }}" step="0.01"
                                               class="w-24 border-gray-300 rounded-md shadow-sm text-xs py-1 text-right focus:border-[#364e4c] focus:ring-[#364e4c]">
                                    @else
                                        <span>Selesai</span>
                                    @endif
                                </x-table.td>
                            </x-table.row>
                        @endforeach
                    </x-table>
                </div>

                <div class="flex justify-end gap-2">
                    <a href="{{ route('deliveries.index') }}" class="px-4 py-2 rounded-md text-sm font-medium border border-gray-300 text-gray-700 hover:bg-gray-50">Batal</a>
                    <button type="submit" :disabled="Object.values(qty).every(q => !(q > 0))"
                            onclick="return confirm('Buat surat jalan untuk PO {{ $po->po_number }}?')"
                            class="px-4 py-2 rounded-md text-sm font-medium bg-[#364e4c] hover:bg-[#2f4240] text-white disabled:opacity-50">
                        Simpan Surat Jalan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            flatpickr('#tanggal_kirim', {
                dateFormat: 'Y-m-d',
                altInput: true,
                altFormat: 'd/m/Y',
                minDate: 'today',
            });
        });
    </script>
</x-app-layout>
