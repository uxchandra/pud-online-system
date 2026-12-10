<div class="flex-1 flex flex-col">
    @php
        $rp = fn ($nilai) => number_format((float) $nilai, 0, ',', '.');
        $tombol = 'px-4 py-2 rounded-md text-sm font-medium whitespace-nowrap text-center';
        $input = 'w-full border-gray-300 rounded-md shadow-sm text-sm focus:border-[#364e4c] focus:ring focus:ring-[#364e4c] focus:ring-opacity-20';
    @endphp

    {{-- Toolbar --}}
    <div class="pb-3 flex flex-col sm:flex-row gap-3 sm:items-center sm:justify-between shrink-0">
        <h3 class="text-lg font-semibold text-slate-900">Invoice</h3>
        <div class="flex flex-col sm:flex-row gap-2 sm:items-center">
            <x-per-page-select id="invoicePerPage" wire:model.live="perPage" />
            <x-search-input placeholder="Search invoice / PO number / supplier..." />
            <button type="button" wire:click="bukaImport" class="{{ $tombol }} bg-[#364e4c] hover:bg-[#2f4240] text-white">Import Payment</button>
        </div>
    </div>

    {{-- Tab --}}
    <div class="mb-3 border-b border-slate-200 overflow-x-auto shrink-0">
        <nav class="flex gap-1 -mb-px">
            @foreach(\App\Livewire\Admin\InvoiceList::TAB as $key => $label)
                <button type="button" wire:click="pilihTab('{{ $key }}')" wire:key="tab-{{ $key }}"
                        @class([
                            'flex items-center gap-2 whitespace-nowrap border-b-2 px-4 py-2 text-sm font-medium transition-colors',
                            'border-[#364e4c] text-[#364e4c]' => $tabAktif === $key,
                            'border-transparent text-slate-500 hover:text-slate-800 hover:border-slate-300' => $tabAktif !== $key,
                        ])>
                    {{ $label }}
                    <span @class([
                        'rounded-full px-2 py-0.5 text-xs tabular-nums',
                        'bg-[#364e4c] text-white' => $tabAktif === $key,
                        'bg-slate-100 text-slate-600' => $tabAktif !== $key,
                    ])>{{ $jumlah[$key] ?? 0 }}</span>
                </button>
            @endforeach
        </nav>
    </div>

    <div wire:loading.class="opacity-60 pointer-events-none" wire:target="search,pilihTab,perPage,gotoPage,nextPage,previousPage" class="transition-opacity">
        <x-table>
            <x-slot name="head">
                <tr>
                    <x-table.th class="w-10 text-center">#</x-table.th>
                    <x-table.th>Invoice Number</x-table.th>
                    <x-table.th>Invoice Date</x-table.th>
                    <x-table.th>Supplier</x-table.th>
                    <x-table.th>PO Number</x-table.th>
                    <x-table.th>Delivery Note</x-table.th>
                    <x-table.th class="text-right">Total</x-table.th>
                    <x-table.th>Status</x-table.th>
                    <x-table.th>Payment</x-table.th>
                    <x-table.th class="w-32">Action</x-table.th>
                </tr>
            </x-slot>

            @forelse($invoices as $invoice)
                <x-table.row wire:key="invoice-{{ $invoice->id }}">
                    <x-table.td class="bg-slate-50 text-center text-slate-500 tabular-nums">{{ $invoices->firstItem() + $loop->index }}</x-table.td>
                    <x-table.td class="whitespace-nowrap font-medium text-slate-900">{{ $invoice->invoice_number }}</x-table.td>
                    <x-table.td class="whitespace-nowrap tabular-nums">{{ $invoice->invoice_date?->format('d/m/Y') ?? '-' }}</x-table.td>
                    <x-table.td class="whitespace-nowrap">{{ $invoice->ticket->company?->name ?? '-' }}</x-table.td>
                    <x-table.td>{{ $invoice->purchaseOrders->pluck('po_number')->join(', ') ?: '-' }}</x-table.td>
                    <x-table.td>{{ $invoice->deliveries->pluck('nomor_sj')->join(', ') ?: '-' }}</x-table.td>
                    <x-table.td class="text-right tabular-nums">{{ $rp($invoice->grand_total) }}</x-table.td>
                    <x-table.td class="whitespace-nowrap">
                        <x-badge :variant="\App\Models\Invoice::STATUS_BADGE[$invoice->statusEfektif()] ?? 'default'" dot>
                            {{ \App\Models\Invoice::STATUS_LABEL[$invoice->statusEfektif()] ?? $invoice->statusEfektif() }}
                        </x-badge>
                    </x-table.td>
                    <x-table.td class="whitespace-nowrap tabular-nums">
                        @if($invoice->status === \App\Models\Invoice::STATUS_PAID)
                            {{ $invoice->paid_at?->format('d/m/Y') }}
                            <span class="block text-xs text-slate-500">Rp {{ $rp($invoice->paid_amount) }}</span>
                        @else
                            <span class="text-slate-400">-</span>
                        @endif
                    </x-table.td>
                    <x-table.td class="whitespace-nowrap font-medium">
                        <div class="flex items-center gap-3">
                            <button type="button" wire:click="lihat({{ $invoice->id }})" class="text-[#364e4c] underline underline-offset-2 hover:text-[#2f4240]">Detail</button>
                            @if($invoice->bisaDibayar())
                                <button type="button" wire:click="bukaBayar({{ $invoice->id }})" class="text-[#364e4c] underline underline-offset-2 hover:text-[#2f4240]">Pay</button>
                            @endif
                        </div>
                    </x-table.td>
                </x-table.row>
            @empty
                <tr>
                    <td colspan="10" class="py-8 text-center text-xs text-slate-500">Tidak ada invoice.</td>
                </tr>
            @endforelse
        </x-table>
    </div>

    @if($invoices->hasPages())
        <div class="pt-4 shrink-0">{{ $invoices->links() }}</div>
    @endif

    <x-toast />

    {{-- Detail invoice: dokumen, pencocokan dengan barang diterima (info), pembayaran --}}
    @if($detail)
        @php
            $cocok = $detail->pencocokan();
            $selisihKecil = fn ($nilai) => abs($nilai) < 1;
        @endphp
        <div class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4" wire:key="detail-{{ $detail->id }}"
             x-data x-on:keydown.escape.window="$wire.tutup()">
            <div class="bg-white rounded-xl shadow-2xl w-full max-w-7xl max-h-[95vh] flex flex-col">
                <div class="bg-gradient-to-r from-[#364e4c] to-[#2f4240] text-white px-6 py-4 rounded-t-xl shrink-0 flex items-start justify-between gap-4">
                    <div>
                        <h3 class="text-lg font-bold">{{ $detail->invoice_number }}</h3>
                        <p class="text-sm text-white/80">{{ $detail->ticket->company?->name ?? '-' }} · PO {{ $detail->purchaseOrders->pluck('po_number')->join(', ') ?: '-' }}</p>
                    </div>
                    <x-badge :variant="\App\Models\Invoice::STATUS_BADGE[$detail->statusEfektif()] ?? 'default'" dot>
                        {{ \App\Models\Invoice::STATUS_LABEL[$detail->statusEfektif()] ?? $detail->statusEfektif() }}
                    </x-badge>
                </div>

                <div class="p-6 space-y-4 overflow-y-auto text-sm">
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                        @foreach(['invoice' => 'Invoice · ' . $detail->invoice_number, 'faktur' => 'Tax Invoice · ' . $detail->tax_invoice_number] as $jenis => $judul)
                            <div class="flex flex-col min-w-0">
                                <div class="flex items-center justify-between gap-3 mb-1.5">
                                    <p class="text-xs font-medium text-slate-600 truncate">{{ $judul }}</p>
                                    <a href="{{ route('admin.laporan.file', [$detail, $jenis]) }}" target="_blank" class="shrink-0 text-xs font-medium text-[#364e4c] underline underline-offset-2">Open in new tab</a>
                                </div>
                                <iframe src="{{ route('admin.laporan.file', [$detail, $jenis]) }}" title="{{ $judul }}" class="w-full h-[55vh] rounded-md border border-slate-200 bg-slate-50"></iframe>
                            </div>
                        @endforeach
                    </div>

                    @if($cocok)
                        <x-table max-height="max-h-[40vh]">
                            <x-slot name="head">
                                <tr>
                                    <x-table.th>Delivery Note</x-table.th>
                                    <x-table.th>Item</x-table.th>
                                    <x-table.th class="text-right">Qty Shipped</x-table.th>
                                    <x-table.th class="text-right">Qty Received</x-table.th>
                                    <x-table.th class="text-right">PO Price</x-table.th>
                                    <x-table.th class="text-right">Value</x-table.th>
                                </tr>
                            </x-slot>
                            @foreach($detail->deliveries as $sj)
                                @foreach($sj->items as $item)
                                    <x-table.row wire:key="match-{{ $item->id }}">
                                        <x-table.td class="whitespace-nowrap">{{ $sj->nomor_sj }}</x-table.td>
                                        <x-table.td>{{ $item->nama_barang }}</x-table.td>
                                        <x-table.td class="text-right tabular-nums">{{ number_format($item->qty_kirim) }}</x-table.td>
                                        <x-table.td class="text-right tabular-nums {{ $item->qty_terima < $item->qty_kirim ? 'text-red-600 font-semibold' : '' }}">{{ number_format($item->qty_terima) }}</x-table.td>
                                        <x-table.td class="text-right tabular-nums">{{ $rp($item->poItem?->unit_price) }}</x-table.td>
                                        <x-table.td class="text-right tabular-nums">{{ $rp($item->qty_terima * (float) $item->poItem?->unit_price) }}</x-table.td>
                                    </x-table.row>
                                @endforeach
                            @endforeach
                        </x-table>
                    @endif

                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-xs text-slate-500 border-b border-slate-200">
                                <th class="py-1.5 text-left font-medium"></th>
                                <th class="py-1.5 text-right font-medium">Invoice</th>
                                <th class="py-1.5 text-right font-medium">Goods Received</th>
                                <th class="py-1.5 text-right font-medium">Difference</th>
                            </tr>
                        </thead>
                        <tbody class="tabular-nums">
                            <tr class="border-b border-slate-100">
                                <td class="py-1.5">Amount (before tax)</td>
                                <td class="py-1.5 text-right">{{ $rp($detail->base_amount) }}</td>
                                <td class="py-1.5 text-right">{{ $cocok ? $rp($cocok['nilai']) : '-' }}</td>
                                <td class="py-1.5 text-right {{ $cocok && ! $selisihKecil($cocok['selisih_nilai']) ? 'text-red-600 font-semibold' : '' }}">{{ $cocok ? $rp($cocok['selisih_nilai']) : '-' }}</td>
                            </tr>
                            <tr class="border-b border-slate-100">
                                <td class="py-1.5">VAT</td>
                                <td class="py-1.5 text-right">{{ $rp($detail->dpp) }}</td>
                                <td class="py-1.5 text-right">{{ $cocok ? $rp($cocok['ppn']) : '-' }}</td>
                                <td class="py-1.5 text-right {{ $cocok && ! $selisihKecil($cocok['selisih_ppn']) ? 'text-red-600 font-semibold' : '' }}">{{ $cocok ? $rp($cocok['selisih_ppn']) : '-' }}</td>
                            </tr>
                            <tr class="border-b border-slate-100">
                                <td class="py-1.5">Income Tax (PPh)</td>
                                <td class="py-1.5 text-right">{{ $rp($detail->pph) }}</td>
                                <td class="py-1.5 text-right">-</td>
                                <td class="py-1.5 text-right">-</td>
                            </tr>
                            <tr class="font-semibold">
                                <td class="py-1.5">Total</td>
                                <td class="py-1.5 text-right">{{ $rp($detail->grand_total) }}</td>
                                <td></td>
                                <td></td>
                            </tr>
                        </tbody>
                    </table>

                    @if($cocok && (! $selisihKecil($cocok['selisih_nilai']) || ! $selisihKecil($cocok['selisih_ppn'])))
                        <p class="rounded-md bg-amber-50 border border-amber-200 px-3 py-2 text-amber-800">Nilai invoice berbeda dengan barang yang diterima gudang. Cek dokumen fisiknya sebelum membayar.</p>
                    @endif

                    @if($detail->status === \App\Models\Invoice::STATUS_PAID)
                        <div class="rounded-md border border-slate-200 bg-slate-50 px-3 py-2">
                            <span class="font-medium text-slate-700">Paid</span>
                            <span class="tabular-nums">{{ $detail->paid_at?->format('d/m/Y') }} · Rp {{ $rp($detail->paid_amount) }}</span>
                            <span class="text-slate-500">· dicatat oleh {{ $detail->paidBy?->name ?? '-' }}</span>
                            @if($detail->payment_proof_path)
                                · <a href="{{ route('admin.invoices.payment-proof', $detail) }}" target="_blank" class="font-medium text-[#364e4c] underline underline-offset-2">Payment Proof</a>
                            @endif
                        </div>
                    @endif

                    @if($detail->rejection_reason && $detail->status === \App\Models\Invoice::STATUS_REJECTED)
                        <p class="text-red-700"><span class="text-xs text-slate-500">Rejection reason:</span> {{ $detail->rejection_reason }}</p>
                    @endif

                    @if($detail->corrections->isNotEmpty())
                        <div>
                            <p class="text-xs font-medium text-slate-600 mb-1">Correction History</p>
                            <ul class="space-y-1 text-xs text-slate-600">
                                @foreach($detail->corrections as $koreksi)
                                    <li wire:key="correction-{{ $koreksi->id }}">
                                        <span class="tabular-nums">{{ $koreksi->created_at->format('d/m/Y H:i') }}</span>
                                        · {{ $koreksi->user?->name ?? '-' }}
                                        · {{ $koreksi->status_lama === \App\Models\Invoice::STATUS_PAID ? 'Payment cancelled' : (\App\Models\Invoice::STATUS_LABEL[$koreksi->status_lama] ?? $koreksi->status_lama) . ' undone' }}:
                                        {{ $koreksi->alasan }}
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>

                <div class="px-6 pb-6 flex justify-end gap-2 shrink-0">
                    <button type="button" wire:click="tutup" class="{{ $tombol }} border border-slate-300 text-slate-700 hover:bg-slate-50">Close</button>
                    @if($detail->status === \App\Models\Invoice::STATUS_PAID)
                        <button type="button" wire:click="bukaBatal({{ $detail->id }})" class="{{ $tombol }} bg-red-600 text-white hover:bg-red-700">Cancel Payment</button>
                    @elseif($detail->bisaDibayar())
                        <button type="button" wire:click="bukaBayar({{ $detail->id }})" class="{{ $tombol }} bg-[#364e4c] text-white hover:bg-[#2f4240]">Pay</button>
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- Catat pembayaran satuan --}}
    @if($bayar)
        <div class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4" wire:key="bayar-{{ $bayar->id }}"
             x-data x-on:keydown.escape.window="$wire.tutupBayar()">
            <div class="bg-white rounded-xl shadow-2xl w-full max-w-md flex flex-col">
                <div class="bg-gradient-to-r from-[#364e4c] to-[#2f4240] text-white px-6 py-4 rounded-t-xl">
                    <h3 class="text-lg font-bold">Record Payment</h3>
                    <p class="text-sm text-white/80">{{ $bayar->invoice_number }} · {{ $bayar->ticket->company?->name ?? '-' }} · Total {{ $rp($bayar->grand_total) }}</p>
                </div>
                <form wire:submit="simpanBayar">
                    <div class="p-6 space-y-4 text-sm">
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Payment Date</label>
                            <input type="date" wire:model="tanggalBayar" max="{{ now()->toDateString() }}" class="{{ $input }}">
                            @error('tanggalBayar') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Paid Amount</label>
                            <input type="number" step="0.01" min="1" wire:model="jumlahBayar" class="{{ $input }}">
                            @error('jumlahBayar') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Payment Proof (optional, PDF/JPG/PNG, max. 5 MB)</label>
                            <input type="file" wire:model="buktiBayar" accept=".pdf,.jpg,.jpeg,.png" class="w-full text-sm text-slate-600">
                            @error('buktiBayar') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div class="px-6 pb-6 flex justify-end gap-2">
                        <button type="button" wire:click="tutupBayar" class="{{ $tombol }} border border-slate-300 text-slate-700 hover:bg-slate-50">Cancel</button>
                        <button type="submit" wire:loading.attr="disabled" class="{{ $tombol }} bg-[#364e4c] text-white hover:bg-[#2f4240] disabled:opacity-60">Save Payment</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Batalkan pembayaran --}}
    @if($batal)
        <div class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4" wire:key="batal-{{ $batal->id }}"
             x-data x-on:keydown.escape.window="$wire.tutupBatal()">
            <div class="bg-white rounded-xl shadow-2xl w-full max-w-md flex flex-col">
                <div class="bg-gradient-to-r from-[#364e4c] to-[#2f4240] text-white px-6 py-4 rounded-t-xl">
                    <h3 class="text-lg font-bold">Cancel Payment</h3>
                    <p class="text-sm text-white/80">{{ $batal->invoice_number }} · {{ $batal->ticket->company?->name ?? '-' }} · Paid {{ $rp($batal->paid_amount) }}</p>
                </div>
                <form wire:submit="simpanBatal">
                    <div class="p-6 space-y-2 text-sm">
                        <p class="text-slate-600">Invoice kembali menjadi Unpaid supaya pembayarannya bisa dicatat ulang. Ini tidak mengembalikan uang.</p>
                        <label class="block text-xs font-medium text-slate-600">Reason</label>
                        <textarea wire:model="alasanBatal" rows="2" class="{{ $input }}"></textarea>
                        @error('alasanBatal') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="px-6 pb-6 flex justify-end gap-2">
                        <button type="button" wire:click="tutupBatal" class="{{ $tombol }} border border-slate-300 text-slate-700 hover:bg-slate-50">Close</button>
                        <button type="submit" wire:loading.attr="disabled" class="{{ $tombol }} bg-red-600 text-white hover:bg-red-700 disabled:opacity-60">Cancel Payment</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Import pembayaran: upload -> preview pencocokan -> simpan baris terpilih --}}
    @if($importBuka)
        @php
            $hasil = collect($hasilImport);
            $bisaDipilih = $hasil->whereIn('status', ['ok', 'warning']);
            $jumlahDipilih = $bisaDipilih->whereIn('baris', array_map('intval', $pilihImport))->count();
        @endphp
        <div class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4" wire:key="import"
             x-data x-on:keydown.escape.window="$wire.tutupImport()">
            <div class="bg-white rounded-xl shadow-2xl w-full max-w-5xl max-h-[95vh] flex flex-col">
                <div class="bg-gradient-to-r from-[#364e4c] to-[#2f4240] text-white px-6 py-4 rounded-t-xl shrink-0">
                    <h3 class="text-lg font-bold">Import Payment</h3>
                    <p class="text-sm text-white/80">Tandai banyak invoice sebagai Paid sekaligus dari file Excel.</p>
                </div>

                <div class="p-6 space-y-4 overflow-y-auto text-sm">
                    <ol class="list-decimal pl-5 space-y-1 text-slate-600">
                        <li>
                            <a href="{{ route('admin.invoices.payment-template') }}" class="font-medium text-[#364e4c] underline underline-offset-2">Download Template</a>
                            — berisi semua invoice yang belum dibayar.
                        </li>
                        <li>Isi <b>Payment Date</b> (DD/MM/YYYY) dan <b>Paid Amount</b> pada invoice yang sudah dibayar. Baris yang dibiarkan kosong diabaikan.</li>
                        <li>Upload file, cek hasil pencocokan, lalu simpan.</li>
                    </ol>

                    <div>
                        <input type="file" wire:model="fileImport" accept=".xlsx,.xls,.csv" class="w-full text-sm text-slate-600">
                        <p wire:loading wire:target="fileImport" class="mt-1 text-xs text-slate-500">Membaca file...</p>
                        @error('fileImport') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    @if($importError)
                        <p class="rounded-md bg-red-50 border border-red-200 px-3 py-2 text-red-700">{{ $importError }}</p>
                    @endif

                    @if($hasil->isNotEmpty())
                        <div class="flex flex-wrap gap-3 text-xs">
                            <span class="rounded-full bg-emerald-50 text-emerald-700 px-2.5 py-1">{{ $hasil->where('status', 'ok')->count() }} cocok</span>
                            <span class="rounded-full bg-amber-50 text-amber-700 px-2.5 py-1">{{ $hasil->where('status', 'warning')->count() }} perlu dicek</span>
                            <span class="rounded-full bg-red-50 text-red-700 px-2.5 py-1">{{ $hasil->where('status', 'error')->count() }} tidak bisa diproses</span>
                        </div>

                        <x-table max-height="max-h-[45vh]">
                            <x-slot name="head">
                                <tr>
                                    <x-table.th class="w-10"></x-table.th>
                                    <x-table.th class="w-14 text-center">Row</x-table.th>
                                    <x-table.th>Invoice Number</x-table.th>
                                    <x-table.th>Supplier</x-table.th>
                                    <x-table.th>Payment Date</x-table.th>
                                    <x-table.th class="text-right">Paid Amount</x-table.th>
                                    <x-table.th class="text-right">Invoice Total</x-table.th>
                                    <x-table.th>Result</x-table.th>
                                </tr>
                            </x-slot>
                            @foreach($hasil as $r)
                                <x-table.row wire:key="import-{{ $r['baris'] }}" :class="$r['status'] === 'error' ? 'opacity-60' : ''">
                                    <x-table.td class="text-center">
                                        @if($r['status'] !== 'error')
                                            <input type="checkbox" wire:model.live="pilihImport" value="{{ $r['baris'] }}" class="rounded border-gray-300 text-[#364e4c] focus:ring-[#364e4c]">
                                        @endif
                                    </x-table.td>
                                    <x-table.td class="text-center text-slate-500 tabular-nums">{{ $r['baris'] }}</x-table.td>
                                    <x-table.td class="whitespace-nowrap font-medium text-slate-900">{{ $r['invoice_number'] ?: '-' }}</x-table.td>
                                    <x-table.td>{{ $r['supplier'] ?: '-' }}</x-table.td>
                                    <x-table.td class="whitespace-nowrap tabular-nums">{{ $r['tanggal'] ? \Carbon\Carbon::parse($r['tanggal'])->format('d/m/Y') : '-' }}</x-table.td>
                                    <x-table.td class="text-right tabular-nums">{{ $r['jumlah'] !== null ? $rp($r['jumlah']) : '-' }}</x-table.td>
                                    <x-table.td class="text-right tabular-nums">{{ $r['total'] !== null ? $rp($r['total']) : '-' }}</x-table.td>
                                    <x-table.td>
                                        @if($r['status'] === 'ok')
                                            <x-badge variant="success" dot>Cocok</x-badge>
                                        @elseif($r['status'] === 'warning')
                                            <x-badge variant="warning" dot>{{ $r['pesan'] }}</x-badge>
                                        @else
                                            <span class="text-xs text-red-600">{{ $r['pesan'] }}</span>
                                        @endif
                                    </x-table.td>
                                </x-table.row>
                            @endforeach
                        </x-table>
                    @endif
                </div>

                <div class="px-6 pb-6 flex items-center justify-end gap-2 shrink-0">
                    <button type="button" wire:click="tutupImport" class="{{ $tombol }} border border-slate-300 text-slate-700 hover:bg-slate-50">Cancel</button>
                    @if($bisaDipilih->isNotEmpty())
                        <button type="button" wire:click="simpanImport" wire:loading.attr="disabled" @disabled($jumlahDipilih === 0)
                                class="{{ $tombol }} bg-[#364e4c] text-white hover:bg-[#2f4240] disabled:opacity-60">
                            Save {{ $jumlahDipilih }} Payment{{ $jumlahDipilih === 1 ? '' : 's' }}
                        </button>
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>
