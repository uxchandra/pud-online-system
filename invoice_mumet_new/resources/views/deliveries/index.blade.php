<x-app-layout>
    <div class="py-4">
        <div class="mx-auto px-4 space-y-6">

            {{-- PO yang masih perlu dikirim --}}
            <div>
                <h3 class="text-base font-bold text-gray-900 mb-3">PO Menunggu Pengiriman</h3>
                <x-table>
                    <x-slot name="head">
                        <tr>
                            <x-table.th class="w-10 text-center">#</x-table.th>
                            <x-table.th>No PO</x-table.th>
                            <x-table.th>Tgl PO</x-table.th>
                            <x-table.th>Jadwal Kirim</x-table.th>
                            <x-table.th class="text-right">Barang</x-table.th>
                            <x-table.th class="text-right">Qty PO</x-table.th>
                            <x-table.th class="text-right">Sisa Kirim</x-table.th>
                            <x-table.th>Aksi</x-table.th>
                        </tr>
                    </x-slot>

                    @forelse($poTerbuka as $po)
                        @php $terlambat = $po->tanggalKirim()->endOfDay()->isPast(); @endphp
                        <x-table.row>
                            <x-table.td class="text-center text-slate-500 tabular-nums">{{ $loop->iteration }}</x-table.td>
                            <x-table.td class="whitespace-nowrap font-medium text-slate-900">{{ $po->nomor_po }}</x-table.td>
                            <x-table.td class="whitespace-nowrap tabular-nums">{{ $po->tanggal_po->format('d/m/Y') }}</x-table.td>
                            <x-table.td class="whitespace-nowrap tabular-nums {{ $terlambat ? 'text-red-600 font-semibold' : '' }}">
                                {{ $po->tanggalKirim()->format('d/m/Y') }}
                                @if($terlambat)
                                    <span class="ml-1 rounded bg-red-50 px-1.5 py-0.5 text-[10px] font-medium text-red-700 ring-1 ring-inset ring-red-200">Terlambat</span>
                                @endif
                            </x-table.td>
                            <x-table.td class="text-right tabular-nums">{{ $po->items->count() }}</x-table.td>
                            <x-table.td class="text-right tabular-nums">{{ number_format($po->items->sum('qty')) }}</x-table.td>
                            <x-table.td class="text-right tabular-nums font-semibold">{{ number_format($po->items->sum(fn ($item) => $item->sisaKirim())) }}</x-table.td>
                            <x-table.td class="whitespace-nowrap">
                                <a href="{{ route('deliveries.create', $po) }}"
                                   class="inline-flex items-center px-2.5 py-1 bg-[#364e4c] text-white rounded text-xs font-medium hover:bg-[#2f4240]">
                                    Buat Surat Jalan
                                </a>
                            </x-table.td>
                        </x-table.row>
                    @empty
                        <tr>
                            <td colspan="8" class="py-8 text-center text-xs text-slate-500">Tidak ada PO yang perlu dikirim.</td>
                        </tr>
                    @endforelse
                </x-table>
            </div>

            {{-- PO General (barang untuk department, dikonfirmasi department penerima) --}}
            @if($poGeneralTerbuka->isNotEmpty())
                <div>
                    <h3 class="text-base font-bold text-gray-900 mb-1">PO General Menunggu Pengiriman</h3>
                    <p class="text-xs text-slate-500 mb-3">Barang dikirim ke department pemesan, bukan ke gudang. Penerimaan dikonfirmasi oleh admin department.</p>
                    <x-table>
                        <x-slot name="head">
                            <tr>
                                <x-table.th class="w-10 text-center">#</x-table.th>
                                <x-table.th>No PO</x-table.th>
                                <x-table.th>Tgl PO</x-table.th>
                                <x-table.th>Department Penerima</x-table.th>
                                <x-table.th class="text-right">Barang</x-table.th>
                                <x-table.th class="text-right">Qty PO</x-table.th>
                                <x-table.th class="text-right">Sisa Kirim</x-table.th>
                                <x-table.th>Aksi</x-table.th>
                            </tr>
                        </x-slot>

                        @foreach($poGeneralTerbuka as $po)
                            <x-table.row>
                                <x-table.td class="text-center text-slate-500 tabular-nums">{{ $loop->iteration }}</x-table.td>
                                <x-table.td class="whitespace-nowrap font-medium text-slate-900">{{ $po->po_number }}</x-table.td>
                                <x-table.td class="whitespace-nowrap tabular-nums">{{ $po->po_date->format('d/m/Y') }}</x-table.td>
                                <x-table.td class="whitespace-nowrap">{{ $po->pbGeneral?->department?->name ?? '-' }}</x-table.td>
                                <x-table.td class="text-right tabular-nums">{{ $po->items->count() }}</x-table.td>
                                <x-table.td class="text-right tabular-nums">{{ $po->items->sum('qty') + 0 }}</x-table.td>
                                <x-table.td class="text-right tabular-nums font-semibold">{{ $po->items->sum(fn ($item) => $item->sisaKirim()) + 0 }}</x-table.td>
                                <x-table.td class="whitespace-nowrap">
                                    <a href="{{ route('deliveries.general.create', $po) }}"
                                       class="inline-flex items-center px-2.5 py-1 bg-[#364e4c] text-white rounded text-xs font-medium hover:bg-[#2f4240]">
                                        Buat Surat Jalan
                                    </a>
                                </x-table.td>
                            </x-table.row>
                        @endforeach
                    </x-table>
                </div>
            @endif

            {{-- Riwayat surat jalan --}}
            <div>
                <h3 class="text-base font-bold text-gray-900 mb-3">Surat Jalan Saya</h3>
                <x-table>
                    <x-slot name="head">
                        <tr>
                            <x-table.th class="w-10 text-center">#</x-table.th>
                            <x-table.th>No Surat Jalan</x-table.th>
                            <x-table.th>No PO</x-table.th>
                            <x-table.th>Tgl Kirim</x-table.th>
                            <x-table.th class="text-right">Qty</x-table.th>
                            <x-table.th>Status</x-table.th>
                            <x-table.th>Aksi</x-table.th>
                        </tr>
                    </x-slot>

                    @forelse($deliveries as $delivery)
                        <x-table.row>
                            <x-table.td class="text-center text-slate-500 tabular-nums">{{ $deliveries->firstItem() + $loop->index }}</x-table.td>
                            <x-table.td class="whitespace-nowrap font-medium text-slate-900">{{ $delivery->nomor_sj }}</x-table.td>
                            <x-table.td class="whitespace-nowrap">{{ $delivery->po->nomor_po }}</x-table.td>
                            <x-table.td class="whitespace-nowrap tabular-nums">{{ $delivery->tanggal_kirim->format('d/m/Y') }}</x-table.td>
                            <x-table.td class="text-right tabular-nums">{{ number_format($delivery->items_sum_qty_kirim) }}</x-table.td>
                            <x-table.td class="whitespace-nowrap">
                                <x-badge :variant="\App\Models\Delivery::STATUS_BADGE[$delivery->status] ?? 'default'" dot>
                                    {{ \App\Models\Delivery::STATUS_LABEL[$delivery->status] ?? $delivery->status }}
                                </x-badge>
                            </x-table.td>
                            <x-table.td class="whitespace-nowrap">
                                <div class="flex items-center gap-3 font-medium">
                                    <a href="{{ route('deliveries.show', $delivery) }}" class="text-[#364e4c] underline underline-offset-2 hover:text-[#2f4240]">Detail</a>
                                    @if($delivery->status !== \App\Models\Delivery::STATUS_CANCELLED)
                                        <a href="{{ route('deliveries.print', $delivery) }}" target="_blank" class="text-[#364e4c] underline underline-offset-2 hover:text-[#2f4240]">Cetak</a>
                                    @endif
                                    @if($delivery->status === \App\Models\Delivery::STATUS_SHIPPED)
                                        <form method="POST" action="{{ route('deliveries.cancel', $delivery) }}"
                                              onsubmit="return confirm('Batalkan surat jalan {{ $delivery->nomor_sj }}?')">
                                            @csrf
                                            <button type="submit" class="text-red-600 underline underline-offset-2 hover:text-red-700">Batal</button>
                                        </form>
                                    @endif
                                </div>
                            </x-table.td>
                        </x-table.row>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-xs text-slate-500">Belum ada surat jalan.</td>
                        </tr>
                    @endforelse
                </x-table>
                @if($deliveries->hasPages())
                    <div class="pt-4">{{ $deliveries->links() }}</div>
                @endif
            </div>

            @if($suratJalanGeneral->total() > 0)
                <div>
                    <h3 class="text-base font-bold text-gray-900 mb-3">Surat Jalan PO General</h3>
                    <x-table>
                        <x-slot name="head">
                            <tr>
                                <x-table.th class="w-10 text-center">#</x-table.th>
                                <x-table.th>No Surat Jalan</x-table.th>
                                <x-table.th>No PO</x-table.th>
                                <x-table.th>Department</x-table.th>
                                <x-table.th>Tgl Kirim</x-table.th>
                                <x-table.th class="text-right">Qty</x-table.th>
                                <x-table.th>Status</x-table.th>
                                <x-table.th>Aksi</x-table.th>
                            </tr>
                        </x-slot>

                        @foreach($suratJalanGeneral as $sj)
                            <x-table.row>
                                <x-table.td class="text-center text-slate-500 tabular-nums">{{ $suratJalanGeneral->firstItem() + $loop->index }}</x-table.td>
                                <x-table.td class="whitespace-nowrap font-medium text-slate-900">{{ $sj->nomor_sj }}</x-table.td>
                                <x-table.td class="whitespace-nowrap">{{ $sj->purchaseOrder->po_number }}</x-table.td>
                                <x-table.td class="whitespace-nowrap">{{ $sj->purchaseOrder->pbGeneral?->department?->name ?? '-' }}</x-table.td>
                                <x-table.td class="whitespace-nowrap tabular-nums">{{ $sj->tanggal_kirim->format('d/m/Y') }}</x-table.td>
                                <x-table.td class="text-right tabular-nums">{{ $sj->items_sum_qty_kirim + 0 }}</x-table.td>
                                <x-table.td class="whitespace-nowrap">
                                    <x-badge :variant="\App\Models\GeneralDelivery::STATUS_BADGE[$sj->status] ?? 'default'" dot>
                                        {{ \App\Models\GeneralDelivery::STATUS_LABEL[$sj->status] ?? $sj->status }}
                                    </x-badge>
                                </x-table.td>
                                <x-table.td class="whitespace-nowrap">
                                    <div class="flex items-center gap-3 font-medium">
                                        <a href="{{ route('deliveries.general.show', $sj) }}" class="text-[#364e4c] underline underline-offset-2 hover:text-[#2f4240]">Detail</a>
                                        @if($sj->status !== \App\Models\GeneralDelivery::STATUS_CANCELLED)
                                            <a href="{{ route('deliveries.general.print', $sj) }}" target="_blank" class="text-[#364e4c] underline underline-offset-2 hover:text-[#2f4240]">Cetak</a>
                                        @endif
                                        @if($sj->menungguKonfirmasi())
                                            <form method="POST" action="{{ route('deliveries.general.cancel', $sj) }}"
                                                  onsubmit="return confirm('Batalkan surat jalan {{ $sj->nomor_sj }}?')">
                                                @csrf
                                                <button type="submit" class="text-red-600 underline underline-offset-2 hover:text-red-700">Batal</button>
                                            </form>
                                        @endif
                                    </div>
                                </x-table.td>
                            </x-table.row>
                        @endforeach
                    </x-table>
                    @if($suratJalanGeneral->hasPages())
                        <div class="pt-4">{{ $suratJalanGeneral->links() }}</div>
                    @endif
                </div>
            @endif
        </div>
    </div>

    {{-- Notifikasi SJ dibuat / dibatalkan: SweetAlert yang menutup sendiri (tombol cetak untuk SJ baru) --}}
    @if($notif = session('notif_sj'))
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const notif = @js($notif);
                Swal.fire({
                    icon: 'success',
                    title: notif.judul,
                    text: notif.pesan ?? '',
                    timer: notif.cetak ? 4000 : 2000,
                    timerProgressBar: true,
                    showConfirmButton: !! notif.cetak,
                    confirmButtonText: 'Cetak Surat Jalan',
                    confirmButtonColor: '#364e4c',
                }).then(function (hasil) {
                    if (hasil.isConfirmed && notif.cetak) window.open(notif.cetak, '_blank');
                });
            });
        </script>
    @endif
</x-app-layout>
