<?php

namespace App\Livewire;

use App\Livewire\Concerns\CariTanggal;
use App\Models\Barang;
use App\Models\BarangMasuk;
use App\Models\BarangMasukItem;
use App\Models\PbDetail;
use App\Models\PbIn;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Activitylog\Models\Activity;

class PenerimaanPbTable extends Component
{
    use WithPagination, CariTanggal;

    protected $paginationTheme = 'bootstrap';

    public $search = '';
    public $perPage = 10;

    // Modal detail penerimaan per tanggal (Y-m-d)
    public $detailDate = null;

    // Modal edit: [{id, barang_id, quantity}]
    public $editId = null;
    public $editItems = [];
    // Naik tiap modal dibuka, supaya baris (dan Select2-nya) selalu dibuat ulang
    public $editNonce = 0;

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingPerPage()
    {
        $this->resetPage();
    }

    public function showDate($date)
    {
        $this->detailDate = $date;
    }

    /**
     * Daftar semua barang untuk dropdown Select2, diambil sekali lalu di-cache di browser.
     */
    public function barangOptions()
    {
        return Barang::orderBy('nama_barang')->get(['id', 'kode', 'nama_barang', 'uom'])
            ->map(fn ($b) => ['id' => $b->id, 'text' => "[{$b->kode}] {$b->nama_barang} ({$b->uom})", 'uom' => $b->uom])
            ->all();
    }

    public function openEdit($id)
    {
        $this->resetValidation();
        $bm = BarangMasuk::with('items')->findOrFail($id);

        $this->editId = $bm->id;
        $this->editNonce++;
        $this->editItems = $bm->items
            ->map(fn ($item) => ['id' => $item->id, 'barang_id' => $item->barang_id, 'quantity' => $item->quantity])
            ->all();
    }

    /**
     * Simpan perubahan barang/qty tiap item penerimaan dan sesuaikan stok.
     */
    public function saveEdit()
    {
        $validator = Validator::make(['items' => $this->editItems], [
            'items'             => 'required|array|min:1',
            'items.*.id'        => 'required|exists:barang_masuk_items,id',
            'items.*.barang_id' => 'required|exists:barangs,id',
            'items.*.quantity'  => 'required|integer|min:1',
        ]);
        if ($validator->fails()) {
            $this->dispatch('penerimaan-notify', icon: 'warning', title: 'Periksa Data', message: 'Pastikan semua barang dipilih dan qty minimal 1.');
            return;
        }

        $bm = BarangMasuk::findOrFail($this->editId);
        $itemIds = $bm->items()->pluck('id')->all();

        DB::transaction(function () use ($bm, $itemIds) {
            $changeDetails = [];
            $selisih = []; // [barang_id => perubahan qty] untuk qty diterima PB

            Barang::withoutActivityLogging(function () use ($itemIds, &$changeDetails, &$selisih) {
                foreach ($this->editItems as $itemData) {
                    // Hanya item milik penerimaan ini
                    if (!in_array((int) $itemData['id'], $itemIds, true)) {
                        continue;
                    }

                    $item = BarangMasukItem::findOrFail($itemData['id']);
                    $oldBarangId = $item->barang_id;
                    $oldQuantity = $item->quantity;
                    $newBarangId = (int) $itemData['barang_id'];
                    $newQuantity = (int) $itemData['quantity'];

                    if ($oldBarangId !== $newBarangId) {
                        // Barang diganti: kembalikan stok barang lama, tambah stok barang baru
                        $oldBarang = Barang::findOrFail($oldBarangId);
                        $newBarang = Barang::findOrFail($newBarangId);
                        $oldStokBefore = $oldBarang->stok;
                        $newStokBefore = $newBarang->stok;

                        $oldBarang->decrement('stok', $oldQuantity);
                        $newBarang->increment('stok', $newQuantity);
                        $item->update(['barang_id' => $newBarangId, 'quantity' => $newQuantity]);
                        $selisih[$oldBarangId] = ($selisih[$oldBarangId] ?? 0) - $oldQuantity;
                        $selisih[$newBarangId] = ($selisih[$newBarangId] ?? 0) + $newQuantity;

                        $changeDetails[] = [
                            'type' => 'ganti_barang',
                            'old'  => ['nama_barang' => $oldBarang->nama_barang, 'qty' => $oldQuantity, 'stok_before' => $oldStokBefore, 'stok_after' => $oldStokBefore - $oldQuantity],
                            'new'  => ['nama_barang' => $newBarang->nama_barang, 'qty' => $newQuantity, 'stok_before' => $newStokBefore, 'stok_after' => $newStokBefore + $newQuantity],
                        ];
                    } elseif ($newQuantity !== $oldQuantity) {
                        $difference = $newQuantity - $oldQuantity;
                        $item->update(['quantity' => $newQuantity]);
                        $selisih[$oldBarangId] = ($selisih[$oldBarangId] ?? 0) + $difference;

                        $barang = Barang::findOrFail($oldBarangId);
                        $stokBefore = $barang->stok;
                        $barang->increment('stok', $difference);

                        $changeDetails[] = [
                            'type'        => 'ubah_qty',
                            'nama_barang' => $barang->nama_barang,
                            'qty_old'     => $oldQuantity,
                            'qty_new'     => $newQuantity,
                            'stok_before' => $stokBefore,
                            'stok_after'  => $stokBefore + $difference,
                        ];
                    }
                }
            });

            $pb = PbIn::sesuaikanDiterima($bm->pb_in_id, $selisih, $bm->nomor_surat_jalan);

            if ($changeDetails) {
                activity()
                    ->performedOn($bm)
                    ->withProperties(['changes' => $changeDetails, 'action_type' => 'update'])
                    ->tap(fn (Activity $a) => $a->event_type = $bm->pb_in_id ? 'penerimaan-pb' : 'barang-masuk')
                    ->log($pb ? 'Mengubah penerimaan PB ' . $pb->nomor_pb : 'Mengubah data barang masuk tanggal ' . date('d/m/Y', strtotime($bm->tanggal_masuk)));
            }
        });

        $this->reset('editId', 'editItems');
        $this->dispatch('penerimaan-modal', modal: 'edit', action: 'hide');
        $this->dispatch('penerimaan-notify', icon: 'success', title: 'Berhasil', message: 'Transaksi berhasil diperbarui');
    }

    /**
     * Hapus satu item penerimaan: stok dikurangi, qty diterima PB dikurangi, status PB dihitung ulang.
     * Bila itu item terakhir, penerimaannya ikut dihapus.
     */
    public function deleteItem($itemId)
    {
        $item = BarangMasukItem::find($itemId);
        $bm = $item ? BarangMasuk::find($item->barang_masuk_id) : null;

        if (!$bm || $bm->id !== (int) $this->editId) {
            $this->dispatch('penerimaan-notify', icon: 'error', title: 'Gagal', message: 'Item tidak ditemukan.');
            return;
        }

        if (BarangMasukItem::where('barang_masuk_id', $bm->id)->count() <= 1) {
            $this->hapusPenerimaan($bm->id);
            return;
        }

        DB::transaction(function () use ($item, $bm) {
            $quantity = $item->quantity;
            $barang = Barang::findOrFail($item->barang_id);

            Barang::withoutActivityLogging(fn () => $barang->decrement('stok', $quantity));
            $item->delete();

            $pb = PbIn::sesuaikanDiterima($bm->pb_in_id, [$barang->id => -$quantity], $bm->nomor_surat_jalan);

            activity()
                ->performedOn($bm)
                ->withProperties([
                    'deleted_item' => ['nama_barang' => $barang->nama_barang, 'qty' => $quantity],
                    'action_type'  => 'delete_item',
                ])
                ->tap(fn (Activity $a) => $a->event_type = $bm->pb_in_id ? 'penerimaan-pb' : 'barang-masuk')
                ->log($pb ? 'Menghapus item dari penerimaan PB ' . $pb->nomor_pb : 'Menghapus data barang masuk tanggal ' . date('d/m/Y', strtotime($bm->tanggal_masuk)));
        });

        // Perubahan qty/barang yang belum disimpan di baris lain tetap dipertahankan
        $this->editItems = array_values(array_filter($this->editItems, fn ($i) => (int) $i['id'] !== (int) $itemId));
        $this->dispatch('penerimaan-notify', icon: 'success', title: 'Berhasil', message: 'Item berhasil dihapus');
    }

    /**
     * Batalkan satu penerimaan PB (mis. salah input): semua itemnya dihapus, stok dikurangi,
     * qty diterima PB dikurangi, dan status PB kembali open/partial.
     */
    public function hapusPenerimaan($id)
    {
        $bm = BarangMasuk::with('items')->find($id);

        if (!$bm) {
            $this->dispatch('penerimaan-notify', icon: 'error', title: 'Gagal', message: 'Transaksi barang masuk tidak ditemukan.');
            return;
        }

        $pb = DB::transaction(function () use ($bm) {
            $selisih = [];
            $dihapus = [];

            Barang::withoutActivityLogging(function () use ($bm, &$selisih, &$dihapus) {
                foreach ($bm->items as $item) {
                    $barang = Barang::find($item->barang_id);
                    $barang?->decrement('stok', $item->quantity);
                    $selisih[$item->barang_id] = ($selisih[$item->barang_id] ?? 0) - $item->quantity;
                    $dihapus[] = ['nama_barang' => $barang->nama_barang ?? '-', 'qty' => $item->quantity];
                }
            });

            $bm->items()->delete();
            $bm->delete();

            $pb = PbIn::sesuaikanDiterima($bm->pb_in_id, $selisih, $bm->nomor_surat_jalan);

            activity()
                ->performedOn($bm)
                ->withProperties(['deleted_items' => $dihapus, 'action_type' => 'delete'])
                ->tap(fn (Activity $a) => $a->event_type = $bm->pb_in_id ? 'penerimaan-pb' : 'barang-masuk')
                ->log($pb ? 'Menghapus penerimaan PB ' . $pb->nomor_pb : 'Menghapus transaksi barang masuk tanggal ' . date('d/m/Y', strtotime($bm->tanggal_masuk)));

            return $pb;
        });

        if ((int) $this->editId === (int) $id) {
            $this->reset('editId', 'editItems');
            $this->dispatch('penerimaan-modal', modal: 'edit', action: 'hide');
        }

        $status = $pb ? ' Status PB ' . $pb->nomor_pb . ' sekarang: ' . $pb->status_control . '.' : '';
        $this->dispatch('penerimaan-notify', icon: 'success', title: 'Berhasil', message: 'Transaksi berhasil dihapus.' . $status);
    }

    /**
     * Pencarian: tanggal, No PB, No PO, atau kode / nama barang.
     * $t = nama/alias tabel barang_masuks di query.
     */
    private function terapkanCari($query, string $t): void
    {
        $search = trim($this->search);
        if ($search === '') {
            return;
        }

        $query->where(function ($q) use ($search, $t) {
            $q->whereExists(fn ($s) => $s->from('pb_in as px')->whereColumn('px.id', "$t.pb_in_id")->where('px.nomor_pb', 'like', "%{$search}%"))
                ->orWhereExists(fn ($s) => $s->from('pb_detail as pd')->whereColumn('pd.pb_in_id', "$t.pb_in_id")->where('pd.no_po', 'like', "%{$search}%"))
                ->orWhereExists(fn ($s) => $s->from('barang_masuk_items as bx')->join('barangs as bb', 'bb.id', '=', 'bx.barang_id')
                    ->whereColumn('bx.barang_masuk_id', "$t.id")
                    ->where(fn ($w) => $w->where('bb.kode', 'like', "%{$search}%")->orWhere('bb.nama_barang', 'like', "%{$search}%")));
            $this->kondisiTanggal($q, "$t.tanggal_masuk", $search);
        });
    }

    public function render()
    {
        // Semua barang masuk (dari PB maupun manual), 1 baris = 1 hari
        $query = DB::table('barang_masuks as bm')
            ->leftJoin('pb_in as p', 'bm.pb_in_id', '=', 'p.id')
            ->leftJoin('users as u', 'bm.user_id', '=', 'u.id')
            ->leftJoin('barang_masuk_items as bmi', 'bm.id', '=', 'bmi.barang_masuk_id');
        $this->terapkanCari($query, 'bm');

        $query->select(
            DB::raw('DATE(bm.tanggal_masuk) as date_group'),
            DB::raw('COUNT(DISTINCT bm.id) as penerimaan_count'),
            DB::raw('GROUP_CONCAT(DISTINCT p.nomor_pb ORDER BY p.nomor_pb SEPARATOR ", ") as nomor_pb_list'),
            DB::raw('COALESCE(SUM(bmi.quantity), 0) as total_quantity'),
            DB::raw('GROUP_CONCAT(DISTINCT u.name SEPARATOR ", ") as user_names'),
            DB::raw('MIN(TIME(bm.created_at)) as first_time'),
            DB::raw('MAX(TIME(bm.created_at)) as last_time')
        )
            ->groupBy('date_group')
            ->orderBy('date_group', 'desc');

        // -1 = tampilkan semua
        $dateGroups = $query->paginate((int) $this->perPage === -1 ? max(DB::query()->fromSub($query, 't')->count(), 1) : (int) $this->perPage);

        // Modal detail: transaksi pada tanggal itu (ikut tersaring pencarian, mis. nama barang)
        $penerimaanTanggal = collect();
        if ($this->detailDate) {
            $detail = BarangMasuk::with(['items.barang:id,kode,nama_barang,uom', 'user:id,name'])
                ->whereDate('tanggal_masuk', $this->detailDate)
                ->orderBy('created_at', 'desc');
            $this->terapkanCari($detail, 'barang_masuks');
            $penerimaanTanggal = $detail->get();
        }
        $pbTanggal = $penerimaanTanggal->isNotEmpty()
            ? PbIn::with(['details' => fn ($q) => $q->where('status', 'approved')])->whereIn('id', $penerimaanTanggal->pluck('pb_in_id')->unique())->get()->keyBy('id')
            : collect();

        $editBm = $this->editId ? BarangMasuk::find($this->editId) : null;
        $editPb = $editBm ? PbIn::with(['details' => fn ($q) => $q->where('status', 'approved')])->find($editBm->pb_in_id) : null;

        return view('livewire.penerimaan-pb-table', [
            'dateGroups'        => $dateGroups,
            'penerimaanTanggal' => $penerimaanTanggal,
            'pbTanggal'         => $pbTanggal,
            'editBm'            => $editBm,
            'editPb'      => $editPb,
            'qtyOrderMap' => $editPb ? $editPb->details->pluck('jumlah', 'barang_id') : collect(),
            'editBarangs' => $editBm ? Barang::whereIn('id', array_column($this->editItems, 'barang_id'))->get(['id', 'kode', 'nama_barang', 'uom'])->keyBy('id') : collect(),
        ]);
    }
}
