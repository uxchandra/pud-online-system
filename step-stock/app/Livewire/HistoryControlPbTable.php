<?php

namespace App\Livewire;

use App\Models\PbIn;
use App\Models\PbSupplierPo;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class HistoryControlPbTable extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    private const SORTABLE = [
        'tanggal' => 'p.tanggal_pengajuan',
        'no_pb'   => 'p.nomor_pb',
        'close'   => 'p.closed_at',
        'item'    => 'jumlah_item',
    ];

    public $search = '';
    public $perPage = 10;
    public $sortField = 'tanggal';
    public $sortDir = 'desc';

    public $detailId = null;

    public function updated($property)
    {
        if (in_array($property, ['search', 'perPage'])) {
            $this->resetPage();
        }
    }

    public function sortBy($field)
    {
        if (!isset(self::SORTABLE[$field])) {
            return;
        }
        $this->sortDir = $this->sortField === $field && $this->sortDir === 'asc' ? 'desc' : 'asc';
        $this->sortField = $field;
        $this->resetPage();
    }

    public function showDetail($id)
    {
        $this->detailId = $id;
    }

    // Item PB yang di-approve dikelompokkan per supplier
    private function detailPb($id): ?array
    {
        $pb = PbIn::with(['details' => fn ($q) => $q->where('status', 'approved')->with('barang.supplier')])
            ->where('status', 'approved')
            ->find($id);
        if (!$pb) {
            return null;
        }

        $poSupplier = PbSupplierPo::where('pb_in_id', $pb->id)->pluck('no_po', 'supplier_id');

        $grup = $pb->details->groupBy(fn ($d) => $d->barang?->supplier?->id ?? 0)
            ->map(function ($items, $supplierId) use ($poSupplier) {
                // No PO kini disimpan per item; data lama memakai pb_supplier_po
                $noPo = $items->pluck('no_po')->filter()->unique()->join(', ') ?: ($poSupplier[$supplierId] ?? null);
                return [
                    'supplier' => $items->first()->barang?->supplier?->nama ?? 'Tanpa Supplier',
                    'no_po'    => $noPo,
                    'items'    => $items,
                ];
            })->values();

        return ['pb' => $pb, 'grup' => $grup];
    }

    public function render()
    {
        $query = DB::table('pb_in as p')
            ->where('p.status', 'approved')
            ->where('p.status_control', 'closed')
            ->leftJoin('pb_detail as pd', fn ($j) => $j->on('pd.pb_in_id', '=', 'p.id')->where('pd.status', 'approved'))
            ->select([
                'p.id', 'p.nomor_pb', 'p.tanggal_pengajuan', 'p.closed_at', 'p.status_control',
                DB::raw('COUNT(DISTINCT pd.id) as jumlah_item'),
            ])
            ->groupBy('p.id', 'p.nomor_pb', 'p.tanggal_pengajuan', 'p.closed_at', 'p.status_control');

        $search = trim($this->search);
        if ($search !== '') {
            $query->where(fn ($q) => $q->where('p.nomor_pb', 'like', "%{$search}%")->orWhere('pd.no_po', 'like', "%{$search}%"));
        }

        $query->orderBy(self::SORTABLE[$this->sortField] ?? 'p.tanggal_pengajuan', $this->sortDir === 'asc' ? 'asc' : 'desc')
            ->orderByDesc('p.id');

        $perPage = (int) $this->perPage === -1
            ? max(DB::query()->fromSub(clone $query, 't')->count(), 1)
            : (int) $this->perPage;

        return view('livewire.history-control-pb-table', [
            'rows'       => $query->paginate($perPage),
            'keterangan' => PbIn::getKeteranganControl('closed'),
            'detail'     => $this->detailId ? $this->detailPb($this->detailId) : null,
        ]);
    }
}
