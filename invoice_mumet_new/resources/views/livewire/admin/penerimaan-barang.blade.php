@php
    $fmt = fn ($n) => $n === null ? '-' : rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ',');
    $inputClass = 'border-gray-300 rounded-md shadow-sm text-sm focus:border-[#364e4c] focus:ring focus:ring-[#364e4c] focus:ring-opacity-20';
@endphp

<div class="flex-1 flex flex-col">
    {{-- Toolbar --}}
    <div class="pb-3 flex flex-col sm:flex-row gap-3 sm:items-center sm:justify-between shrink-0">
        <div>
            <h3 class="text-lg font-semibold text-slate-900">Penerimaan Barang</h3>
            <p class="text-xs text-slate-500">Konfirmasi surat jalan PO General yang dikirim supplier ke {{ $lihatSemua ? 'department' : 'department Anda' }}.</p>
        </div>
        <div class="flex flex-col sm:flex-row gap-2 sm:items-center">
            <x-per-page-select id="penerimaanPerPage" wire:model.live="perPage" />
            <x-search-input placeholder="Cari no SJ / PO / PB / supplier..." />
        </div>
    </div>

    <div class="mb-3 border-b border-slate-200 shrink-0">
        <nav class="flex gap-1 -mb-px">
            @foreach(['menunggu' => 'Menunggu Konfirmasi', 'riwayat' => 'Riwayat'] as $key => $label)
                <button type="button" wire:click="pilihTab('{{ $key }}')" wire:key="tab-{{ $key }}"
                        @class([
                            'px-4 py-2 text-sm font-medium border-b-2 whitespace-nowrap transition',
                            'border-[#364e4c] text-[#364e4c]' => $tab === $key,
                            'border-transparent text-slate-500 hover:text-slate-700' => $tab !== $key,
                        ])>
                    {{ $label }}
                    @if($key === 'menunggu' && $jumlahMenunggu > 0)
                        <span class="ml-1 inline-flex items-center justify-center min-w-5 h-5 px-1.5 rounded-full bg-amber-100 text-amber-800 text-xs font-semibold">{{ $jumlahMenunggu }}</span>
                    @endif
                </button>
            @endforeach
        </nav>
    </div>

    <div wire:loading.class="opacity-60 pointer-events-none" wire:target="search,perPage,pilihTab,gotoPage,nextPage,previousPage" class="transition-opacity">
        <x-table>
            <x-slot name="head">
                <tr>
                    <x-table.th class="w-10 text-center">#</x-table.th>
                    <x-table.th>No Surat Jalan</x-table.th>
                    <x-table.th>No PO / PB</x-table.th>
                    @if($lihatSemua)<x-table.th>Department</x-table.th>@endif
                    <x-table.th>Supplier</x-table.th>
                    <x-table.th>Tgl Kirim</x-table.th>
                    <x-table.th class="text-right">Barang</x-table.th>
                    <x-table.th class="text-right">Qty Kirim</x-table.th>
                    @if($tab === 'riwayat')
                        <x-table.th class="text-right">Qty Diterima</x-table.th>
                        <x-table.th>Status</x-table.th>
                        <x-table.th>Dikonfirmasi</x-table.th>
                    @endif
                    <x-table.th class="w-28">Aksi</x-table.th>
                </tr>
            </x-slot>

            @forelse($daftar as $sj)
                <x-table.row wire:key="sj-{{ $sj->id }}">
                    <x-table.td class="bg-slate-50 text-center text-slate-500 tabular-nums">{{ $daftar->firstItem() + $loop->index }}</x-table.td>
                    <x-table.td class="whitespace-nowrap font-medium text-slate-900">{{ $sj->nomor_sj }}</x-table.td>
                    <x-table.td class="whitespace-nowrap">
                        <div>{{ $sj->purchaseOrder->po_number }}</div>
                        <div class="text-xs text-slate-500">{{ $sj->purchaseOrder->pbGeneral?->nomor ?? '-' }}</div>
                    </x-table.td>
                    @if($lihatSemua)<x-table.td class="whitespace-nowrap">{{ $sj->purchaseOrder->pbGeneral?->department?->name ?? '-' }}</x-table.td>@endif
                    <x-table.td class="whitespace-nowrap">{{ $sj->namaSupplier() }}</x-table.td>
                    <x-table.td class="whitespace-nowrap tabular-nums">{{ $sj->tanggal_kirim->format('d/m/Y') }}</x-table.td>
                    <x-table.td class="text-right tabular-nums">{{ $sj->items_count }}</x-table.td>
                    <x-table.td class="text-right tabular-nums">{{ $fmt($sj->items_sum_qty_kirim) }}</x-table.td>
                    @if($tab === 'riwayat')
                        <x-table.td class="text-right tabular-nums">{{ $sj->sudahDiterima() ? $fmt($sj->items_sum_qty_terima) : '-' }}</x-table.td>
                        <x-table.td class="whitespace-nowrap">
                            <x-badge :variant="\App\Models\GeneralDelivery::STATUS_BADGE[$sj->status] ?? 'default'" dot>
                                {{ \App\Models\GeneralDelivery::STATUS_LABEL[$sj->status] ?? $sj->status }}
                            </x-badge>
                        </x-table.td>
                        <x-table.td class="whitespace-nowrap">
                            <div class="tabular-nums">{{ $sj->tanggal_terima?->format('d/m/Y H:i') ?? '-' }}</div>
                            <div class="text-xs text-slate-500">{{ $sj->penerima?->name }}</div>
                        </x-table.td>
                    @endif
                    <x-table.td class="whitespace-nowrap">
                        <div class="flex items-center gap-1">
                            @if($sj->menungguKonfirmasi() && $bolehKonfirmasi)
                                <button type="button" wire:click="bukaKonfirmasi({{ $sj->id }})"
                                        class="inline-flex items-center px-2.5 py-1 bg-[#364e4c] text-white rounded text-xs font-medium hover:bg-[#2f4240]">
                                    Konfirmasi
                                </button>
                            @else
                                <x-icon-button wire:click="lihat({{ $sj->id }})" title="Detail">
                                    <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                                </x-icon-button>
                            @endif
                            @if($sj->status !== \App\Models\GeneralDelivery::STATUS_CANCELLED)
                                <a href="{{ route('admin.penerimaan.print', $sj) }}" target="_blank" title="Cetak SJ" aria-label="Cetak SJ"
                                   class="inline-flex size-6 items-center justify-center rounded text-slate-500 hover:bg-slate-100 hover:text-slate-900">
                                    <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" /></svg>
                                </a>
                            @endif
                        </div>
                    </x-table.td>
                </x-table.row>
            @empty
                <tr>
                    <td colspan="12" class="py-10 text-center text-xs text-slate-500">
                        @if($search !== '')
                            Tidak ada surat jalan yang cocok dengan pencarian.
                        @elseif($tab === 'menunggu')
                            Tidak ada barang yang menunggu konfirmasi.
                        @else
                            Belum ada riwayat penerimaan.
                        @endif
                    </td>
                </tr>
            @endforelse
        </x-table>
    </div>

    @if($daftar->hasPages())
        <div class="pt-4 shrink-0">{{ $daftar->links() }}</div>
    @endif

    {{-- Modal detail / konfirmasi --}}
    @if($modal)
        @php $formKonfirmasi = $konfirmasiId && $modal->menungguKonfirmasi(); @endphp
        <div class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4" wire:key="modal-{{ $modal->id }}"
             x-data x-on:keydown.escape.window="{{ $formKonfirmasi ? '$wire.tutupKonfirmasi()' : '$wire.tutupDetail()' }}">
            <div class="bg-white rounded-xl shadow-2xl w-full max-w-3xl max-h-[90vh] flex flex-col">
                <div class="bg-gradient-to-r from-[#364e4c] to-[#2f4240] text-white px-6 py-4 rounded-t-xl shrink-0 flex items-start justify-between gap-4">
                    <div>
                        <p class="text-xs uppercase text-white/70">{{ $formKonfirmasi ? 'Konfirmasi Penerimaan' : 'Surat Jalan' }}</p>
                        <h3 class="text-lg font-bold">{{ $modal->nomor_sj }}</h3>
                    </div>
                    <button type="button" wire:click="{{ $formKonfirmasi ? 'tutupKonfirmasi' : 'tutupDetail' }}" class="text-white hover:text-gray-200" aria-label="Tutup">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <form wire:submit="konfirmasi" class="flex-1 overflow-y-auto">
                    <div class="p-6 space-y-5">
                        <dl class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-sm">
                            <div><dt class="text-xs uppercase text-slate-500">Supplier</dt><dd class="font-semibold text-slate-900">{{ $modal->namaSupplier() }}</dd></div>
                            <div><dt class="text-xs uppercase text-slate-500">No PO</dt><dd class="font-semibold text-slate-900">{{ $modal->purchaseOrder->po_number }}</dd></div>
                            <div><dt class="text-xs uppercase text-slate-500">PB / Department</dt>
                                <dd class="font-semibold text-slate-900">{{ $modal->purchaseOrder->pbGeneral?->nomor ?? '-' }}
                                    <span class="block text-xs font-normal text-slate-500">{{ $modal->purchaseOrder->pbGeneral?->department?->name }}</span></dd></div>
                            <div><dt class="text-xs uppercase text-slate-500">Tgl Kirim</dt><dd class="font-semibold text-slate-900">{{ $modal->tanggal_kirim->format('d/m/Y') }}</dd></div>
                        </dl>

                        @if($modal->catatan)
                            <p class="text-sm bg-slate-50 rounded-md px-3 py-2"><span class="text-slate-500">Catatan supplier:</span> {{ $modal->catatan }}</p>
                        @endif

                        @if(! $formKonfirmasi && ! $modal->menungguKonfirmasi())
                            <div class="flex flex-wrap items-center gap-3 text-sm">
                                <x-badge :variant="\App\Models\GeneralDelivery::STATUS_BADGE[$modal->status] ?? 'default'" dot>
                                    {{ \App\Models\GeneralDelivery::STATUS_LABEL[$modal->status] ?? $modal->status }}
                                </x-badge>
                                @if($modal->tanggal_terima)
                                    <span class="text-slate-600">{{ $modal->tanggal_terima->format('d/m/Y H:i') }} oleh {{ $modal->penerima?->name ?? '-' }}</span>
                                @endif
                                @if($modal->foto_sj)
                                    <a href="{{ route('admin.penerimaan.foto', $modal) }}" target="_blank" class="text-[#364e4c] font-medium underline underline-offset-2">Lihat foto SJ</a>
                                @endif
                            </div>
                            @if($modal->catatan_terima)
                                <p @class(['text-sm rounded-md px-3 py-2', 'bg-red-50 text-red-800' => $modal->status === 'rejected', 'bg-amber-50 text-amber-900' => $modal->status !== 'rejected'])>
                                    <span class="font-medium">{{ $modal->status === 'rejected' ? 'Alasan ditolak' : 'Catatan penerimaan' }}:</span> {{ $modal->catatan_terima }}
                                </p>
                            @endif
                        @endif

                        @if($formKonfirmasi)
                            <div class="flex rounded-lg border border-slate-200 p-1 text-sm font-medium w-fit">
                                <button type="button" wire:click="$set('modeTolak', false)" @class(['px-3 py-1.5 rounded-md transition', 'bg-[#364e4c] text-white' => ! $modeTolak, 'text-slate-600 hover:bg-slate-50' => $modeTolak])>Terima Barang</button>
                                <button type="button" wire:click="$set('modeTolak', true)" @class(['px-3 py-1.5 rounded-md transition', 'bg-red-600 text-white' => $modeTolak, 'text-slate-600 hover:bg-slate-50' => ! $modeTolak])>Tolak Semua</button>
                            </div>
                        @endif

                        <div class="border border-slate-200 rounded-lg overflow-x-auto">
                            <table class="min-w-full text-sm">
                                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                                    <tr>
                                        <th class="px-3 py-2 text-left w-8">#</th>
                                        <th class="px-3 py-2 text-left">Barang</th>
                                        <th class="px-3 py-2 text-left">Satuan</th>
                                        <th class="px-3 py-2 text-right">Qty Kirim</th>
                                        <th class="px-3 py-2 text-right w-36">Qty Diterima</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach($modal->items as $item)
                                        <tr wire:key="item-{{ $item->id }}">
                                            <td class="px-3 py-2 text-slate-500 tabular-nums">{{ $loop->iteration }}</td>
                                            <td class="px-3 py-2">
                                                <div class="font-medium text-slate-900">{{ $item->nama_barang }}</div>
                                                @if($item->kode_barang)<div class="text-xs text-slate-500">{{ $item->kode_barang }}</div>@endif
                                            </td>
                                            <td class="px-3 py-2">{{ $item->satuan }}</td>
                                            <td class="px-3 py-2 text-right tabular-nums">{{ $fmt($item->qty_kirim) }}</td>
                                            <td class="px-3 py-2 text-right">
                                                @if($formKonfirmasi && ! $modeTolak)
                                                    <input type="number" step="0.01" min="0" max="{{ $item->qty_kirim }}" wire:model="qtyTerima.{{ $item->id }}"
                                                           class="w-24 {{ $inputClass }} py-1 text-right">
                                                    @error('qtyTerima.' . $item->id) <p class="text-xs text-red-600 mt-0.5">{{ $message }}</p> @enderror
                                                @elseif($formKonfirmasi)
                                                    <span class="text-red-600 font-semibold">0</span>
                                                @else
                                                    <span @class(['tabular-nums font-semibold', 'text-red-600' => $item->qty_terima !== null && $item->qty_terima < $item->qty_kirim])>{{ $fmt($item->qty_terima) }}</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @error('qtyTerima') <p class="text-xs text-red-600">{{ $message }}</p> @enderror

                        @if($formKonfirmasi)
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-slate-700 mb-1">
                                        {{ $modeTolak ? 'Alasan penolakan' : 'Catatan penerimaan' }}
                                        @if($modeTolak)<span class="text-red-500">*</span>@else<span class="font-normal text-slate-400">(wajib bila diterima sebagian)</span>@endif
                                    </label>
                                    <textarea wire:model="catatanTerima" rows="3" maxlength="1000" class="w-full {{ $inputClass }}"
                                              placeholder="{{ $modeTolak ? 'Mis. barang tidak sesuai spesifikasi' : 'Mis. 2 pcs rusak, dikembalikan ke supplier' }}"></textarea>
                                    @error('catatanTerima') <p class="text-xs text-red-600 mt-0.5">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-slate-700 mb-1">Foto surat jalan bertanda tangan <span class="font-normal text-slate-400">(opsional)</span></label>
                                    <input type="file" wire:model="fotoSj" accept="image/*,application/pdf"
                                           class="block w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-md file:border-0 file:text-sm file:font-medium file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200">
                                    <p wire:loading wire:target="fotoSj" class="text-xs text-slate-500 mt-1">Mengunggah...</p>
                                    <p class="text-xs text-slate-400 mt-1">JPG, PNG, WEBP atau PDF, maks. 5 MB.</p>
                                    @error('fotoSj') <p class="text-xs text-red-600 mt-0.5">{{ $message }}</p> @enderror
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="bg-slate-50 px-6 py-4 rounded-b-xl flex justify-end gap-2 border-t border-slate-200 sticky bottom-0">
                        @if($formKonfirmasi)
                            <button type="button" wire:click="tutupKonfirmasi" class="px-4 py-2 rounded-md text-sm font-medium border border-slate-300 text-slate-700 hover:bg-white">Batal</button>
                            <button type="submit" wire:loading.attr="disabled" wire:target="konfirmasi,fotoSj"
                                    @class(['px-4 py-2 rounded-md text-sm font-medium text-white disabled:opacity-60', 'bg-red-600 hover:bg-red-700' => $modeTolak, 'bg-[#364e4c] hover:bg-[#2f4240]' => ! $modeTolak])>
                                <span wire:loading.remove wire:target="konfirmasi">{{ $modeTolak ? 'Tolak Surat Jalan' : 'Konfirmasi Diterima' }}</span>
                                <span wire:loading wire:target="konfirmasi">Menyimpan...</span>
                            </button>
                        @else
                            <button type="button" wire:click="tutupDetail" class="px-4 py-2 rounded-md text-sm font-medium border border-slate-300 text-slate-700 hover:bg-white">Tutup</button>
                        @endif
                    </div>
                </form>
            </div>
        </div>
    @endif

    <x-toast />
</div>
