<?php

namespace App\Livewire\Admin;

use App\Models\Delivery;
use App\Models\Invoice;
use App\Models\PbGeneral;
use App\Models\PbWarehouse;
use App\Models\PoWarehouse;
use App\Models\PoWarehouseItem;
use App\Models\PurchaseOrder;
use App\Models\Ticket;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

/**
 * Dashboard procurement, seimbang di empat modul: Permintaan Barang (PB) → Purchase Order →
 * Delivery (surat jalan) → Ticketing invoice. Sistem berhenti di ticketing (tidak ada pembayaran).
 * Dihitung ulang otomatis lewat wire:poll (lihat view), tanpa reload halaman.
 */
class AdminDashboard extends Component
{
    private const TIKET_MASUK = ['submitted', 'received'];

    public const PERIODE = [
        'month' => 'Bulan ini',
        'quarter' => '3 bulan terakhir',
        'ytd' => 'Tahun ini',
        '12m' => '12 bulan terakhir',
    ];

    /** Periode analisis spending */
    public string $periode = 'ytd';

    public function mount(): void
    {
        // Dashboard seluruh procurement; user department memakai DepartmentDashboard
        abort_unless(auth()->user()->can('dashboard.overview'), 403);
    }

    public function updatedPeriode(): void
    {
        if (! array_key_exists($this->periode, self::PERIODE)) {
            $this->periode = 'ytd';
        }
    }

    /**
     * Nilai tiap Purchase Order yang sudah dirilis (PO General & PO Warehouse disatukan):
     *  - PO yang punya rincian barang (dari menu PO Warehouse): grand_total PO tersebut
     *  - PO lainnya tidak menyimpan nilai, jadi memakai nilai invoice yang menagihnya (tiket submitted/received);
     *    invoice yang menagih beberapa PO dibagi rata ke PO-PO itu. PO yang belum ditagih bernilai 0.
     * Kategori diambil dari kode_po rincian PO; department dari PO atau PB asalnya.
     */
    private function nilaiPo(Carbon $from): Collection
    {
        $kategoriPerKode = DB::table('kategori')->whereNotNull('kode_po')
            ->selectRaw('kode_po, MIN(nama) as nama')->groupBy('kode_po')->pluck('nama', 'kode_po');

        return PurchaseOrder::whereNotIn('status', [PurchaseOrder::STATUS_DRAFT, PurchaseOrder::STATUS_CANCELLED])
            ->where('po_date', '>=', $from->toDateString())
            ->with([
                'poWarehouse.department',
                'pbGeneral.department',
                'invoices' => fn ($q) => $q->whereHas('ticket', fn ($t) => $t->whereIn('status', self::TIKET_MASUK))
                    ->withCount('purchaseOrders'),
            ])
            ->get()
            ->map(function (PurchaseOrder $po) use ($kategoriPerKode) {
                $pow = $po->poWarehouse;
                $nilai = $pow
                    ? (float) $pow->grand_total
                    : (float) $po->invoices->sum(fn ($i) => (float) $i->grand_total / max($i->purchase_orders_count, 1));

                return (object) [
                    'date' => $po->po_date,
                    'nilai' => $nilai,
                    'kategori' => $pow ? ($kategoriPerKode[$pow->kode_po] ?? $pow->kode_po ?? 'Tanpa kategori') : 'Tanpa kategori',
                    'department' => $pow?->department?->name ?? $po->pbGeneral?->department?->name ?? 'Tanpa department',
                ];
            });
    }

    /** Kelompokkan nilai PO per kolom (kategori/department), urut nilai terbesar. */
    private function kelompokkan(Collection $rows, string $kolom): Collection
    {
        return $rows->groupBy($kolom)->map(fn ($g, $name) => (object) [
            'name' => $name,
            'amt' => $g->sum('nilai'),
            'c' => $g->count(),
        ])->sortByDesc(fn ($r) => [$r->amt, $r->c])->values();
    }

    /**
     * Analisis spending:
     *  - Nilai PO     : lihat nilaiPo()
     *  - Nilai invoice: grand_total invoice yang tiketnya sudah disubmit/diterima
     */
    private function spending(): array
    {
        $now = now();
        $from = match ($this->periode) {
            'month' => $now->copy()->startOfMonth(),
            'quarter' => $now->copy()->startOfMonth()->subMonths(2),
            '12m' => $now->copy()->startOfMonth()->subMonths(11),
            default => $now->copy()->startOfYear(),
        };
        $fromDate = $from->toDateString();

        $inv = fn () => Invoice::join('tickets', 'tickets.id', '=', 'invoices.ticket_id')
            ->whereIn('tickets.status', self::TIKET_MASUK)
            ->where('tickets.created_at', '>=', $from);

        // Tren 12 bulan (selalu 12 bulan, tidak ikut periode)
        $months = collect(range(11, 0))->map(fn ($i) => $now->copy()->startOfMonth()->subMonths($i));
        $start = $months->first();

        $semuaPo = $this->nilaiPo($from->lt($start) ? $from : $start);
        $po = $semuaPo->filter(fn ($r) => $r->date && $r->date->gte($from))->values();

        $poTotal = (float) $po->sum('nilai');
        $poCount = $po->count();
        $poBernilai = $po->where('nilai', '>', 0)->count();
        $invTotal = (float) $inv()->sum('invoices.grand_total');
        $invCount = $inv()->count();
        $supplierCount = $inv()->distinct()->count('tickets.company_id');

        $poM = $semuaPo->filter(fn ($r) => $r->date && $r->date->gte($start))
            ->groupBy(fn ($r) => $r->date->format('Y-m'))->map(fn ($g) => $g->sum('nilai'));
        $invM = Invoice::join('tickets', 'tickets.id', '=', 'invoices.ticket_id')
            ->whereIn('tickets.status', self::TIKET_MASUK)->where('tickets.created_at', '>=', $start)
            ->selectRaw("DATE_FORMAT(tickets.created_at, '%Y-%m') as ym, SUM(invoices.grand_total) as amt")->groupBy('ym')->pluck('amt', 'ym');
        $trend = $months->map(fn (Carbon $m) => (object) [
            'label' => $m->translatedFormat('M'),
            'full' => $m->translatedFormat('F Y'),
            'po' => (float) ($poM[$m->format('Y-m')] ?? 0),
            'inv' => (float) ($invM[$m->format('Y-m')] ?? 0),
        ]);

        $kategori = $this->kelompokkan($po, 'kategori');
        $department = $this->kelompokkan($po, 'department')->take(6)->values();

        // Top supplier berdasarkan nilai invoice
        $supplier = $inv()->join('companies', 'companies.id', '=', 'tickets.company_id')
            ->selectRaw('companies.name as name, SUM(invoices.grand_total) as amt, COUNT(invoices.id) as c')
            ->groupBy('companies.id', 'companies.name')->orderByDesc('amt')->limit(5)->get();

        // Top barang berdasarkan nilai baris PO (hanya PO yang memiliki rincian barang)
        $barang = PoWarehouseItem::join('po_warehouse', 'po_warehouse.id', '=', 'po_warehouse_items.po_warehouse_id')
            ->where('po_warehouse.status', PoWarehouse::STATUS_SENT)
            ->where('po_warehouse.tanggal_po', '>=', $fromDate)
            ->selectRaw('po_warehouse_items.kode_barang as kode, po_warehouse_items.nama_barang as name, po_warehouse_items.satuan as satuan, SUM(po_warehouse_items.qty) as qty, SUM(po_warehouse_items.amount) as amt')
            ->groupBy('kode', 'name', 'satuan')->orderByDesc('amt')->limit(5)->get();

        return [
            'from' => $from,
            'po_total' => $poTotal,
            'po_count' => $poCount,
            'po_bernilai' => $poBernilai,
            'po_avg' => $poBernilai ? $poTotal / $poBernilai : 0,
            'inv_total' => $invTotal,
            'inv_count' => $invCount,
            'supplier_count' => $supplierCount,
            'trend' => $trend,
            'trend_max' => max($trend->max('po'), $trend->max('inv'), 1),
            'kategori' => $kategori,
            'department' => $department,
            'supplier' => $supplier,
            'barang' => $barang,
        ];
    }

    public function render()
    {
        $now = now();
        $som = $now->copy()->startOfMonth();

        // ---------- Permintaan Barang ----------
        $pbgStatus = $this->hitungStatus(PbGeneral::query(), PbGeneral::STATUS_LABEL, PbGeneral::STATUS_BADGE);
        $pbwStatus = $this->hitungStatus(PbWarehouse::query(), PbWarehouse::STATUS_LABEL, PbWarehouse::STATUS_BADGE);
        $pbPending = $pbgStatus['in_approval']->count + $pbwStatus['menunggu']->count;
        $pbMonth = PbGeneral::where('tanggal', '>=', $som->toDateString())->where('status', '!=', PbGeneral::STATUS_DRAFT)->count()
            + PbWarehouse::where('tanggal_pengajuan', '>=', $som)->count();

        // ---------- Purchase Order (satu daftar: PO dari menu General & Warehouse digabung) ----------
        // PO dari menu Warehouse baru tercatat di purchase_orders setelah ditandatangani, jadi tahap
        // dihitung dari kedua sumber lalu dijumlahkan.
        $poTahap = collect(PurchaseOrder::TAHAP)->map(fn ($label, $key) => (object) [
            'key' => $key,
            'label' => $label,
            'count' => PurchaseOrder::general()->tahap($key)->count() + PoWarehouse::tahap($key)->count(),
            'variant' => PurchaseOrder::TAHAP_BADGE[$key] ?? 'default',
        ]);
        $poOpen = PurchaseOrder::whereIn('status', PurchaseOrder::STATUS_BISA_DITAGIH)->count();
        $poMonth = PurchaseOrder::whereNotIn('status', [PurchaseOrder::STATUS_DRAFT, PurchaseOrder::STATUS_CANCELLED])
            ->where('po_date', '>=', $som->toDateString())->count();
        $poDraft = $poTahap->firstWhere('key', 'draft')->count;
        $poValueMonth = (float) $this->nilaiPo($som)->sum('nilai');

        // ---------- Delivery ----------
        $sjStatus = $this->hitungStatus(Delivery::query(), Delivery::STATUS_LABEL, Delivery::STATUS_BADGE);
        $sjShipped = $sjStatus['shipped']->count;
        $sjReceivedMonth = Delivery::whereIn('status', [Delivery::STATUS_RECEIVED, Delivery::STATUS_PARTIAL])
            ->where('tanggal_terima', '>=', $som)->count();
        $sjToday = Delivery::where('status', '!=', Delivery::STATUS_CANCELLED)->whereDate('tanggal_kirim', today())->count();

        // ---------- Ticketing ----------
        $tkSubmitted = Ticket::where('status', 'submitted')->count();
        $tkReceived = Ticket::where('status', 'received')->count();
        $tkTotal = $tkSubmitted + $tkReceived;
        $tkRate = $tkTotal ? round($tkReceived / $tkTotal * 100) : 0;
        $tkMonth = Ticket::whereIn('status', self::TIKET_MASUK)->where('created_at', '>=', $som)->count();
        $invoiceAgg = Invoice::join('tickets', 'tickets.id', '=', 'invoices.ticket_id')
            ->whereIn('tickets.status', self::TIKET_MASUK)
            ->selectRaw('tickets.status as st, COUNT(invoices.id) as c, SUM(invoices.grand_total) as amt')
            ->groupBy('tickets.status')->get()->keyBy('st');
        $tkStatus = collect([
            'submitted' => ['Menunggu diterima', $tkSubmitted, 'warning'],
            'received' => ['Dokumen diterima', $tkReceived, 'brand'],
        ])->map(fn ($v, $key) => (object) [
            'key' => $key, 'label' => $v[0], 'count' => $v[1], 'variant' => $v[2],
            'invoices' => (int) ($invoiceAgg[$key]->c ?? 0),
            'amount' => (float) ($invoiceAgg[$key]->amt ?? 0),
        ]);

        $todayArrivals = Ticket::with('company')
            ->whereDate('planned_delivery_date', today())
            ->whereIn('status', self::TIKET_MASUK)
            ->orderBy('planned_arrival_time')
            ->get();

        // ---------- Ringkasan & alur ----------
        $modules = [
            ['key' => 'pb', 'label' => 'Permintaan Barang', 'value' => $pbPending, 'unit' => 'menunggu approval',
             'foot' => $pbMonth . ' PB diajukan bulan ini', 'route' => 'admin.permintaan-barang.general'],
            ['key' => 'po', 'label' => 'Purchase Order', 'value' => $poOpen, 'unit' => 'PO open',
             'foot' => $poMonth . ' PO dirilis bulan ini', 'route' => 'admin.purchase-orders.index'],
            ['key' => 'sj', 'label' => 'Delivery', 'value' => $sjShipped, 'unit' => 'surat jalan dikirim',
             'foot' => $sjReceivedMonth . ' diterima gudang bulan ini', 'route' => 'admin.delivery.index', 'params' => ['status' => Delivery::STATUS_SHIPPED]],
            ['key' => 'tk', 'label' => 'Ticketing', 'value' => $tkSubmitted, 'unit' => 'tiket menunggu diterima',
             'foot' => $tkMonth . ' tiket masuk bulan ini', 'route' => 'admin.tickets.index', 'params' => ['status' => 'submitted']],
        ];

        $worklist = collect([
            ['module' => 'PB', 'label' => 'PB General menunggu approval', 'value' => $pbgStatus['in_approval']->count, 'route' => 'admin.permintaan-barang.general', 'params' => ['status' => PbGeneral::STATUS_IN_APPROVAL], 'variant' => 'warning'],
            ['module' => 'PB', 'label' => 'PB Warehouse menunggu approval', 'value' => $pbwStatus['menunggu']->count, 'route' => 'admin.permintaan-barang.warehouse', 'params' => ['status' => PbWarehouse::STATUS_MENUNGGU], 'variant' => 'warning'],
            ['module' => 'PO', 'label' => 'PO draft belum dirilis ke supplier', 'value' => $poDraft, 'route' => 'admin.purchase-orders.index', 'params' => ['tab' => 'draft'], 'variant' => 'warning'],
            ['module' => 'SJ', 'label' => 'Surat jalan belum diterima gudang', 'value' => $sjShipped, 'route' => 'admin.delivery.index', 'params' => ['status' => Delivery::STATUS_SHIPPED], 'variant' => 'brand'],
            ['module' => 'TK', 'label' => 'Tiket invoice menunggu diterima', 'value' => $tkSubmitted, 'route' => 'admin.tickets.index', 'params' => ['status' => 'submitted'], 'variant' => 'warning'],
            ['module' => 'TK', 'label' => 'Kedatangan hari ini belum diterima', 'value' => $todayArrivals->where('status', 'submitted')->count(), 'route' => 'admin.tickets.index', 'params' => ['status' => 'submitted', 'delivery_date' => today()->toDateString()], 'variant' => 'danger'],
        ]);

        // Tren 6 bulan: dokumen dibuat per modul
        $months = collect(range(5, 0))->map(fn ($i) => $now->copy()->startOfMonth()->subMonths($i));
        $from = $months->first();
        $perBulan = fn ($query, string $col) => $query->where($col, '>=', $from)
            ->selectRaw("DATE_FORMAT($col, '%Y-%m') as ym, COUNT(*) as c")->groupBy('ym')->pluck('c', 'ym');
        $pbgM = $perBulan(PbGeneral::where('status', '!=', PbGeneral::STATUS_DRAFT), 'tanggal');
        $pbwM = $perBulan(PbWarehouse::query(), 'tanggal_pengajuan');
        $poM = $perBulan(PurchaseOrder::whereNotIn('status', [PurchaseOrder::STATUS_DRAFT, PurchaseOrder::STATUS_CANCELLED]), 'po_date');
        $sjM = $perBulan(Delivery::where('status', '!=', Delivery::STATUS_CANCELLED), 'tanggal_kirim');
        $tkM = $perBulan(Ticket::whereIn('status', self::TIKET_MASUK), 'created_at');
        $trend = $months->map(function (Carbon $m) use ($pbgM, $pbwM, $poM, $sjM, $tkM) {
            $k = $m->format('Y-m');

            return (object) [
                'label' => $m->translatedFormat('M y'),
                'pb' => (int) ($pbgM[$k] ?? 0) + (int) ($pbwM[$k] ?? 0),
                'po' => (int) ($poM[$k] ?? 0),
                'sj' => (int) ($sjM[$k] ?? 0),
                'tk' => (int) ($tkM[$k] ?? 0),
            ];
        });
        $trendMax = max($trend->max(fn ($t) => max($t->pb, $t->po, $t->sj, $t->tk)), 1);

        $recent = $this->aktivitasTerbaru();

        return view('livewire.admin.admin-dashboard', [
            'modules' => $modules,
            'worklist' => $worklist,
            'pbgStatus' => collect($pbgStatus)->values(),
            'pbwStatus' => collect($pbwStatus)->values(),
            'poTahap' => $poTahap->values(),
            'poValueMonth' => $poValueMonth,
            'sjStatus' => collect($sjStatus)->values(),
            'sjToday' => $sjToday,
            'tkStatus' => $tkStatus->values(),
            'tkRate' => $tkRate,
            'trend' => $trend,
            'trendMax' => $trendMax,
            'recent' => $recent,
            'todayArrivals' => $todayArrivals,
            'spend' => $this->spending(),
        ]);
    }

    /** Jumlah dokumen per status sesuai urutan label model. */
    private function hitungStatus($query, array $labels, array $badges): array
    {
        $counts = $query->selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status');

        return collect($labels)->map(fn ($label, $key) => (object) [
            'key' => $key,
            'label' => $label,
            'count' => (int) ($counts[$key] ?? 0),
            'variant' => $badges[$key] ?? 'default',
        ])->all();
    }

    /** 10 dokumen terbaru dari semua modul, diurutkan waktu dibuat. */
    private function aktivitasTerbaru(): Collection
    {
        $n = 10;
        $route = fn (string $name, $param) => \Route::has($name) ? route($name, $param) : null;

        return collect()
            ->concat(PbGeneral::with('department')->latest('id')->limit($n)->get()->map(fn ($d) => (object) [
                'module' => 'PB General', 'nomor' => $d->nomor, 'pihak' => $d->department?->name,
                'at' => $d->created_at, 'status' => PbGeneral::STATUS_LABEL[$d->status] ?? $d->status,
                'variant' => PbGeneral::STATUS_BADGE[$d->status] ?? 'default',
                'url' => $route('admin.permintaan-barang.general.show', $d),
            ]))
            ->concat(PbWarehouse::latest('id')->limit($n)->get()->map(fn ($d) => (object) [
                'module' => 'PB Warehouse', 'nomor' => $d->nomor_pb, 'pihak' => $d->departemen,
                'at' => $d->created_at, 'status' => PbWarehouse::STATUS_LABEL[$d->status] ?? $d->status,
                'variant' => PbWarehouse::STATUS_BADGE[$d->status] ?? 'default',
                'url' => $route('admin.permintaan-barang.warehouse.show', $d),
            ]))
            ->concat(PurchaseOrder::with('supplier.company')->latest('id')->limit($n)->get()->map(fn ($d) => (object) [
                'module' => 'Purchase Order', 'nomor' => $d->po_number, 'pihak' => $d->supplier?->company?->name ?? $d->supplier?->name,
                'at' => $d->created_at, 'status' => ucfirst($d->status),
                'variant' => match ($d->status) { 'open' => 'brand', 'invoiced' => 'warning', 'closed' => 'success', 'cancelled' => 'danger', default => 'default' },
                'url' => $route('admin.purchase-orders.show', $d),
            ]))
            ->concat(Delivery::latest('id')->limit($n)->get()->map(fn ($d) => (object) [
                'module' => 'Surat Jalan', 'nomor' => $d->nomor_sj, 'pihak' => $d->namaSupplier(),
                'at' => $d->created_at, 'status' => Delivery::STATUS_LABEL[$d->status] ?? $d->status,
                'variant' => Delivery::STATUS_BADGE[$d->status] ?? 'default',
                'url' => $route('admin.delivery.index', ['search' => $d->nomor_sj]),
            ]))
            ->concat(Ticket::with('company')->whereIn('status', self::TIKET_MASUK)->latest('id')->limit($n)->get()->map(fn ($d) => (object) [
                'module' => 'Tiket Invoice', 'nomor' => $d->ticket_number, 'pihak' => $d->company?->name,
                'at' => $d->created_at, 'status' => $d->status === 'received' ? 'Diterima' : 'Menunggu',
                'variant' => $d->status === 'received' ? 'brand' : 'warning',
                'url' => $route('admin.tickets.show', $d),
            ]))
            ->filter(fn ($r) => $r->at)
            ->sortByDesc('at')
            ->take($n)
            ->values();
    }
}
