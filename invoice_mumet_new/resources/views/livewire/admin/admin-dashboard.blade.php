{{-- Dashboard procurement: PB → PO → Delivery → Ticketing; diperbarui otomatis tiap 60 detik selama tab terlihat (wire:poll.visible). --}}

@php
    $rp = fn ($v) => number_format((float) $v, 0, ',', '.');
    $link = fn (array $r) => Route::has($r['route']) ? route($r['route'], $r['params'] ?? []) : null;

    $card = 'bg-white border border-slate-200 rounded-lg shadow-[0_1px_2px_rgba(15,23,42,0.04)]';
    $cardHead = 'flex items-center justify-between gap-3 px-4 py-3 border-b border-slate-200';
    $cardTitle = 'text-[13px] font-semibold text-slate-800';
    $th = 'text-[11px] uppercase tracking-wide text-slate-500 bg-slate-50 border-b border-slate-200';

    // Warna identitas tiap modul (ditulis lengkap agar ikut ter-compile Tailwind)
    $mod = [
        'pb' => ['accent' => 'border-t-sky-600',     'bar' => 'bg-sky-600',     'chip' => 'bg-sky-50 text-sky-700',         'short' => 'PB'],
        'po' => ['accent' => 'border-t-[#364e4c]',   'bar' => 'bg-[#364e4c]',   'chip' => 'bg-[#364e4c]/10 text-[#364e4c]', 'short' => 'PO'],
        'sj' => ['accent' => 'border-t-amber-500',   'bar' => 'bg-amber-500',   'chip' => 'bg-amber-50 text-amber-700',     'short' => 'SJ'],
        'tk' => ['accent' => 'border-t-emerald-600', 'bar' => 'bg-emerald-600', 'chip' => 'bg-emerald-50 text-emerald-700', 'short' => 'TK'],
    ];
    $modByShort = collect($mod)->keyBy('short');
    $moduleKey = ['PB General' => 'pb', 'PB Warehouse' => 'pb', 'Purchase Order' => 'po', 'Surat Jalan' => 'sj', 'Tiket Invoice' => 'tk'];
@endphp

<div wire:poll.60s.visible class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">

    {{-- ==================== RINGKASAN PER MODUL (sekaligus alur) ==================== --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">
        @foreach($modules as $i => $m)
            @php $href = $link($m); @endphp
            <a @if($href) href="{{ $href }}" wire:navigate @endif
               class="{{ $card }} border-t-[3px] {{ $mod[$m['key']]['accent'] }} relative px-4 py-3 hover:border-slate-300 transition group">
                <div class="flex items-center justify-between">
                    <p class="flex items-center gap-2 text-[11px] font-medium text-slate-500 uppercase tracking-wide">
                        <span class="w-5 h-5 rounded-full border border-slate-300 text-[10px] font-semibold text-slate-500 flex items-center justify-center">{{ $i + 1 }}</span>
                        {{ $m['label'] }}
                    </p>
                    <svg class="w-3.5 h-3.5 text-slate-300 group-hover:text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </div>
                <p class="mt-2 flex items-baseline gap-2">
                    <span class="text-2xl font-semibold text-slate-900 tabular-nums">{{ $rp($m['value']) }}</span>
                    <span class="text-[12px] text-slate-500">{{ $m['unit'] }}</span>
                </p>
                <p class="text-[11px] text-slate-400 mt-1">{{ $m['foot'] }}</p>
            </a>
        @endforeach
    </div>

    {{-- ==================== PANEL PER MODUL ==================== --}}
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">

        {{-- 1. Permintaan Barang --}}
        <div class="{{ $card }} flex flex-col">
            <div class="{{ $cardHead }}">
                <h3 class="{{ $cardTitle }} flex items-center gap-2"><span class="w-2 h-2 rounded-full {{ $mod['pb']['bar'] }}"></span>Permintaan Barang</h3>
            </div>
            <table class="w-full text-[13px]">
                <thead><tr class="{{ $th }}"><th class="px-4 py-2 text-left font-medium" colspan="2">PB General</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($pbgStatus as $s)
                        <tr class="{{ $s->count ? '' : 'text-slate-400' }}">
                            <td class="px-4 py-2 {{ $s->count ? 'text-slate-700' : '' }}">{{ $s->label }}</td>
                            <td class="px-4 py-2 text-right tabular-nums font-medium {{ $s->count ? 'text-slate-900' : '' }}">{{ $s->count }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <thead><tr class="{{ $th }} border-t"><th class="px-4 py-2 text-left font-medium" colspan="2">PB Warehouse</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($pbwStatus as $s)
                        <tr class="{{ $s->count ? '' : 'text-slate-400' }}">
                            <td class="px-4 py-2 {{ $s->count ? 'text-slate-700' : '' }}">{{ $s->label }}</td>
                            <td class="px-4 py-2 text-right tabular-nums font-medium {{ $s->count ? 'text-slate-900' : '' }}">{{ $s->count }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="mt-auto flex items-center justify-between gap-2 px-4 py-2.5 border-t border-slate-200 text-[12px]">
                @if(Route::has('admin.permintaan-barang.general'))<a href="{{ route('admin.permintaan-barang.general') }}" wire:navigate class="font-medium text-primary hover:underline">PB General</a>@endif
                @if(Route::has('admin.permintaan-barang.warehouse'))<a href="{{ route('admin.permintaan-barang.warehouse') }}" wire:navigate class="font-medium text-primary hover:underline">PB Warehouse</a>@endif
            </div>
        </div>

        {{-- 2. Purchase Order --}}
        <div class="{{ $card }} flex flex-col">
            <div class="{{ $cardHead }}">
                <h3 class="{{ $cardTitle }} flex items-center gap-2"><span class="w-2 h-2 rounded-full {{ $mod['po']['bar'] }}"></span>Purchase Order</h3>
                <span class="text-[11px] text-slate-400">per tahap</span>
            </div>
            @php $poMax = max($poTahap->max('count'), 1); @endphp
            <table class="w-full text-[13px]">
                <thead>
                    <tr class="{{ $th }}">
                        <th class="px-4 py-2 text-left font-medium">Tahap</th>
                        <th class="px-4 py-2 text-right font-medium">Jumlah PO</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($poTahap as $t)
                        <tr class="{{ $t->count ? '' : 'text-slate-400' }}">
                            <td class="px-4 py-2">
                                <div class="{{ $t->count ? 'text-slate-700' : '' }}">{{ $t->label }}</div>
                                @if($t->count)
                                    <div class="mt-1 h-1 rounded-full bg-slate-100 overflow-hidden">
                                        <div class="h-full bg-[#364e4c]" style="width: {{ round($t->count / $poMax * 100) }}%"></div>
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-2 text-right tabular-nums font-medium {{ $t->count ? 'text-slate-900' : '' }}">{{ $t->count }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="px-4 py-2.5 border-t border-slate-200 bg-slate-50 flex items-center justify-between text-[12px]">
                <span class="text-slate-500">Nilai PO bulan ini</span>
                <span class="font-semibold text-slate-900 tabular-nums">Rp {{ $rp($poValueMonth) }}</span>
            </div>
            <div class="mt-auto flex items-center justify-between gap-2 px-4 py-2.5 border-t border-slate-200 text-[12px]">
                @if(Route::has('admin.purchase-orders.index'))<a href="{{ route('admin.purchase-orders.index') }}" wire:navigate class="font-medium text-primary hover:underline">Daftar PO</a>@endif
            </div>
        </div>

        {{-- 3. Delivery --}}
        <div class="{{ $card }} flex flex-col">
            <div class="{{ $cardHead }}">
                <h3 class="{{ $cardTitle }} flex items-center gap-2"><span class="w-2 h-2 rounded-full {{ $mod['sj']['bar'] }}"></span>Delivery</h3>
                <span class="text-[11px] text-slate-400">surat jalan</span>
            </div>
            @php $sjTotal = max($sjStatus->where('key', '!=', 'cancelled')->sum('count'), 1); @endphp
            <div class="px-4 pt-4 pb-2">
                <div class="flex h-2.5 rounded-full overflow-hidden bg-slate-100">
                    @foreach($sjStatus->where('key', '!=', 'cancelled') as $s)
                        @if($s->count)
                            <div class="{{ ['shipped' => 'bg-amber-400', 'partial' => 'bg-sky-500', 'received' => 'bg-emerald-500'][$s->key] ?? 'bg-slate-400' }}" style="width: {{ $s->count / $sjTotal * 100 }}%" title="{{ $s->label }}: {{ $s->count }}"></div>
                        @endif
                    @endforeach
                </div>
            </div>
            <table class="w-full text-[13px]">
                <tbody class="divide-y divide-slate-100">
                    @foreach($sjStatus as $s)
                        <tr class="{{ $s->count ? '' : 'text-slate-400' }}">
                            <td class="px-4 py-2">
                                <span class="inline-flex items-center gap-2 {{ $s->count ? 'text-slate-700' : '' }}">
                                    <span class="w-2 h-2 rounded-full {{ ['shipped' => 'bg-amber-400', 'partial' => 'bg-sky-500', 'received' => 'bg-emerald-500', 'cancelled' => 'bg-slate-300'][$s->key] ?? 'bg-slate-400' }}"></span>{{ $s->label }}
                                </span>
                            </td>
                            <td class="px-4 py-2 text-right tabular-nums font-medium {{ $s->count ? 'text-slate-900' : '' }}">{{ $s->count }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="px-4 py-2.5 border-t border-slate-200 bg-slate-50 flex items-center justify-between text-[12px]">
                <span class="text-slate-500">Dikirim hari ini</span>
                <span class="font-semibold text-slate-900 tabular-nums">{{ $sjToday }}</span>
            </div>
            <div class="mt-auto flex items-center justify-between gap-2 px-4 py-2.5 border-t border-slate-200 text-[12px]">
                @if(Route::has('admin.delivery.index'))<a href="{{ route('admin.delivery.index') }}" wire:navigate class="font-medium text-primary hover:underline">Surat Jalan</a>@endif
                @if(Route::has('admin.delivery.outstanding'))<a href="{{ route('admin.delivery.outstanding') }}" wire:navigate class="font-medium text-primary hover:underline">Outstanding PO</a>@endif
            </div>
        </div>

        {{-- 4. Ticketing --}}
        <div class="{{ $card }} flex flex-col">
            <div class="{{ $cardHead }}">
                <h3 class="{{ $cardTitle }} flex items-center gap-2"><span class="w-2 h-2 rounded-full {{ $mod['tk']['bar'] }}"></span>Ticketing Invoice</h3>
            </div>
            <div class="px-4 pt-4 pb-2">
                <div class="flex items-center justify-between text-[11px] text-slate-500 mb-1.5">
                    <span>Dokumen diterima reception</span>
                    <span class="font-semibold text-slate-800 tabular-nums">{{ $tkRate }}%</span>
                </div>
                <div class="flex h-2.5 rounded-full overflow-hidden bg-amber-300">
                    <div class="bg-emerald-600" style="width: {{ $tkRate }}%"></div>
                </div>
            </div>
            <table class="w-full text-[13px]">
                <thead>
                    <tr class="{{ $th }} border-t">
                        <th class="px-4 py-2 text-left font-medium">Status</th>
                        <th class="px-2 py-2 text-right font-medium">Tiket</th>
                        <th class="px-4 py-2 text-right font-medium">Inv.</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($tkStatus as $s)
                        <tr>
                            <td class="px-4 py-2">
                                <span class="inline-flex items-center gap-2 text-slate-700"><span class="w-2 h-2 rounded-full {{ $s->key === 'received' ? 'bg-emerald-600' : 'bg-amber-300' }}"></span>{{ $s->label }}</span>
                            </td>
                            <td class="px-2 py-2 text-right tabular-nums font-medium text-slate-900">{{ $s->count }}</td>
                            <td class="px-4 py-2 text-right tabular-nums text-slate-600">{{ $s->invoices }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="px-4 py-2.5 border-t border-slate-200 bg-slate-50 flex items-center justify-between text-[12px]">
                <span class="text-slate-500">Nilai invoice tercatat</span>
                <span class="font-semibold text-slate-900 tabular-nums">Rp {{ $rp($tkStatus->sum('amount')) }}</span>
            </div>
            <div class="mt-auto flex items-center justify-between gap-2 px-4 py-2.5 border-t border-slate-200 text-[12px]">
                @if(Route::has('admin.tickets.index'))<a href="{{ route('admin.tickets.index') }}" wire:navigate class="font-medium text-primary hover:underline">Daftar Tiket</a>@endif
                @if(Route::has('admin.invoices.index'))<a href="{{ route('admin.invoices.index') }}" wire:navigate class="font-medium text-primary hover:underline">Invoice</a>@endif
            </div>
        </div>
    </div>

    {{-- ==================== ANALISIS SPENDING ==================== --}}
    @php
        $short = function (float $v): string {
            $abs = abs($v);
            if ($abs >= 1e12) return number_format($v / 1e12, 2, ',', '.') . ' T';
            if ($abs >= 1e9)  return number_format($v / 1e9, 2, ',', '.') . ' M';
            if ($abs >= 1e6)  return number_format($v / 1e6, 1, ',', '.') . ' Jt';
            if ($abs >= 1e3)  return number_format($v / 1e3, 0, ',', '.') . ' Rb';
            return number_format($v, 0, ',', '.');
        };
        $palette = ['#364e4c', '#0284c7', '#f59e0b', '#10b981', '#8b5cf6', '#94a3b8'];
        $katTotal = max($spend['kategori']->sum('amt'), 1);
        $donut = [];
        $acc = 0;
        foreach ($spend['kategori']->take(6) as $i => $k) {
            $pct = $k->amt / $katTotal * 100;
            $donut[] = $palette[$i] . ' ' . round($acc, 2) . '% ' . round($acc + $pct, 2) . '%';
            $acc += $pct;
        }
        $donutCss = $donut ? 'conic-gradient(' . implode(', ', $donut) . ')' : '#f1f5f9';
        $tMax = $spend['trend_max'];
        $deptMax = max($spend['department']->max('amt') ?? 0, 1);
        $supMax = max($spend['supplier']->max('amt') ?? 0, 1);
    @endphp

    <div class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-3 pt-2">
            <div>
                <h3 class="text-[15px] font-semibold text-slate-900">Analisis Spending</h3>
                <p class="text-[11px] text-slate-500">
                    Nilai PO = nilai PO yang sudah dirilis (PO tanpa rincian harga memakai nilai invoice yang menagihnya) &middot; Nilai Invoice = invoice yang masuk ticketing
                </p>
            </div>
            <label class="flex items-center gap-2 text-[12px] text-slate-500">
                Periode
                <select wire:model.live="periode" class="h-8 py-0 pl-2.5 pr-8 rounded-md border-slate-300 text-[13px] text-slate-700 focus:border-primary focus:ring-primary">
                    @foreach(\App\Livewire\Admin\AdminDashboard::PERIODE as $key => $label)
                        <option value="{{ $key }}" @selected($periode === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
        </div>

        {{-- KPI spending --}}
        <div class="grid grid-cols-2 xl:grid-cols-4 gap-3">
            @foreach([
                ['Nilai PO', 'Rp ' . $short($spend['po_total']), 'Rp ' . $rp($spend['po_total']), $spend['po_count'] . ' PO dirilis, ' . ($spend['po_count'] - $spend['po_bernilai']) . ' belum ada nilai'],
                ['Nilai Invoice', 'Rp ' . $short($spend['inv_total']), 'Rp ' . $rp($spend['inv_total']), $spend['inv_count'] . ' invoice masuk ticketing'],
                ['Rata-rata Nilai PO', 'Rp ' . $short($spend['po_avg']), 'Rp ' . $rp($spend['po_avg']), 'per PO yang sudah bernilai'],
                ['Supplier Bertransaksi', $rp($spend['supplier_count']), null, 'supplier dengan invoice masuk'],
            ] as [$label, $value, $title, $foot])
                <div class="{{ $card }} px-4 py-3">
                    <p class="text-[11px] font-medium text-slate-500 uppercase tracking-wide truncate">{{ $label }}</p>
                    <p class="text-xl font-semibold text-slate-900 mt-1 tabular-nums truncate" @if($title) title="{{ $title }}" @endif>{{ $value }}</p>
                    <p class="text-[11px] text-slate-400 mt-1 truncate">{{ $foot }} &middot; {{ strtolower(\App\Livewire\Admin\AdminDashboard::PERIODE[$periode] ?? '') }}</p>
                </div>
            @endforeach
        </div>

        {{-- Tren 12 bulan + kategori --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
            <div class="lg:col-span-2 {{ $card }}">
                <div class="{{ $cardHead }}">
                    <div>
                        <h3 class="{{ $cardTitle }}">Tren Spending Bulanan</h3>
                        <p class="text-[11px] text-slate-400">12 bulan terakhir, dalam Rupiah</p>
                    </div>
                    <div class="flex items-center gap-3 text-[11px] text-slate-500">
                        <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-[#364e4c]"></span>Nilai PO</span>
                        <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-sky-500"></span>Invoice</span>
                    </div>
                </div>
                <div class="px-4 pt-4 pb-3">
                    <div class="relative h-56">
                        <div class="absolute inset-0 flex flex-col justify-between pointer-events-none">
                            @foreach([1, 0.75, 0.5, 0.25, 0] as $g)
                                <div class="flex items-center gap-2">
                                    <span class="w-12 text-right text-[10px] text-slate-400 tabular-nums">{{ $short($tMax * $g) }}</span>
                                    <span class="flex-1 border-t {{ $g == 0 ? 'border-slate-300' : 'border-dashed border-slate-200' }}"></span>
                                </div>
                            @endforeach
                        </div>
                        <div class="absolute inset-y-0 left-14 right-0 flex items-end justify-around pb-px">
                            @foreach($spend['trend'] as $t)
                                <div class="flex-1 h-full flex items-end justify-center gap-[2px] group relative">
                                    <div class="w-1.5 sm:w-3 bg-[#364e4c] rounded-t-sm" style="height: {{ round($t->po / $tMax * 100, 1) }}%"></div>
                                    <div class="w-1.5 sm:w-3 bg-sky-500 rounded-t-sm" style="height: {{ round($t->inv / $tMax * 100, 1) }}%"></div>
                                    <div class="hidden group-hover:block absolute bottom-1/2 left-1/2 -translate-x-1/2 z-20 whitespace-nowrap rounded bg-slate-900 px-2 py-1 text-[11px] text-white shadow">
                                        <div class="font-semibold">{{ $t->full }}</div>
                                        <div>Nilai PO: Rp {{ $rp($t->po) }}</div>
                                        <div>Invoice: Rp {{ $rp($t->inv) }}</div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <div class="flex justify-around ml-14 mt-2">
                        @foreach($spend['trend'] as $t)
                            <span class="flex-1 text-center text-[10px] sm:text-[11px] text-slate-500">{{ $t->label }}</span>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Nilai PO per kategori --}}
            <div class="{{ $card }}">
                <div class="{{ $cardHead }}">
                    <h3 class="{{ $cardTitle }}">Nilai PO per Kategori</h3>
                    <span class="text-[11px] text-slate-400">Semua PO</span>
                </div>
                @if($spend['kategori']->isEmpty())
                    <p class="px-4 py-16 text-center text-[13px] text-slate-400">Belum ada PO pada periode ini</p>
                @else
                    <div class="flex items-center justify-center pt-5 pb-3">
                        <div class="relative w-36 h-36 rounded-full" style="background: {{ $donutCss }}">
                            <div class="absolute inset-[18px] bg-white rounded-full flex flex-col items-center justify-center">
                                <span class="text-[10px] uppercase tracking-wide text-slate-400">Total</span>
                                <span class="text-[15px] font-semibold text-slate-900 tabular-nums">Rp {{ $short($katTotal) }}</span>
                            </div>
                        </div>
                    </div>
                    <ul class="divide-y divide-slate-100 border-t border-slate-100 text-[13px]">
                        @foreach($spend['kategori']->take(6) as $i => $k)
                            <li class="flex items-center gap-2 px-4 py-2">
                                <span class="w-2.5 h-2.5 shrink-0 rounded-sm" style="background: {{ $palette[$i] }}"></span>
                                <span class="min-w-0 flex-1 truncate {{ $k->name === 'Tanpa kategori' ? 'text-slate-400 italic' : 'text-slate-700' }}" title="{{ $k->name }}">{{ $k->name }}</span>
                                <span class="shrink-0 tabular-nums text-[12px] text-slate-500">{{ number_format($k->amt / $katTotal * 100, 1, ',', '.') }}%</span>
                                <span class="shrink-0 tabular-nums font-medium text-slate-800">{{ $short($k->amt) }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>

        {{-- Supplier, department, barang --}}
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
            <div class="{{ $card }}">
                <div class="{{ $cardHead }}">
                    <h3 class="{{ $cardTitle }}">Top Supplier</h3>
                    <span class="text-[11px] text-slate-400">Nilai invoice</span>
                </div>
                <div class="px-4 py-3 space-y-3">
                    @forelse($spend['supplier'] as $i => $s)
                        <div>
                            <div class="flex items-center justify-between gap-2 text-[13px]">
                                <span class="truncate text-slate-700" title="{{ $s->name }}"><span class="text-slate-400 tabular-nums mr-1.5">{{ $i + 1 }}</span>{{ $s->name }}</span>
                                <span class="shrink-0 tabular-nums font-medium text-slate-900">{{ $rp($s->amt) }}</span>
                            </div>
                            <div class="mt-1 h-1.5 rounded-full bg-slate-100 overflow-hidden">
                                <div class="h-full bg-sky-500" style="width: {{ round($s->amt / $supMax * 100) }}%"></div>
                            </div>
                            <p class="text-[11px] text-slate-400 mt-0.5">{{ $s->c }} invoice &middot; {{ $spend['inv_total'] > 0 ? number_format($s->amt / $spend['inv_total'] * 100, 1, ',', '.') : 0 }}% dari total</p>
                        </div>
                    @empty
                        <p class="py-10 text-center text-[13px] text-slate-400">Belum ada invoice pada periode ini</p>
                    @endforelse
                </div>
            </div>

            <div class="{{ $card }}">
                <div class="{{ $cardHead }}">
                    <h3 class="{{ $cardTitle }}">Nilai PO per Department</h3>
                    <span class="text-[11px] text-slate-400">Semua PO</span>
                </div>
                <div class="px-4 py-3 space-y-3">
                    @forelse($spend['department'] as $d)
                        <div>
                            <div class="flex items-center justify-between gap-2 text-[13px]">
                                <span class="truncate {{ $d->name === 'Tanpa department' ? 'text-slate-400 italic' : 'text-slate-700' }}">{{ $d->name }}</span>
                                <span class="shrink-0 tabular-nums font-medium text-slate-900">{{ $rp($d->amt) }}</span>
                            </div>
                            <div class="mt-1 h-1.5 rounded-full bg-slate-100 overflow-hidden">
                                <div class="h-full bg-[#364e4c]" style="width: {{ round($d->amt / $deptMax * 100) }}%"></div>
                            </div>
                            <p class="text-[11px] text-slate-400 mt-0.5">{{ $d->c }} PO</p>
                        </div>
                    @empty
                        <p class="py-10 text-center text-[13px] text-slate-400">Belum ada PO pada periode ini</p>
                    @endforelse
                </div>
            </div>

            <div class="{{ $card }} md:col-span-2 xl:col-span-1 overflow-hidden">
                <div class="{{ $cardHead }}">
                    <h3 class="{{ $cardTitle }}">Top Barang</h3>
                    <span class="text-[11px] text-slate-400">Nilai baris PO, sebelum PPN</span>
                </div>
                <table class="w-full text-[13px]">
                    <thead>
                        <tr class="{{ $th }}">
                            <th class="px-4 py-2 text-left font-medium">Barang</th>
                            <th class="px-2 py-2 text-right font-medium">Qty</th>
                            <th class="px-4 py-2 text-right font-medium">Nilai (Rp)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($spend['barang'] as $b)
                            <tr>
                                <td class="px-4 py-2 max-w-0 w-full">
                                    <p class="truncate text-slate-800" title="{{ $b->name }}">{{ $b->name }}</p>
                                    <p class="text-[11px] text-slate-400 font-mono">{{ $b->kode }}</p>
                                </td>
                                <td class="px-2 py-2 text-right tabular-nums text-slate-600 whitespace-nowrap">{{ rtrim(rtrim(number_format($b->qty, 2, ',', '.'), '0'), ',') }} <span class="text-[11px] text-slate-400">{{ $b->satuan }}</span></td>
                                <td class="px-4 py-2 text-right tabular-nums font-medium text-slate-800">{{ $rp($b->amt) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-4 py-10 text-center text-slate-400">Belum ada PO pada periode ini</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- ==================== TREN + PERLU TINDAKAN ==================== --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">

        {{-- Volume dokumen per bulan --}}
        <div class="lg:col-span-2 {{ $card }}">
            <div class="{{ $cardHead }}">
                <div>
                    <h3 class="{{ $cardTitle }}">Volume Dokumen</h3>
                    <p class="text-[11px] text-slate-400">Dokumen dibuat per bulan, 6 bulan terakhir</p>
                </div>
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-slate-500">
                    <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm {{ $mod['pb']['bar'] }}"></span>PB</span>
                    <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm {{ $mod['po']['bar'] }}"></span>PO</span>
                    <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm {{ $mod['sj']['bar'] }}"></span>Surat Jalan</span>
                    <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm {{ $mod['tk']['bar'] }}"></span>Tiket</span>
                </div>
            </div>
            <div class="px-4 pt-4 pb-3">
                <div class="relative h-56">
                    <div class="absolute inset-0 flex flex-col justify-between pointer-events-none">
                        @foreach([1, 0.75, 0.5, 0.25, 0] as $g)
                            <div class="flex items-center gap-2">
                                <span class="w-6 text-right text-[10px] text-slate-400 tabular-nums">{{ rtrim(rtrim(number_format($trendMax * $g, 1, ',', ''), '0'), ',') }}</span>
                                <span class="flex-1 border-t {{ $g == 0 ? 'border-slate-300' : 'border-dashed border-slate-200' }}"></span>
                            </div>
                        @endforeach
                    </div>
                    <div class="absolute inset-y-0 left-8 right-0 flex items-end justify-around pb-px">
                        @foreach($trend as $t)
                            <div class="flex-1 h-full flex items-end justify-center gap-[3px] group relative">
                                @foreach(['pb', 'po', 'sj', 'tk'] as $k)
                                    <div class="w-2 sm:w-3.5 {{ $mod[$k]['bar'] }} rounded-t-sm" style="height: {{ round($t->$k / $trendMax * 100, 1) }}%"></div>
                                @endforeach
                                <div class="hidden group-hover:block absolute bottom-1/2 left-1/2 -translate-x-1/2 z-20 whitespace-nowrap rounded bg-slate-900 px-2 py-1 text-[11px] text-white shadow">
                                    <div class="font-semibold">{{ $t->label }}</div>
                                    <div>PB {{ $t->pb }} &middot; PO {{ $t->po }} &middot; SJ {{ $t->sj }} &middot; Tiket {{ $t->tk }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="flex justify-around ml-8 mt-2">
                    @foreach($trend as $t)
                        <span class="flex-1 text-center text-[11px] text-slate-500">{{ $t->label }}</span>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Perlu tindakan --}}
        <div class="{{ $card }} flex flex-col">
            <div class="{{ $cardHead }}">
                <h3 class="{{ $cardTitle }}">Perlu Tindakan</h3>
                <span class="text-[11px] text-slate-400">{{ $worklist->sum('value') }} dokumen</span>
            </div>
            <ul class="divide-y divide-slate-100 flex-1">
                @foreach($worklist as $w)
                    @php $href = $link($w); $c = $modByShort[$w['module']]['chip'] ?? 'bg-slate-100 text-slate-600'; @endphp
                    <li>
                        <a @if($href) href="{{ $href }}" wire:navigate @endif
                           class="flex items-center gap-3 px-4 py-2.5 hover:bg-slate-50 transition {{ $w['value'] ? '' : 'opacity-50' }}">
                            <span class="w-7 shrink-0 text-center rounded text-[10px] font-semibold py-0.5 {{ $c }}">{{ $w['module'] }}</span>
                            <span class="flex-1 text-[13px] text-slate-700">{{ $w['label'] }}</span>
                            <x-badge :variant="$w['value'] ? $w['variant'] : 'default'" class="tabular-nums">{{ $w['value'] }}</x-badge>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>

    {{-- ==================== AKTIVITAS TERBARU + KEDATANGAN ==================== --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">

        {{-- Aktivitas dokumen terbaru (semua modul) --}}
        <div class="lg:col-span-2 {{ $card }} overflow-hidden">
            <div class="{{ $cardHead }}">
                <h3 class="{{ $cardTitle }}">Dokumen Terbaru</h3>
                <span class="text-[11px] text-slate-400">Semua modul</span>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-[13px]">
                    <thead>
                        <tr class="{{ $th }}">
                            <th class="px-4 py-2 text-left font-medium">Modul</th>
                            <th class="px-3 py-2 text-left font-medium whitespace-nowrap">No. Dokumen</th>
                            <th class="px-3 py-2 text-left font-medium whitespace-nowrap">Dept. / Supplier</th>
                            <th class="px-3 py-2 text-left font-medium whitespace-nowrap">Dibuat</th>
                            <th class="px-4 py-2 text-left font-medium">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($recent as $r)
                            @php $k = $moduleKey[$r->module] ?? null; @endphp
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-2.5 whitespace-nowrap">
                                    <span class="inline-flex rounded px-1.5 py-0.5 text-[11px] font-medium {{ $k ? $mod[$k]['chip'] : 'bg-slate-100 text-slate-600' }}">{{ $r->module }}</span>
                                </td>
                                <td class="px-3 py-2.5 font-mono text-[12px] whitespace-nowrap">
                                    @if($r->url)
                                        <a href="{{ $r->url }}" class="text-slate-800 hover:text-primary hover:underline">{{ $r->nomor ?: '—' }}</a>
                                    @else
                                        <span class="text-slate-800">{{ $r->nomor ?: '—' }}</span>
                                    @endif
                                </td>
                                <td class="px-3 py-2.5 text-slate-600 max-w-[200px] truncate" title="{{ $r->pihak }}">{{ $r->pihak ?: '—' }}</td>
                                <td class="px-3 py-2.5 text-slate-500 whitespace-nowrap tabular-nums">{{ $r->at->format('d/m/Y H:i') }}</td>
                                <td class="px-4 py-2.5 whitespace-nowrap"><x-badge :variant="$r->variant" dot>{{ $r->status }}</x-badge></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-10 text-center text-slate-400">Belum ada dokumen</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Jadwal kedatangan hari ini --}}
        <div class="{{ $card }} overflow-hidden flex flex-col">
            <div class="{{ $cardHead }}">
                <div>
                    <h3 class="{{ $cardTitle }}">Jadwal Kedatangan Hari Ini</h3>
                    <p class="text-[11px] text-slate-400">{{ now()->translatedFormat('d F Y') }}</p>
                </div>
                <span class="text-[11px] text-slate-500 tabular-nums">{{ $todayArrivals->where('status', 'received')->count() }}/{{ $todayArrivals->count() }} diterima</span>
            </div>
            <ul class="divide-y divide-slate-100 overflow-y-auto max-h-[420px] flex-1">
                @forelse($todayArrivals as $t)
                    <li class="flex items-center gap-3 px-4 py-2.5">
                        <span class="w-12 shrink-0 font-mono text-[12px] text-slate-500 tabular-nums">{{ $t->planned_arrival_time ? substr($t->planned_arrival_time, 0, 5) : '—' }}</span>
                        <div class="min-w-0 flex-1">
                            <p class="text-[13px] text-slate-800 truncate">{{ $t->company->name ?? '—' }}</p>
                            <p class="text-[11px] text-slate-400 font-mono truncate">{{ $t->ticket_number }}</p>
                        </div>
                        @if($t->status === 'received')
                            <x-badge variant="success">Diterima</x-badge>
                        @else
                            <x-badge variant="warning">Dijadwalkan</x-badge>
                        @endif
                    </li>
                @empty
                    <li class="px-4 py-10 text-center text-[13px] text-slate-400">Tidak ada jadwal kedatangan hari ini</li>
                @endforelse
            </ul>
        </div>
    </div>

    <p class="text-[11px] text-slate-400 text-right pb-2">Data diperbarui otomatis &middot; terakhir {{ now()->format('H:i') }}</p>
</div>
