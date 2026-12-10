{{-- wire:poll: qty diterima & status dari gudang ikut terbarui selama halaman terbuka --}}
<div class="flex-1 flex flex-col gap-4" wire:poll.10s.visible>
    <div class="flex items-center justify-between gap-3">
        <a href="{{ route('admin.permintaan-barang.warehouse') }}" wire:navigate class="text-sm text-slate-600 hover:text-[#364e4c]">&larr; Kembali ke daftar</a>
        <x-badge :variant="\App\Models\PbWarehouse::STATUS_BADGE[$pb->status] ?? 'default'" dot>
            {{ \App\Models\PbWarehouse::STATUS_LABEL[$pb->status] ?? $pb->status }}
        </x-badge>
    </div>

    {{-- Info PB --}}
    <div class="bg-white rounded-xl border border-slate-200 p-5 grid grid-cols-2 md:grid-cols-4 gap-4 text-sm">
        <div>
            <div class="text-xs text-slate-500">No PB</div>
            <div class="font-semibold text-slate-900">{{ $pb->nomor_pb }}</div>
        </div>
        <div>
            <div class="text-xs text-slate-500">Tanggal Pengajuan</div>
            <div class="font-medium">{{ $pb->tanggal_pengajuan->format('d/m/Y H:i') }}</div>
        </div>
        <div>
            <div class="text-xs text-slate-500">Dibuat Oleh (Gudang)</div>
            <div class="font-medium">{{ $pb->dibuat_oleh ?: '-' }}</div>
        </div>
        <div>
            <div class="text-xs text-slate-500">Diproses Manager</div>
            <div class="font-medium">
                @if($pb->approved_at)
                    {{ $pb->approvedBy->name ?? '-' }} · {{ $pb->approved_at->format('d/m/Y H:i') }}
                @else
                    -
                @endif
            </div>
        </div>
        @if($pb->catatan)
            <div class="col-span-2 md:col-span-4">
                <div class="text-xs text-slate-500">Catatan Gudang</div>
                <div class="whitespace-pre-line">{{ $pb->catatan }}</div>
            </div>
        @endif
    </div>

    {{-- Item --}}
    <div wire:loading.class="opacity-60 pointer-events-none" wire:target="setujui,tolak,simpanPerubahan" class="transition-opacity">
        <x-table>
            <x-slot name="head">
                <tr>
                    @if($bisaKelola && $pb->status === 'menunggu')
                        <x-table.th class="w-10 text-center">Setujui</x-table.th>
                    @endif
                    <x-table.th class="w-10 text-center">#</x-table.th>
                    <x-table.th>Kode</x-table.th>
                    <x-table.th>Nama Barang</x-table.th>
                    <x-table.th>Supplier (Gudang)</x-table.th>
                    <x-table.th class="text-right">Diminta</x-table.th>
                    <x-table.th class="text-right w-32">Disetujui</x-table.th>
                    <x-table.th class="text-right">Diterima</x-table.th>
                    <x-table.th class="w-64">PO</x-table.th>
                </tr>
            </x-slot>

            @foreach($pb->items as $item)
                @php
                    $bisaEditItem = $bisaKelola && ($pb->status === 'menunggu' || $item->status === 'approved');
                @endphp
                <x-table.row wire:key="item-{{ $item->id }}" class="{{ $item->status === 'rejected' ? 'opacity-50' : '' }}">
                    @if($bisaKelola && $pb->status === 'menunggu')
                        <x-table.td class="text-center">
                            <input type="checkbox" wire:model="form.{{ $item->id }}.pilih" class="rounded border-gray-300 text-[#364e4c] focus:ring-[#364e4c]">
                        </x-table.td>
                    @endif
                    <x-table.td class="bg-slate-50 text-center text-slate-500 tabular-nums">{{ $loop->iteration }}</x-table.td>
                    <x-table.td class="whitespace-nowrap">{{ $item->kode_barang ?: '-' }}</x-table.td>
                    <x-table.td>
                        {{ $item->nama_barang }}
                        @if($item->status === 'rejected')
                            <x-badge variant="danger" class="ml-1">Rejected</x-badge>
                        @endif
                    </x-table.td>
                    <x-table.td class="whitespace-nowrap text-slate-600">{{ $item->supplier_gudang ?: '-' }}</x-table.td>
                    <x-table.td class="text-right tabular-nums whitespace-nowrap">{{ $item->qty_diminta }} {{ $item->satuan }}</x-table.td>
                    <x-table.td class="text-right">
                        @if($bisaEditItem)
                            <input type="number" min="1" wire:model="form.{{ $item->id }}.qty"
                                   class="w-24 text-right border-gray-300 rounded-md shadow-sm text-sm py-1 focus:border-[#364e4c] focus:ring focus:ring-[#364e4c] focus:ring-opacity-20">
                            @error("form.{$item->id}.qty") <div class="text-xs text-red-600 mt-1 text-left">{{ $message }}</div> @enderror
                        @else
                            <span class="tabular-nums">{{ $item->qty_disetujui ?? '-' }}</span>
                        @endif
                    </x-table.td>
                    <x-table.td class="text-right tabular-nums">{{ $item->qty_diterima }}</x-table.td>
                    <x-table.td>
                        @if($bisaEditItem)
                            <select wire:model="form.{{ $item->id }}.po"
                                    class="w-full border-gray-300 rounded-md shadow-sm text-sm py-1 focus:border-[#364e4c] focus:ring focus:ring-[#364e4c] focus:ring-opacity-20">
                                <option value="">- Belum ada PO -</option>
                                @foreach($poOptions as $po)
                                    <option value="{{ $po->id }}">{{ $po->po_number }} — {{ $po->supplier->company->name ?? $po->supplier->name ?? '-' }}</option>
                                @endforeach
                            </select>
                        @else
                            {{ $item->purchaseOrder->po_number ?? '-' }}
                        @endif
                    </x-table.td>
                </x-table.row>
            @endforeach
        </x-table>
    </div>

    {{-- Catatan & aksi manager --}}
    @if($bisaKelola)
        <div class="bg-white rounded-xl border border-slate-200 p-5 flex flex-col gap-3">
            <label class="text-sm font-medium text-slate-700" for="catatan_manager">Catatan Manager</label>
            <textarea id="catatan_manager" wire:model="catatan_manager" rows="2"
                      class="border-gray-300 rounded-md shadow-sm text-sm focus:border-[#364e4c] focus:ring focus:ring-[#364e4c] focus:ring-opacity-20"
                      placeholder="{{ $pb->status === 'menunggu' ? 'Wajib diisi bila PB ditolak' : 'Opsional' }}"></textarea>
            @error('catatan_manager') <div class="text-xs text-red-600">{{ $message }}</div> @enderror

            {{-- Konfirmasi pakai SweetAlert (window.konfirmasi di resources/js/app.js) --}}
            <div class="flex flex-wrap gap-2 justify-end" x-data="{
                nomor: @js($pb->nomor_pb),
                peringatan(title, text) {
                    Swal.fire({ icon: 'warning', title, text, confirmButtonColor: '#364e4c' });
                },
                setujui() {
                    const items = Object.values($wire.form);
                    const disetujui = items.filter(i => i.pilih).length;
                    const ditolak = items.length - disetujui;
                    if (! disetujui) {
                        return this.peringatan('Belum ada item dipilih', 'Centang minimal satu item yang disetujui, atau gunakan tombol Tolak PB.');
                    }
                    konfirmasi({
                        title: 'Setujui PB ' + this.nomor + '?',
                        html: `<b>${disetujui}</b> item disetujui` + (ditolak ? `, <b class='text-red-600'>${ditolak}</b> item ditolak` : '')
                            + '.<br><span class=\'text-sm text-slate-500\'>Hasilnya akan dikirim ke sistem gudang.</span>',
                        confirmText: 'Ya, Setujui',
                    }).then(ok => ok && $wire.setujui());
                },
                tolak() {
                    if (! String($wire.catatan_manager ?? '').trim()) {
                        return this.peringatan('Alasan penolakan wajib diisi', 'Isi alasan di kolom Catatan Manager sebelum menolak PB.');
                    }
                    konfirmasi({
                        title: 'Tolak PB ' + this.nomor + '?',
                        text: 'Seluruh item akan ditolak dan PB tidak bisa diproses lagi.',
                        icon: 'warning',
                        variant: 'danger',
                        confirmText: 'Ya, Tolak PB',
                    }).then(ok => ok && $wire.tolak());
                },
                simpan() {
                    konfirmasi({
                        title: 'Simpan perubahan?',
                        text: 'Qty dan PO terbaru akan dikirim ke sistem gudang.',
                        confirmText: 'Ya, Simpan',
                    }).then(ok => ok && $wire.simpanPerubahan());
                },
            }">
                @if($pb->status === 'menunggu')
                    <button type="button" x-on:click="tolak()" wire:loading.attr="disabled"
                            class="px-4 py-2 rounded-md text-sm font-medium border border-red-300 text-red-700 hover:bg-red-50 disabled:opacity-50">
                        Tolak PB
                    </button>
                    <button type="button" x-on:click="setujui()" wire:loading.attr="disabled"
                            class="px-4 py-2 rounded-md text-sm font-medium bg-[#364e4c] hover:bg-[#2f4240] text-white disabled:opacity-50">
                        Setujui PB
                    </button>
                @else
                    <button type="button" x-on:click="simpan()" wire:loading.attr="disabled"
                            class="px-4 py-2 rounded-md text-sm font-medium bg-[#364e4c] hover:bg-[#2f4240] text-white disabled:opacity-50">
                        Simpan Perubahan
                    </button>
                @endif
            </div>
        </div>
    @elseif($pb->catatan_manager)
        <div class="bg-white rounded-xl border border-slate-200 p-5 text-sm">
            <div class="text-xs text-slate-500">Catatan Manager</div>
            <div class="whitespace-pre-line">{{ $pb->catatan_manager }}</div>
        </div>
    @endif

    {{-- Notifikasi hasil aksi: sukses menutup sendiri, gagal perlu ditutup manual --}}
    <div x-on:pb-notif.window="Swal.fire({
        icon: $event.detail.type,
        title: $event.detail.type === 'success' ? 'Berhasil' : 'Gagal',
        text: $event.detail.message,
        timer: $event.detail.type === 'success' ? 2200 : undefined,
        showConfirmButton: $event.detail.type !== 'success',
        confirmButtonColor: '#364e4c',
    })"></div>
</div>
