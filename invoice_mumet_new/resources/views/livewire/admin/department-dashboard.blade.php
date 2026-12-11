@php $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ','); @endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-8 space-y-6" wire:poll.60s.visible>
    @unless($adaDepartment)
        <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            Akun Anda belum terhubung ke department. Minta admin mengisi department di Manajemen User agar data PB, PO, dan penerimaan tampil.
        </div>
    @endunless

    {{-- Ringkasan --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        @foreach($kartu as $k)
            @php $tag = $k['url'] ? 'a' : 'div'; @endphp
            <{{ $tag }} @if($k['url']) href="{{ $k['url'] }}" wire:navigate @endif
                class="bg-white rounded-lg border border-slate-200 border-t-4 {{ $k['warna'] }} p-4 shadow-sm {{ $k['url'] ? 'hover:shadow-md transition' : '' }}">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ $k['label'] }}</p>
                <p class="mt-1 text-2xl font-bold text-slate-900 tabular-nums">{{ $k['nilai'] }}</p>
                <p class="text-xs text-slate-500">{{ $k['ket'] }}</p>
            </{{ $tag }}>
        @endforeach
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Pelacakan PB --}}
        <div class="lg:col-span-2 bg-white rounded-lg border border-slate-200 shadow-sm">
            <div class="px-5 py-3 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-semibold text-slate-900">Status Permintaan Barang</h3>
                    <p class="text-xs text-slate-500">Qty diminta → dipesan (PO) → diterima department</p>
                </div>
                <a href="{{ route('admin.permintaan-barang.general') }}" wire:navigate class="text-xs font-medium text-[#364e4c] hover:underline">Semua PB</a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-2 text-left">PB</th>
                            <th class="px-4 py-2 text-left">Status</th>
                            <th class="px-4 py-2 text-right">PO</th>
                            <th class="px-4 py-2 text-right">Diminta</th>
                            <th class="px-4 py-2 text-right">Dipesan</th>
                            <th class="px-4 py-2 text-left w-40">Diterima</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($pbTerbaru as $row)
                            <tr wire:key="pb-{{ $row['pb']->id }}">
                                <td class="px-4 py-2 whitespace-nowrap">
                                    <a href="{{ route('admin.permintaan-barang.general.show', $row['pb']) }}" wire:navigate class="font-medium text-[#364e4c] hover:underline">{{ $row['pb']->nomor }}</a>
                                    <div class="text-xs text-slate-500">{{ $row['pb']->tanggal?->format('d/m/Y') }}</div>
                                </td>
                                <td class="px-4 py-2 whitespace-nowrap">
                                    <x-badge :variant="\App\Models\PbGeneral::STATUS_BADGE[$row['pb']->status] ?? 'default'" dot>
                                        {{ \App\Models\PbGeneral::STATUS_LABEL[$row['pb']->status] ?? $row['pb']->status }}
                                    </x-badge>
                                </td>
                                <td class="px-4 py-2 text-right tabular-nums">{{ $row['jumlahPo'] }}</td>
                                <td class="px-4 py-2 text-right tabular-nums">{{ $fmt($row['diminta']) }}</td>
                                <td class="px-4 py-2 text-right tabular-nums">{{ $fmt($row['dipesan']) }}</td>
                                <td class="px-4 py-2">
                                    <div class="flex items-center gap-2">
                                        <div class="flex-1 h-1.5 rounded-full bg-slate-100 overflow-hidden">
                                            <div class="h-full rounded-full bg-emerald-500" style="width: {{ $row['persen'] }}%"></div>
                                        </div>
                                        <span class="text-xs tabular-nums text-slate-600 whitespace-nowrap text-right">{{ $fmt($row['diterima']) }} <span class="text-slate-400">({{ $row['persen'] }}%)</span></span>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-8 text-center text-xs text-slate-500">Belum ada PB yang diajukan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="space-y-6">
            {{-- Perlu tindakan --}}
            <div class="bg-white rounded-lg border border-slate-200 shadow-sm">
                <div class="px-5 py-3 border-b border-slate-100">
                    <h3 class="text-sm font-semibold text-slate-900">Perlu Tindakan</h3>
                </div>
                <ul class="divide-y divide-slate-100">
                    @forelse($tindakan as $t)
                        <li>
                            <a href="{{ $t['url'] }}" wire:navigate class="flex items-center gap-3 px-5 py-3 text-sm text-slate-700 hover:bg-slate-50">
                                <span class="w-2 h-2 rounded-full shrink-0 {{ $t['warna'] }}"></span>
                                <span class="flex-1">{{ $t['judul'] }}</span>
                                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                            </a>
                        </li>
                    @empty
                        <li class="px-5 py-6 text-center text-xs text-slate-500">Tidak ada yang perlu ditindaklanjuti.</li>
                    @endforelse
                </ul>
            </div>

            {{-- Penerimaan terakhir --}}
            <div class="bg-white rounded-lg border border-slate-200 shadow-sm">
                <div class="px-5 py-3 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-slate-900 whitespace-nowrap">Penerimaan Terakhir</h3>
                    <span class="text-xs text-slate-500 text-right">{{ $barangBulanIni }} item bulan ini</span>
                </div>
                <ul class="divide-y divide-slate-100">
                    @forelse($penerimaanTerbaru as $sj)
                        <li class="px-5 py-3 text-sm flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="font-medium text-slate-900 truncate">{{ $sj->nomor_sj }}</p>
                                <p class="text-xs text-slate-500 truncate">{{ $sj->namaSupplier() }} · PO {{ $sj->purchaseOrder->po_number }}</p>
                                <p class="text-xs text-slate-400">{{ $sj->tanggal_terima?->format('d/m/Y H:i') }} · {{ $sj->penerima?->name }}</p>
                            </div>
                            <x-badge :variant="\App\Models\GeneralDelivery::STATUS_BADGE[$sj->status] ?? 'default'">
                                {{ \App\Models\GeneralDelivery::STATUS_LABEL[$sj->status] ?? $sj->status }}
                            </x-badge>
                        </li>
                    @empty
                        <li class="px-5 py-6 text-center text-xs text-slate-500">Belum ada barang yang diterima.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</div>
