{{-- Detail surat jalan PO General (portal supplier) --}}
@php $fmt = fn ($n) => $n === null ? '-' : rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ','); @endphp
<x-app-layout>
    <div class="py-4">
        <div class="mx-auto px-4 max-w-5xl space-y-4">
            <a href="{{ route('deliveries.index') }}" class="text-sm text-gray-500 hover:text-gray-700">&larr; Kembali</a>

            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
                    <div>
                        <p class="text-xs font-medium text-gray-500 uppercase">Surat Jalan PO General</p>
                        <h3 class="text-xl font-bold text-[#364e4c]">{{ $delivery->nomor_sj }}</h3>
                        <div class="mt-1">
                            <x-badge :variant="\App\Models\GeneralDelivery::STATUS_BADGE[$delivery->status] ?? 'default'" dot>
                                {{ \App\Models\GeneralDelivery::STATUS_LABEL[$delivery->status] ?? $delivery->status }}
                            </x-badge>
                        </div>
                    </div>
                    @if($delivery->status !== \App\Models\GeneralDelivery::STATUS_CANCELLED)
                        <a href="{{ route('deliveries.general.print', $delivery) }}" target="_blank"
                           class="inline-flex items-center justify-center px-4 py-2 rounded-md text-sm font-medium bg-[#364e4c] text-white hover:bg-[#2f4240]">
                            Cetak Surat Jalan
                        </a>
                    @endif
                </div>

                <dl class="grid grid-cols-2 sm:grid-cols-4 gap-4 mt-5 text-sm">
                    <div><dt class="text-xs text-gray-500">No PO</dt><dd class="font-medium text-gray-900">{{ $delivery->purchaseOrder->po_number }}</dd></div>
                    <div><dt class="text-xs text-gray-500">Department Penerima</dt><dd class="font-medium text-gray-900">{{ $delivery->purchaseOrder->pbGeneral?->department?->name ?? '-' }}</dd></div>
                    <div><dt class="text-xs text-gray-500">Tanggal Kirim</dt><dd class="font-medium text-gray-900">{{ $delivery->tanggal_kirim->format('d/m/Y') }}</dd></div>
                    <div><dt class="text-xs text-gray-500">Dikonfirmasi</dt><dd class="font-medium text-gray-900">{{ $delivery->tanggal_terima?->format('d/m/Y H:i') ?? '-' }}{{ $delivery->penerima ? ' · ' . $delivery->penerima->name : '' }}</dd></div>
                </dl>
                @if($delivery->catatan)
                    <p class="text-sm text-gray-600 mt-4 pt-4 border-t border-gray-100"><span class="text-gray-500">Catatan:</span> {{ $delivery->catatan }}</p>
                @endif
                @if($delivery->catatan_terima)
                    <p @class(['text-sm mt-3 rounded-md px-3 py-2', 'bg-red-50 text-red-800' => $delivery->status === 'rejected', 'bg-slate-50 text-slate-700' => $delivery->status !== 'rejected'])>
                        <span class="font-medium">{{ $delivery->status === 'rejected' ? 'Alasan ditolak' : 'Catatan penerima' }}:</span> {{ $delivery->catatan_terima }}
                    </p>
                @endif
            </div>

            <div>
                <h4 class="text-base font-bold text-gray-900 mb-3">Barang</h4>
                <x-table max-height="max-h-none">
                    <x-slot name="head">
                        <tr>
                            <x-table.th class="w-10 text-center">#</x-table.th>
                            <x-table.th>Barang</x-table.th>
                            <x-table.th>Satuan</x-table.th>
                            <x-table.th class="text-right">Qty Kirim</x-table.th>
                            <x-table.th class="text-right">Qty Diterima</x-table.th>
                            <x-table.th class="text-right">Selisih</x-table.th>
                        </tr>
                    </x-slot>

                    @foreach($delivery->items as $item)
                        @php $selisih = $delivery->sudahDiterima() ? $item->qty_terima - $item->qty_kirim : null; @endphp
                        <x-table.row>
                            <x-table.td class="text-center text-slate-500 tabular-nums">{{ $loop->iteration }}</x-table.td>
                            <x-table.td>
                                <div class="font-medium text-slate-900">{{ $item->nama_barang }}</div>
                                <div class="text-slate-500">{{ $item->kode_barang }}</div>
                            </x-table.td>
                            <x-table.td>{{ $item->satuan }}</x-table.td>
                            <x-table.td class="text-right tabular-nums">{{ $fmt($item->qty_kirim) }}</x-table.td>
                            <x-table.td class="text-right tabular-nums">{{ $delivery->sudahDiterima() ? $fmt($item->qty_terima) : '-' }}</x-table.td>
                            <x-table.td class="text-right tabular-nums {{ $selisih < 0 ? 'text-red-600 font-semibold' : '' }}">{{ $fmt($selisih) }}</x-table.td>
                        </x-table.row>
                    @endforeach
                </x-table>
            </div>
        </div>
    </div>
</x-app-layout>
