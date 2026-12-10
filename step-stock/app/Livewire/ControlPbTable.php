<?php

namespace App\Livewire;

use App\Models\Barang;
use App\Models\BarangMasuk;
use App\Models\BarangMasukItem;
use App\Models\PbDetail;
use App\Models\PbIn;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;
use Livewire\WithPagination;

class ControlPbTable extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public $perPage = 25;
    public $statusFilter = '';
    public $searchNoPo = '';
    public $searchNoPb = '';
    public $searchNamaBarang = '';

    public function updating($property)
    {
        if (in_array($property, ['perPage', 'statusFilter', 'searchNoPo', 'searchNoPb', 'searchNamaBarang'])) {
            $this->resetPage();
        }
    }

    /**
     * Simpan No PO dan/atau tambahan qty diterima untuk satu baris detail PB.
     * Qty tambahan menambah stok barang dan dicatat sebagai barang masuk.
     */
    public function saveRow($pbId, $detailId, $noPo, $qtyTambah)
    {
        $noPo = trim((string) $noPo);
        $validator = Validator::make(
            ['no_po' => $noPo, 'qty_tambah' => $qtyTambah],
            ['no_po' => 'nullable|string|max:100', 'qty_tambah' => 'required|integer|min:0'],
            ['no_po.max' => 'No PO maksimal 100 karakter.', 'qty_tambah.*' => 'Qty diterima harus angka 0 atau lebih.']
        );
        if ($validator->fails()) {
            $this->dispatch('cpb-notify', icon: 'error', message: $validator->errors()->first());
            return false;
        }

        $qtyTambah = (int) $qtyTambah;
        $pb = PbIn::where('status', 'approved')->find($pbId);
        $detail = $pb ? PbDetail::where('pb_in_id', $pb->id)->where('status', 'approved')->find($detailId) : null;

        if (!$detail) {
            $this->dispatch('cpb-notify', icon: 'error', message: 'Data PB tidak ditemukan.');
            return false;
        }

        DB::transaction(function () use ($pb, $detail, $noPo, $qtyTambah) {
            if ($noPo !== '') {
                $detail->no_po = $noPo;
                $detail->save();
            }

            if ($qtyTambah > 0) {
                $detail->increment('qty_diterima', $qtyTambah);

                if ($detail->barang_id) {
                    Barang::where('id', $detail->barang_id)->increment('stok', $qtyTambah);
                }

                $barangMasuk = BarangMasuk::create([
                    'tanggal_masuk' => now()->toDateString(),
                    'user_id'       => Auth::id(),
                    'pb_in_id'      => $pb->id,
                ]);
                BarangMasukItem::create([
                    'barang_masuk_id' => $barangMasuk->id,
                    'barang_id'       => $detail->barang_id,
                    'quantity'        => $qtyTambah,
                ]);
            }

            $pb->refresh();
            $pb->updateStatusControl();
        });

        $this->dispatch('cpb-notify', icon: 'success', message: 'Data berhasil disimpan.');
        return true;
    }

    /**
     * Simpan satu No PO ke beberapa detail PB sekaligus (yang dicentang).
     */
    public function saveNoPo($detailIds, $noPo)
    {
        $noPo = trim((string) $noPo);
        $detailIds = array_values(array_filter(array_map('intval', (array) $detailIds)));

        if ($noPo === '' || mb_strlen($noPo) > 100 || !$detailIds) {
            $this->dispatch('cpb-notify', icon: 'error', message: 'No PO (maks. 100 karakter) dan minimal satu item wajib diisi.');
            return false;
        }

        $updated = PbDetail::whereIn('id', $detailIds)->where('status', 'approved')->update(['no_po' => $noPo]);

        $this->dispatch('cpb-notify', icon: 'success', message: 'No PO berhasil disimpan ke ' . $updated . ' item.');
        return true;
    }

    public function render()
    {
        $query = DB::table('pb_detail as pd')
            ->join('pb_in as p', 'p.id', '=', 'pd.pb_in_id')
            ->leftJoin('barangs as b', 'b.id', '=', 'pd.barang_id')
            ->where('p.status', 'approved')
            ->where('pd.status', 'approved')
            ->select([
                'p.id as pb_id',
                'p.nomor_pb',
                'pd.id as detail_id',
                'pd.no_po',
                'b.nama_barang',
                'b.uom',
                'pd.jumlah as qty_order',
                'pd.qty_diterima',
                DB::raw('GREATEST(0, CAST(COALESCE(pd.jumlah, 0) AS SIGNED) - CAST(COALESCE(pd.qty_diterima, 0) AS SIGNED)) as balance'),
                DB::raw("CASE
                    WHEN COALESCE(pd.qty_diterima, 0) <= 0 THEN 'open'
                    WHEN COALESCE(pd.qty_diterima, 0) >= COALESCE(pd.jumlah, 0) THEN 'closed'
                    ELSE 'partial'
                END as item_status"),
            ]);

        // Filter status per item; tanpa filter: semua item dari PB yang belum closed
        match ($this->statusFilter) {
            'open'    => $query->whereRaw('COALESCE(pd.qty_diterima, 0) <= 0'),
            'partial' => $query->whereRaw('COALESCE(pd.qty_diterima, 0) > 0')->whereRaw('COALESCE(pd.qty_diterima, 0) < COALESCE(pd.jumlah, 0)'),
            'closed'  => $query->whereRaw('COALESCE(pd.qty_diterima, 0) >= COALESCE(pd.jumlah, 0)'),
            default   => $query->where(fn ($q) => $q->where('p.status_control', '!=', 'closed')->orWhereNull('p.status_control')),
        };

        $query->when($this->searchNoPo !== '', fn ($q) => $q->where('pd.no_po', 'like', "%{$this->searchNoPo}%"))
            ->when($this->searchNoPb !== '', fn ($q) => $q->where('p.nomor_pb', 'like', "%{$this->searchNoPb}%"))
            ->when($this->searchNamaBarang !== '', fn ($q) => $q->where('b.nama_barang', 'like', "%{$this->searchNamaBarang}%"));

        // PB terbaru dulu, detail dalam satu PB tetap berdekatan
        $query->orderByDesc('p.created_at')->orderByDesc('p.id')->orderBy('pd.id');

        // -1 = tampilkan semua
        $rows = $query->paginate((int) $this->perPage === -1 ? max((clone $query)->count(), 1) : (int) $this->perPage);

        return view('livewire.control-pb-table', ['rows' => $rows]);
    }
}
