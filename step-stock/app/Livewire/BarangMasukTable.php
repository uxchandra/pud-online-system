<?php

namespace App\Livewire;

use App\Livewire\Concerns\CariTanggal;
use App\Models\Barang;
use App\Models\BarangMasuk;
use App\Models\BarangMasukItem;
use App\Models\PbIn;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Activitylog\Models\Activity;

class BarangMasukTable extends Component
{
    use WithPagination, CariTanggal;

    protected $paginationTheme = 'bootstrap';

    public $search = '';
    public $perPage = 10;

    // Modal detail transaksi per tanggal (Y-m-d)
    public $detailDate = null;

    // Modal edit transaksi: [{id, barang_id, quantity}]
    public $editId = null;
    public $editItems = [];
    // Naik tiap modal edit dibuka, supaya baris (dan Select2-nya) selalu dibuat ulang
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
            ->map(fn ($b) => ['id' => $b->id, 'text' => "{$b->kode} - {$b->nama_barang}", 'uom' => $b->uom])
            ->all();
    }

    public function openEdit($id)
    {
        $transaksi = BarangMasuk::with('items')->findOrFail($id);

        $this->editId = $transaksi->id;
        $this->editNonce++;
        $this->editItems = $transaksi->items
            ->map(fn ($item) => ['id' => $item->id, 'barang_id' => $item->barang_id, 'quantity' => $item->quantity])
            ->all();
    }

    /**
     * Simpan perubahan barang/qty tiap item transaksi dan sesuaikan stok.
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
            $this->dispatch('bm-notify', icon: 'warning', title: 'Periksa Data', message: 'Pastikan semua barang dipilih dan qty minimal 1.');
            return;
        }

        $transaksi = BarangMasuk::findOrFail($this->editId);
        $itemIds = $transaksi->items()->pluck('id')->all();

        DB::transaction(function () use ($transaksi, $itemIds) {
            $changeDetails = [];
            $selisih = []; // [barang_id => perubahan qty], untuk transaksi yang berasal dari PB

            Barang::withoutActivityLogging(function () use ($itemIds, &$changeDetails, &$selisih) {
                foreach ($this->editItems as $itemData) {
                    // Hanya item milik transaksi ini
                    if (!in_array((int) $itemData['id'], $itemIds, true)) {
                        continue;
                    }

                    $item = BarangMasukItem::findOrFail($itemData['id']);
                    $oldBarangId = $item->barang_id;
                    $oldQuantity = $item->quantity;
                    $newBarangId = (int) $itemData['barang_id'];
                    $newQuantity = (int) $itemData['quantity'];

                    if ($oldBarangId === $newBarangId && $oldQuantity === $newQuantity) {
                        continue;
                    }

                    $oldBarang = Barang::findOrFail($oldBarangId);
                    $newBarang = Barang::findOrFail($newBarangId);
                    $changeDetail = [
                        'type' => 'modified',
                        'old'  => ['kode' => $oldBarang->kode, 'nama_barang' => $oldBarang->nama_barang, 'quantity' => $oldQuantity],
                        'new'  => ['kode' => $newBarang->kode, 'nama_barang' => $newBarang->nama_barang, 'quantity' => $newQuantity],
                    ];

                    if ($oldBarangId !== $newBarangId) {
                        // Barang diganti: kembalikan stok barang lama, tambah stok barang baru
                        $oldStokBefore = $oldBarang->stok;
                        $newStokBefore = $newBarang->stok;
                        $oldBarang->decrement('stok', $oldQuantity);
                        $newBarang->increment('stok', $newQuantity);
                        $item->update(['barang_id' => $newBarangId, 'quantity' => $newQuantity]);
                        $selisih[$oldBarangId] = ($selisih[$oldBarangId] ?? 0) - $oldQuantity;
                        $selisih[$newBarangId] = ($selisih[$newBarangId] ?? 0) + $newQuantity;

                        $changeDetail['stock_changes'] = [
                            'old_barang' => ['before' => $oldStokBefore, 'after' => $oldStokBefore - $oldQuantity, 'change' => -$oldQuantity],
                            'new_barang' => ['before' => $newStokBefore, 'after' => $newStokBefore + $newQuantity, 'change' => +$newQuantity],
                        ];
                    } else {
                        $difference = $newQuantity - $oldQuantity;
                        $stokBefore = $oldBarang->stok;
                        $item->update(['quantity' => $newQuantity]);
                        $oldBarang->increment('stok', $difference);
                        $selisih[$oldBarangId] = ($selisih[$oldBarangId] ?? 0) + $difference;

                        $changeDetail['stock_changes'] = ['before' => $stokBefore, 'after' => $stokBefore + $difference, 'change' => $difference];
                    }

                    $changeDetails[] = $changeDetail;
                }
            });

            // Barang masuk dari Control PB / Penerimaan PB: qty diterima & status PB ikut disesuaikan
            PbIn::sesuaikanDiterima($transaksi->pb_in_id, $selisih, $transaksi->nomor_surat_jalan);

            if ($changeDetails) {
                activity()
                    ->performedOn($transaksi)
                    ->withProperties(['changes' => $changeDetails, 'change_count' => count($changeDetails), 'action_type' => 'update'])
                    ->tap(fn (Activity $a) => $a->event_type = 'barang-masuk')
                    ->log('Mengubah data barang masuk tanggal ' . date('d/m/Y', strtotime($transaksi->tanggal_masuk)));
            }
        });

        $this->reset('editId', 'editItems');
        $this->dispatch('bm-modal', modal: 'edit', action: 'hide');
        $this->dispatch('bm-notify', icon: 'success', title: 'Berhasil', message: 'Transaksi berhasil diupdate');
    }

    /**
     * Hapus satu item transaksi langsung dari database dan kembalikan stoknya.
     */
    public function deleteItem($itemId)
    {
        $item = BarangMasukItem::find($itemId);

        if (!$item || $item->barang_masuk_id !== (int) $this->editId) {
            $this->dispatch('bm-notify', icon: 'error', title: 'Gagal', message: 'Item tidak ditemukan.');
            return;
        }

        $transaksi = BarangMasuk::findOrFail($item->barang_masuk_id);
        $barang = Barang::findOrFail($item->barang_id);
        $quantity = $item->quantity;

        DB::transaction(function () use ($item, $transaksi, $barang, $quantity) {
            $deletedItemDetail = [
                'kode'        => $barang->kode,
                'nama_barang' => $barang->nama_barang,
                'quantity'    => $quantity,
                'stok'        => ['before' => $barang->stok, 'after' => $barang->stok - $quantity, 'change' => -$quantity],
            ];

            $item->delete();
            Barang::withoutActivityLogging(fn () => $barang->decrement('stok', $quantity));

            // Barang masuk dari PB: kurangi qty diterima, status PB dihitung ulang
            $pb = PbIn::sesuaikanDiterima($transaksi->pb_in_id, [$barang->id => -$quantity], $transaksi->nomor_surat_jalan);
            if ($pb) {
                $deletedItemDetail['pb'] = ['nomor_pb' => $pb->nomor_pb, 'status_control' => $pb->status_control];
            }

            activity()
                ->performedOn($transaksi)
                ->withProperties(['deleted_item' => $deletedItemDetail, 'action_type' => 'delete'])
                ->tap(fn (Activity $a) => $a->event_type = 'barang-masuk')
                ->log('Menghapus data barang masuk tanggal ' . date('d/m/Y', strtotime($transaksi->tanggal_masuk)));

            // Transaksi tanpa item tidak perlu disimpan
            if (!$transaksi->items()->exists()) {
                $transaksi->delete();
            }
        });

        // Perubahan qty/barang yang belum disimpan di baris lain tetap dipertahankan
        $this->editItems = array_values(array_filter($this->editItems, fn ($i) => (int) $i['id'] !== (int) $itemId));
        if (!$this->editItems) {
            $this->reset('editId', 'editItems');
            $this->dispatch('bm-modal', modal: 'edit', action: 'hide');
        }

        $pesan = 'Item berhasil dihapus';
        if ($transaksi->pb_in_id && ($pb = PbIn::find($transaksi->pb_in_id))) {
            $pesan .= '. Status PB ' . $pb->nomor_pb . ' sekarang: ' . $pb->status_control;
        }
        $this->dispatch('bm-notify', icon: 'success', title: 'Berhasil', message: $pesan);
    }

    /**
     * Pencarian tanggal: "2024", "Mei", "Mei 2024", "12 Mei", "12 Mei 2024", atau potongan "2024-05-12".
     */
    private function applyDateSearch($query, string $search): void
    {
        $query->where(fn ($q) => $this->kondisiTanggal($q, 'barang_masuks.tanggal_masuk', $search));
    }

    public function render()
    {
        $query = BarangMasuk::query()
            ->join('users', 'barang_masuks.user_id', '=', 'users.id')
            ->leftJoin('barang_masuk_items', 'barang_masuks.id', '=', 'barang_masuk_items.barang_masuk_id');

        if (trim($this->search) !== '') {
            $this->applyDateSearch($query, trim($this->search));
        }

        $dateGroups = $query->select(
            DB::raw('DATE(barang_masuks.tanggal_masuk) as date_group'),
            DB::raw('COUNT(DISTINCT barang_masuks.id) as transaction_count'),
            DB::raw('COUNT(DISTINCT barang_masuk_items.barang_id) as total_items_count'),
            DB::raw('COALESCE(SUM(barang_masuk_items.quantity), 0) as total_quantity'),
            DB::raw('GROUP_CONCAT(DISTINCT users.name SEPARATOR ", ") as user_names'),
            DB::raw('MIN(TIME(barang_masuks.created_at)) as first_time'),
            DB::raw('MAX(TIME(barang_masuks.created_at)) as last_time')
        )
            ->groupBy('date_group')
            ->orderBy('date_group', 'desc')
            ->paginate($this->perPage);

        $transaksiTanggal = $this->detailDate
            ? BarangMasuk::with(['items.barang.supplier:id,nama', 'user:id,name'])
                ->whereDate('tanggal_masuk', $this->detailDate)
                ->orderBy('created_at', 'desc')
                ->get()
            : collect();

        $editTransaksi = $this->editId ? BarangMasuk::with('user:id,name')->find($this->editId) : null;

        return view('livewire.barang-masuk-table', [
            'dateGroups'       => $dateGroups,
            'transaksiTanggal' => $transaksiTanggal,
            'editTransaksi'    => $editTransaksi,
            'editBarangs'      => $editTransaksi
                ? Barang::with('supplier:id,nama')->whereIn('id', array_column($this->editItems, 'barang_id'))->get(['id', 'kode', 'nama_barang', 'uom', 'supplier_id'])->keyBy('id')
                : collect(),
            'isScanner'        => Auth::user()->role->role === 'admin scanner',
        ]);
    }
}
