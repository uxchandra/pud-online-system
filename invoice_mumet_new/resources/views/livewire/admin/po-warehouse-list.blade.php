<div class="flex-1 flex flex-col">
    {{-- PO yang baru dibuat: notifikasi SweetAlert yang menutup sendiri setelah 1 detik
         (timer tetap jalan walau kursor di atasnya). Cetak lewat tombol print di baris PO. --}}
    @if($poBaru->isNotEmpty())
        <div class="hidden" x-init="Swal.fire({
                icon: 'success',
                title: @js($poBaru->count() . ' Purchase Order created'),
                html: @js('<b>' . $poBaru->pluck('nomor_po')->implode(', ') . '</b><br><span class="text-sm text-slate-500">Print the document (printer icon), get it signed, then upload the signed file.</span>'),
                timer: 1000,
                timerProgressBar: true,
                showConfirmButton: false,
            })"></div>
    @endif


    {{-- Toolbar --}}
    <div class="pb-3 flex flex-col sm:flex-row gap-3 sm:items-center sm:justify-between shrink-0">
        <h3 class="text-lg font-semibold text-slate-900">Purchase Order Warehouse</h3>
        <div class="flex flex-col sm:flex-row gap-2 sm:items-center">
            <x-per-page-select id="poWhPerPage" wire:model.live="perPage" />
            <x-search-input placeholder="Search PO number / supplier..." />
            <a href="{{ route('admin.po-warehouse.select') }}" wire:navigate class="bg-[#364e4c] hover:bg-[#2f4240] text-white px-4 py-2 rounded-md font-medium text-sm whitespace-nowrap text-center">
                Create PO
            </a>
        </div>
    </div>

    {{-- Tab tahap PO: dari dibuat sampai dibayar --}}
    @php
        $tabs = ['all' => 'All'] + \App\Models\PoWarehouse::TAHAP;
        $rupiah = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
    @endphp
    <div class="mb-3 border-b border-slate-200 overflow-x-auto shrink-0">
        <nav class="flex gap-1 -mb-px">
            @foreach($tabs as $key => $label)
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

    <div wire:loading.class="opacity-60 pointer-events-none" wire:target="search,pilihTab,perPage,gotoPage,nextPage,previousPage,batalkan" class="transition-opacity">
        <x-table>
            <x-slot name="head">
                <tr>
                    <x-table.th class="w-10 text-center">#</x-table.th>
                    <x-table.th>PO Number</x-table.th>
                    <x-table.th>Date</x-table.th>
                    <x-table.th>Supplier</x-table.th>
                    @switch($tabAktif)
                        @case('all')
                            <x-table.th>Progress</x-table.th>
                            @break
                        @case('draft')
                            <x-table.th class="text-center">Items</x-table.th>
                            <x-table.th>Status</x-table.th>
                            @break
                        @case('open')
                            <x-table.th class="text-center">Items</x-table.th>
                            <x-table.th>Delivery Due</x-table.th>
                            @break
                        @case('delivery')
                            <x-table.th>Received</x-table.th>
                            <x-table.th>Delivery Note</x-table.th>
                            @break
                        @case('invoice')
                            <x-table.th>Delivery Note</x-table.th>
                            <x-table.th>Invoice</x-table.th>
                            @break
                        @case('completed')
                            <x-table.th>Invoice</x-table.th>
                            <x-table.th>Paid Date</x-table.th>
                            @break
                    @endswitch
                    <x-table.th class="text-right">Grand Total</x-table.th>
                    <x-table.th class="w-32">Action</x-table.th>
                </tr>
            </x-slot>

            @forelse($pos as $po)
                @php
                    $sj = $po->deliveries;
                    $sjDiterima = $sj->filter(fn ($d) => $d->sudahDiterima());
                    $qtyTerima = (int) $sjDiterima->flatMap->items->sum('qty_terima');
                    $qtyPo = (int) $po->qty_po;
                    $invoices = $sj->pluck('invoice')->filter()->unique('id')->values();
                    $statusInvoice = fn ($inv) => $inv->status ?? $inv->ticket?->status;
                @endphp
                <x-table.row wire:key="po-wh-{{ $po->id }}">
                    <x-table.td class="bg-slate-50 text-center text-slate-500 tabular-nums">{{ $pos->firstItem() + $loop->index }}</x-table.td>
                    <x-table.td class="whitespace-nowrap font-medium">
                        <button type="button" wire:click="lihat({{ $po->id }})" class="text-slate-900 hover:text-[#364e4c] hover:underline underline-offset-2">{{ $po->nomor_po }}</button>
                    </x-table.td>
                    <x-table.td class="whitespace-nowrap tabular-nums">{{ $po->tanggal_po->format('d/m/Y') }}</x-table.td>
                    <x-table.td class="whitespace-nowrap">{{ $po->namaSupplier() }}</x-table.td>

                    @switch($tabAktif)
                        @case('all')
                            {{-- Stepper: Draft → Open → Delivery → Invoice → Completed --}}
                            @php
                                $tahap = $tahapPo[$po->id] ?? null;
                                $posisi = array_search($tahap, \App\Models\PoWarehouse::LANGKAH, true);
                            @endphp
                            <x-table.td class="whitespace-nowrap">
                                @if($tahap === 'cancelled')
                                    <x-badge variant="danger" dot>Cancelled</x-badge>
                                @else
                                    <div class="flex items-center gap-1" title="{{ \App\Models\PoWarehouse::TAHAP[$tahap] ?? '-' }}">
                                        @foreach(\App\Models\PoWarehouse::LANGKAH as $i => $langkah)
                                            @if($i > 0)
                                                <span @class(['h-0.5 w-3', 'bg-[#364e4c]' => $posisi !== false && $i <= $posisi, 'bg-slate-200' => $posisi === false || $i > $posisi])></span>
                                            @endif
                                            <span @class([
                                                'size-2.5 rounded-full',
                                                'bg-[#364e4c]' => $posisi !== false && $i < $posisi,
                                                'bg-[#364e4c] ring-2 ring-[#364e4c]/25' => $posisi !== false && $i === $posisi && $langkah !== 'completed',
                                                'bg-emerald-500 ring-2 ring-emerald-500/25' => $i === $posisi && $langkah === 'completed',
                                                'bg-slate-200' => $posisi === false || $i > $posisi,
                                            ])></span>
                                        @endforeach
                                        <span class="ml-2 text-slate-700">{{ \App\Models\PoWarehouse::TAHAP[$tahap] ?? '-' }}</span>
                                    </div>
                                @endif
                            </x-table.td>
                            @break

                        @case('draft')
                            <x-table.td class="text-center tabular-nums">{{ $po->items_count }}</x-table.td>
                            <x-table.td class="whitespace-nowrap"><x-badge variant="warning" dot>Waiting for Signature</x-badge></x-table.td>
                            @break

                        @case('open')
                            @php $jatuhTempo = $po->tanggalKirim(); @endphp
                            <x-table.td class="text-center tabular-nums">{{ $po->items_count }}</x-table.td>
                            <x-table.td @class(['whitespace-nowrap tabular-nums', 'text-red-600 font-medium' => $jatuhTempo->isPast()])>
                                {{ $jatuhTempo->format('d/m/Y') }}
                                @if($jatuhTempo->isPast()) <span class="text-xs">(late)</span> @endif
                            </x-table.td>
                            @break

                        @case('delivery')
                            @php $persen = $qtyPo > 0 ? min(100, round($qtyTerima / $qtyPo * 100)) : 0; @endphp
                            <x-table.td class="whitespace-nowrap">
                                <div class="flex items-center gap-2">
                                    <div class="h-1.5 w-20 rounded-full bg-slate-200 overflow-hidden">
                                        <div class="h-full bg-[#364e4c]" style="width: {{ $persen }}%"></div>
                                    </div>
                                    <span class="tabular-nums text-slate-700">{{ $qtyTerima }} / {{ $qtyPo }}</span>
                                </div>
                            </x-table.td>
                            <x-table.td>
                                <div class="flex flex-col gap-1">
                                    @foreach($sj as $d)
                                        <div class="flex items-center gap-2 whitespace-nowrap">
                                            <a href="{{ route('admin.delivery.print', $d) }}" target="_blank" class="hover:text-[#364e4c] hover:underline">{{ $d->nomor_sj }}</a>
                                            <x-badge :variant="\App\Models\Delivery::STATUS_BADGE[$d->status] ?? 'default'">{{ \App\Models\Delivery::STATUS_LABEL[$d->status] ?? $d->status }}</x-badge>
                                        </div>
                                    @endforeach
                                </div>
                            </x-table.td>
                            @break

                        @case('invoice')
                            @php $belumDitagih = $sjDiterima->whereNull('invoice_id'); @endphp
                            <x-table.td class="whitespace-nowrap">
                                {{ $sjDiterima->count() }} received
                                @if($belumDitagih->isNotEmpty())
                                    <div class="text-xs text-amber-700">{{ $belumDitagih->count() }} not invoiced yet</div>
                                @endif
                            </x-table.td>
                            <x-table.td>
                                <div class="flex flex-col gap-1">
                                    @forelse($invoices as $inv)
                                        @php $st = $statusInvoice($inv); @endphp
                                        <div class="flex items-center gap-2 whitespace-nowrap">
                                            <span>{{ $inv->invoice_number ?: '-' }}</span>
                                            <x-badge :variant="\App\Models\Invoice::STATUS_BADGE[$st] ?? 'default'">{{ \App\Models\Invoice::STATUS_LABEL[$st] ?? ($st ?: '-') }}</x-badge>
                                        </div>
                                    @empty
                                        <span class="text-slate-400">Waiting for supplier invoice</span>
                                    @endforelse
                                </div>
                            </x-table.td>
                            @break

                        @case('completed')
                            <x-table.td class="whitespace-nowrap">{{ $invoices->pluck('invoice_number')->filter()->implode(', ') ?: '-' }}</x-table.td>
                            <x-table.td class="whitespace-nowrap tabular-nums">{{ optional($invoices->pluck('paid_at')->filter()->max())->format('d/m/Y') ?? '-' }}</x-table.td>
                            @break
                    @endswitch

                    <x-table.td class="text-right tabular-nums whitespace-nowrap">{{ $rupiah($po->grand_total) }}</x-table.td>
                    <x-table.td class="whitespace-nowrap">
                        <div class="flex items-center gap-0.5">
                            <button type="button" wire:click="lihat({{ $po->id }})" title="PO detail" aria-label="PO detail"
                               class="inline-flex size-6 items-center justify-center rounded text-slate-500 hover:bg-slate-100 hover:text-slate-900">
                                <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                            </button>
                            <a href="{{ route('admin.po-warehouse.print', $po) }}" target="_blank" title="Print PO" aria-label="Print PO"
                               class="inline-flex size-6 items-center justify-center rounded text-slate-500 hover:bg-slate-100 hover:text-slate-900">
                                <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" /></svg>
                            </a>
                            @if($po->status === 'draft')
                                <x-icon-button wire:click="bukaUpload({{ $po->id }})" title="Upload signed PO">
                                    <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" /></svg>
                                </x-icon-button>
                                <x-icon-button variant="danger" title="Cancel PO"
                                               x-on:click="konfirmasi({ title: 'Cancel PO {{ $po->nomor_po }}?', text: 'Its items will be available again for a new PO.', icon: 'warning', variant: 'danger', confirmText: 'Yes, Cancel PO' }).then(ok => ok && $wire.batalkan({{ $po->id }}))">
                                    <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" /></svg>
                                </x-icon-button>
                            @elseif($po->file_signed)
                                <a href="{{ route('admin.po-warehouse.signed', $po) }}" target="_blank" title="View signed PO" aria-label="View signed PO"
                                   class="inline-flex size-6 items-center justify-center rounded text-emerald-600 hover:bg-emerald-50">
                                    <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" /></svg>
                                </a>
                            @endif
                        </div>
                    </x-table.td>
                </x-table.row>
            @empty
                @php $kolom = in_array($tabAktif, ['all', 'cancelled'], true) ? ($tabAktif === 'all' ? 7 : 6) : 8; @endphp
                <tr>
                    <td colspan="{{ $kolom }}" class="py-8 text-center text-xs text-slate-500">
                        {{ $search !== '' ? 'No PO matches the search' : 'No PO in this stage' }}
                    </td>
                </tr>
            @endforelse
        </x-table>
    </div>

    @if($pos->hasPages())
        <div class="pt-4 shrink-0">{{ $pos->links() }}</div>
    @endif


    {{-- Modal upload PO bertanda tangan --}}
    {{-- Modal detail PO --}}
    @if($detail)
        <div class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4" wire:key="detail-{{ $detail->id }}"
             x-data x-on:keydown.escape.window="$wire.tutupDetail()" wire:click.self="tutupDetail">
            <div class="bg-white rounded-xl shadow-2xl w-full max-w-6xl max-h-[95vh] flex flex-col overflow-hidden">
                <div class="bg-gradient-to-r from-[#364e4c] to-[#2f4240] text-white px-6 py-4 shrink-0 flex items-start justify-between gap-4">
                    <div>
                        <h3 class="text-lg font-bold">PO {{ $detail->nomor_po }}</h3>
                        <p class="text-sm text-white/80">{{ $detail->namaSupplier() }}</p>
                    </div>
                    <button type="button" wire:click="tutupDetail" class="text-white/80 hover:text-white text-2xl leading-none" aria-label="Close">&times;</button>
                </div>
                <div class="p-6 overflow-y-auto">
                    @include('livewire.admin.partials.po-detail', ['po' => $detail, 'tahap' => $detailTahap, 'invoices' => $detailInvoice])
                </div>
                <div class="px-6 py-4 border-t border-slate-200 flex flex-wrap justify-end gap-2 shrink-0">
                    <a href="{{ route('admin.po-warehouse.print', $detail) }}" target="_blank" class="px-4 py-2 rounded-md text-sm font-medium border border-slate-300 text-slate-700 hover:bg-slate-50">Print PO</a>
                    @if($detail->file_signed)
                        <a href="{{ route('admin.po-warehouse.signed', $detail) }}" target="_blank" class="px-4 py-2 rounded-md text-sm font-medium border border-slate-300 text-slate-700 hover:bg-slate-50">Signed PO</a>
                    @endif
                    <button type="button" wire:click="tutupDetail" class="px-4 py-2 rounded-md text-sm font-medium bg-[#364e4c] text-white hover:bg-[#2f4240]">Close</button>
                </div>
            </div>
        </div>
    @endif

    @if($uploadPo)
        {{-- Preview file dibuat di browser (URL.createObjectURL), tanpa request ke server --}}
        <div class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4" wire:key="upload-{{ $uploadPo->id }}"
             x-data="{
                url: null, jenis: '', nama: '', ukuran: '',
                pilih(file) {
                    if (this.url) URL.revokeObjectURL(this.url);
                    if (! file) { this.url = null; return; }
                    this.url = URL.createObjectURL(file);
                    this.jenis = file.type === 'application/pdf' ? 'pdf' : (file.type.startsWith('image/') ? 'gambar' : '');
                    this.nama = file.name;
                    this.ukuran = (file.size / 1024 / 1024).toFixed(2) + ' MB';
                },
                tutup() { if (this.url) URL.revokeObjectURL(this.url); $wire.tutupUpload(); },
             }"
             x-on:keydown.escape.window="tutup()">
            <div class="bg-white rounded-xl shadow-2xl w-full max-h-[95vh] flex flex-col transition-all" :class="url ? 'max-w-4xl' : 'max-w-md'"
                 x-on:click.outside="tutup()">
                <div class="bg-gradient-to-r from-[#364e4c] to-[#2f4240] text-white px-6 py-4 rounded-t-xl shrink-0">
                    <h3 class="text-lg font-bold">Upload Signed PO</h3>
                    <p class="text-sm text-white/80">{{ $uploadPo->nomor_po }} · {{ $uploadPo->namaSupplier() }}</p>
                </div>
                <div class="p-6 space-y-3 overflow-y-auto">
                    <input type="file" wire:model="fileSigned" accept=".pdf,.jpg,.jpeg,.png" x-on:change="pilih($event.target.files[0])"
                           class="block w-full text-sm text-slate-700 file:mr-3 file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-sm file:font-medium hover:file:bg-slate-200">
                    <div wire:loading wire:target="fileSigned" class="text-xs text-slate-500">Uploading file...</div>
                    @error('fileSigned') <div class="text-xs text-red-600">{{ $message }}</div> @enderror

                    {{-- wire:ignore: supaya render ulang Livewire tidak mengosongkan src preview --}}
                    <div wire:ignore x-show="url" x-cloak class="space-y-2">
                        <div class="flex items-center justify-between gap-3 rounded-md bg-amber-50 border border-amber-200 px-3 py-2 text-xs text-amber-800">
                            <span>Make sure this is the signed document for <b>{{ $uploadPo->nomor_po }}</b> before uploading.</span>
                            <span class="shrink-0 text-amber-700" x-text="nama + ' · ' + ukuran"></span>
                        </div>
                        <template x-if="jenis === 'pdf'">
                            <iframe :src="url" class="w-full h-[60vh] rounded-md border border-slate-200" title="Signed PO preview"></iframe>
                        </template>
                        <template x-if="jenis === 'gambar'">
                            <div class="h-[60vh] overflow-auto rounded-md border border-slate-200 bg-slate-50 flex items-start justify-center">
                                <img :src="url" alt="Signed PO preview" class="max-w-full">
                            </div>
                        </template>
                        <template x-if="jenis === ''">
                            <div class="rounded-md border border-slate-200 bg-slate-50 px-3 py-6 text-center text-xs text-slate-500">Preview is not available for this file type.</div>
                        </template>
                    </div>

                    <p class="text-xs text-slate-500">PDF/JPG/PNG, max. 5 MB. After upload, the PO is listed in PO List (visible to the supplier) and the PO number is sent to the warehouse.</p>
                </div>
                <div class="px-6 pb-6 flex justify-end gap-2 shrink-0">
                    <button type="button" x-on:click="tutup()" class="px-4 py-2 rounded-md text-sm font-medium border border-slate-300 text-slate-700 hover:bg-slate-50">Cancel</button>
                    <button type="button" wire:click="uploadSigned" wire:loading.attr="disabled" wire:target="uploadSigned,fileSigned"
                            class="px-4 py-2 rounded-md text-sm font-medium bg-[#364e4c] hover:bg-[#2f4240] text-white disabled:opacity-50">
                        Upload
                    </button>
                </div>
            </div>
        </div>
    @endif

    <div x-on:po-notif.window="Swal.fire({
        icon: $event.detail.type,
        title: { success: 'Success', warning: 'Saved, with a note', error: 'Failed' }[$event.detail.type] ?? '',
        text: $event.detail.message,
        timer: $event.detail.type === 'success' ? 2500 : undefined,
        showConfirmButton: $event.detail.type !== 'success',
        confirmButtonColor: '#364e4c',
    })"></div>
</div>
