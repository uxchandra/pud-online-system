{{-- Isi modal detail PO (dipakai PoWarehouseList). Butuh: $po, $tahap, $invoices --}}
    @php
$rupiah = fn ($n) => number_format((float) $n, 0, ',', '.');
$persen = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', ''), '0'), ',');
$th = 'border border-slate-300 bg-slate-100 px-3 py-2 text-sm font-semibold text-slate-700 whitespace-nowrap';
$td = 'border border-slate-300 px-3 py-2 align-middle text-sm text-slate-800';
$label = 'border border-slate-300 bg-slate-100 px-3 py-2 text-sm font-semibold text-slate-700 w-48 whitespace-nowrap';
$posisi = array_search($tahap, \App\Models\PoWarehouse::LANGKAH, true);
$nomorPb = $po->items->pluck('pbItem.pb.nomor_pb')->filter()->unique()->implode(', ');
$sjAktif = $po->deliveries->where('status', '!=', \App\Models\Delivery::STATUS_CANCELLED);
$qtyPo = (int) $po->items->sum('qty');
$qtyTerima = (int) $po->items->sum(fn ($i) => $i->qtyDiterima());
$judulKartu = 'bg-slate-50 border-b border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-800';
    @endphp
<div class="space-y-4">
{{-- Progres tahap --}}
<div class="bg-white border border-slate-300 px-4 py-4">
    @if($tahap === 'cancelled')
        <x-badge variant="danger" dot>Cancelled</x-badge>
    @else
        <ol class="flex items-start">
            @foreach(\App\Models\PoWarehouse::LANGKAH as $i => $langkah)
                @php
                    $selesai = $posisi !== false && ($i < $posisi || ($i === $posisi && $langkah === 'completed'));
                    $aktif = $posisi !== false && $i === $posisi && $langkah !== 'completed';
                @endphp
                <li class="flex-1 flex flex-col items-center relative">
                    @if($i > 0)
                        <span @class(['absolute top-3 right-1/2 w-full h-0.5', 'bg-[#364e4c]' => $posisi !== false && $i <= $posisi, 'bg-slate-200' => $posisi === false || $i > $posisi])></span>
                    @endif
                    <span @class([
                        'relative z-10 flex size-6 items-center justify-center rounded-full text-xs font-semibold',
                        'bg-[#364e4c] text-white' => $selesai && $langkah !== 'completed',
                        'bg-emerald-500 text-white' => $selesai && $langkah === 'completed',
                        'bg-white text-[#364e4c] ring-2 ring-[#364e4c]' => $aktif,
                        'bg-slate-200 text-slate-500' => ! $selesai && ! $aktif,
                    ])>
                        @if($selesai) &#10003; @else {{ $i + 1 }} @endif
                    </span>
                    <span @class(['mt-1.5 text-xs', 'font-semibold text-slate-900' => $aktif || ($selesai && $langkah === 'completed'), 'text-slate-500' => ! $aktif && ! ($selesai && $langkah === 'completed')])>
                        {{ \App\Models\PoWarehouse::TAHAP[$langkah] }}
                    </span>
                </li>
            @endforeach
        </ol>
    @endif
</div>

{{-- Info PO --}}
<div class="bg-white border border-slate-300 overflow-hidden">
    <div class="{{ $judulKartu }}">PO Information</div>
    <div class="overflow-x-auto">
        <table class="w-full border-collapse">
            <tr>
                <td class="{{ $label }}">PO Number</td><td class="{{ $td }}">{{ $po->nomor_po }}</td>
                <td class="{{ $label }}">Status</td>
                <td class="{{ $td }}">
                    <x-badge :variant="\App\Models\PoWarehouse::STATUS_BADGE[$po->status] ?? 'default'" dot>{{ \App\Models\PoWarehouse::STATUS_LABEL[$po->status] ?? $po->status }}</x-badge>
                    @if($po->purchaseOrder?->status === \App\Models\PurchaseOrder::STATUS_CLOSED)
                        <x-badge variant="default">PO Closed</x-badge>
                    @endif
                </td>
            </tr>
            <tr>
                <td class="{{ $label }}">PO Date</td><td class="{{ $td }} tabular-nums">{{ $po->tanggal_po?->format('d/m/Y') }}</td>
                <td class="{{ $label }}">Delivery Due</td>
                <td class="{{ $td }} tabular-nums">
                    {{ $po->tanggalKirim()->format('d/m/Y') }}
                    @if($tahap === 'open' && $po->tanggalKirim()->isPast())
                        <span class="text-red-600 font-medium">(late)</span>
                    @endif
                </td>
            </tr>
            <tr>
                <td class="{{ $label }}">Supplier</td><td class="{{ $td }}">{{ $po->namaSupplier() }}</td>
                <td class="{{ $label }}">PB Number</td><td class="{{ $td }}">{{ $nomorPb ?: '-' }}</td>
            </tr>
            <tr>
                <td class="{{ $label }}">Checked by</td>
                <td class="{{ $td }}">{{ $po->department?->nama_pejabat ?: '-' }}@if($po->department) <span class="text-slate-500">({{ $po->department->name }})</span>@endif</td>
                <td class="{{ $label }}">Created by</td><td class="{{ $td }}">{{ $po->createdBy?->name ?? '-' }}</td>
            </tr>
            <tr>
                <td class="{{ $label }}">Note</td><td class="{{ $td }}" colspan="3">{{ $po->catatan ?: '-' }}</td>
            </tr>
        </table>
    </div>
</div>

{{-- Item & progres terima --}}
<div class="bg-white border border-slate-300 overflow-hidden">
    <div class="{{ $judulKartu }} flex items-center justify-between gap-3">
        <span>Items</span>
        <span class="font-normal text-slate-600 tabular-nums">Received {{ number_format($qtyTerima) }} / {{ number_format($qtyPo) }}</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full border-collapse">
            <thead>
                <tr>
                    <th class="{{ $th }} w-12 text-center">No</th>
                    <th class="{{ $th }} text-left">Item</th>
                    <th class="{{ $th }} text-left">PB No</th>
                    <th class="{{ $th }} text-right">Qty PO</th>
                    <th class="{{ $th }} text-right">In Transit</th>
                    <th class="{{ $th }} text-right">Received</th>
                    <th class="{{ $th }} text-right">Remaining</th>
                    <th class="{{ $th }} text-right">Unit Price</th>
                    <th class="{{ $th }} text-right">Amount</th>
                </tr>
            </thead>
            <tbody>
                @foreach($po->items as $item)
                    @php $sisa = $item->sisaKirim(); @endphp
                    <tr>
                        <td class="{{ $td }} text-center text-slate-500 tabular-nums">{{ $loop->iteration }}</td>
                        <td class="{{ $td }}">
                            {{ $item->nama_barang }}
                            <span class="block text-xs text-slate-500">{{ $item->kode_barang }}</span>
                        </td>
                        <td class="{{ $td }} whitespace-nowrap">{{ $item->pbItem?->pb?->nomor_pb ?? '-' }}</td>
                        <td class="{{ $td }} text-right tabular-nums whitespace-nowrap">{{ number_format($item->qty) }} {{ $item->satuan }}</td>
                        <td class="{{ $td }} text-right tabular-nums">{{ number_format($item->qtyDalamPengiriman()) ?: '-' }}</td>
                        <td class="{{ $td }} text-right tabular-nums">{{ number_format($item->qtyDiterima()) }}</td>
                        <td class="{{ $td }} text-right tabular-nums {{ $sisa > 0 && $sjAktif->isNotEmpty() ? 'text-red-600 font-semibold' : '' }}">{{ number_format($sisa) }}</td>
                        <td class="{{ $td }} text-right tabular-nums">{{ $rupiah($item->unit_price) }}</td>
                        <td class="{{ $td }} text-right tabular-nums">{{ $rupiah($item->amount) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot class="tabular-nums">
                <tr><td colspan="8" class="{{ $td }} text-right font-semibold">Total</td><td class="{{ $td }} text-right">{{ $rupiah($po->total_amount) }}</td></tr>
                <tr><td colspan="8" class="{{ $td }} text-right">Discount {{ $persen($po->discount_percent) }}%</td><td class="{{ $td }} text-right">{{ $rupiah($po->discount_amount) }}</td></tr>
                <tr><td colspan="8" class="{{ $td }} text-right">Subtotal</td><td class="{{ $td }} text-right">{{ $rupiah($po->subtotal_amount) }}</td></tr>
                <tr><td colspan="8" class="{{ $td }} text-right">VAT {{ $persen($po->vat_percent) }}%</td><td class="{{ $td }} text-right">{{ $rupiah($po->vat_amount) }}</td></tr>
                <tr><td colspan="8" class="{{ $td }} text-right font-semibold">Grand Total</td><td class="{{ $td }} text-right font-semibold">{{ $rupiah($po->grand_total) }}</td></tr>
            </tfoot>
        </table>
    </div>
</div>

{{-- Surat jalan --}}
<div class="bg-white border border-slate-300 overflow-hidden">
    <div class="{{ $judulKartu }}">Delivery Notes</div>
    @if($po->deliveries->isEmpty())
        <p class="px-4 py-4 text-sm text-slate-500">Belum ada surat jalan dari supplier.</p>
    @else
        <div class="overflow-x-auto">
            <table class="w-full border-collapse">
                <thead>
                    <tr>
                        <th class="{{ $th }} text-left">Delivery Note</th>
                        <th class="{{ $th }} text-left">Ship Date</th>
                        <th class="{{ $th }} text-left">Received Date</th>
                        <th class="{{ $th }} text-right">Qty Shipped</th>
                        <th class="{{ $th }} text-right">Qty Received</th>
                        <th class="{{ $th }} text-left">Status</th>
                        <th class="{{ $th }} text-left">Invoice</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($po->deliveries as $sj)
                        @php $batal = $sj->status === \App\Models\Delivery::STATUS_CANCELLED; @endphp
                        <tr @class(['opacity-50' => $batal])>
                            <td class="{{ $td }} whitespace-nowrap">
                                <a href="{{ route('admin.delivery.print', $sj) }}" target="_blank" class="font-medium text-[#364e4c] underline underline-offset-2">{{ $sj->nomor_sj }}</a>
                            </td>
                            <td class="{{ $td }} tabular-nums whitespace-nowrap">{{ $sj->tanggal_kirim?->format('d/m/Y') ?? '-' }}</td>
                            <td class="{{ $td }} tabular-nums whitespace-nowrap">{{ $sj->tanggal_terima?->format('d/m/Y') ?? '-' }}</td>
                            <td class="{{ $td }} text-right tabular-nums">{{ number_format($sj->items->sum('qty_kirim')) }}</td>
                            <td class="{{ $td }} text-right tabular-nums">{{ $sj->sudahDiterima() ? number_format($sj->items->sum('qty_terima')) : '-' }}</td>
                            <td class="{{ $td }} whitespace-nowrap">
                                <x-badge :variant="\App\Models\Delivery::STATUS_BADGE[$sj->status] ?? 'default'" dot>{{ \App\Models\Delivery::STATUS_LABEL[$sj->status] ?? $sj->status }}</x-badge>
                            </td>
                            <td class="{{ $td }} whitespace-nowrap">
                                @if($sj->invoice)
                                    {{ $sj->invoice->invoice_number }}
                                @elseif($sj->sudahDiterima())
                                    <span class="text-amber-700">Not invoiced yet</span>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

{{-- Invoice & pembayaran --}}
<div class="bg-white border border-slate-300 overflow-hidden">
    <div class="{{ $judulKartu }}">Invoices &amp; Payment</div>
    @if($invoices->isEmpty())
        <p class="px-4 py-4 text-sm text-slate-500">Belum ada invoice dari supplier.</p>
    @else
        <div class="overflow-x-auto">
            <table class="w-full border-collapse">
                <thead>
                    <tr>
                        <th class="{{ $th }} text-left">Invoice Number</th>
                        <th class="{{ $th }} text-left">Invoice Date</th>
                        <th class="{{ $th }} text-right">Total</th>
                        <th class="{{ $th }} text-left">Status</th>
                        <th class="{{ $th }} text-left">Paid Date</th>
                        <th class="{{ $th }} text-right">Paid Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($invoices as $inv)
                        <tr>
                            <td class="{{ $td }} whitespace-nowrap font-medium">{{ $inv->invoice_number }}</td>
                            <td class="{{ $td }} tabular-nums whitespace-nowrap">{{ $inv->invoice_date?->format('d/m/Y') ?? '-' }}</td>
                            <td class="{{ $td }} text-right tabular-nums">{{ $rupiah($inv->grand_total) }}</td>
                            <td class="{{ $td }} whitespace-nowrap">
                                <x-badge :variant="\App\Models\Invoice::STATUS_BADGE[$inv->statusEfektif()] ?? 'default'" dot>{{ \App\Models\Invoice::STATUS_LABEL[$inv->statusEfektif()] ?? $inv->statusEfektif() }}</x-badge>
                            </td>
                            <td class="{{ $td }} tabular-nums whitespace-nowrap">{{ $inv->paid_at?->format('d/m/Y') ?? '-' }}</td>
                            <td class="{{ $td }} text-right tabular-nums">{{ $inv->paid_amount !== null ? $rupiah($inv->paid_amount) : '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
</div>
