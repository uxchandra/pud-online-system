<?php

namespace App\Livewire;

use App\Models\PbDetail;
use App\Models\PbIn;
use App\Services\InvoiceSync;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class PbInTable extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public $search = '';
    public $perPage = 10;

    // Modal detail
    public $detailId = null;

    // Modal approve: id detail PB yang dicentang (yang tidak dicentang akan ditolak)
    public $approveId = null;
    public $approvedItems = [];

    // Modal pilih supplier untuk buat PO
    public $supplierPbId = null;

    /**
     * Dipanggil wire:poll: ambil persetujuan terbaru dari sistem invoice lalu tabel dirender ulang.
     */
    public function segarkan(): void
    {
        app(InvoiceSync::class)->sinkronSekarang();
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingPerPage()
    {
        $this->resetPage();
    }

    public function showDetail($id)
    {
        $this->detailId = $id;
    }

    public function openApprove($id)
    {
        $this->approveId = $id;
        // Default semua item dicentang
        $this->approvedItems = PbDetail::where('pb_in_id', $id)->pluck('id')->map(fn ($id) => (string) $id)->all();
    }

    public function approve()
    {
        $user = Auth::user();

        if ($user->role->role !== 'kepala gudang') {
            $this->dispatch('pb-notify', icon: 'error', message: 'Anda tidak memiliki izin untuk melakukan aksi ini.');
            return;
        }

        $pbIn = PbIn::with('details:id,pb_in_id')->findOrFail($this->approveId);

        if ($pbIn->status !== 'pending') {
            $this->dispatch('pb-notify', icon: 'error', message: 'Status permintaan tidak valid untuk disetujui.');
            return;
        }

        if ($pbIn->uuid) {
            $this->dispatch('pb-notify', icon: 'error', message: 'PB ini disetujui oleh Manager di sistem invoice.');
            return;
        }

        $allDetailIds = $pbIn->details->pluck('id')->all();
        // Hanya id yang memang milik PB ini
        $approvedItems = array_values(array_intersect($allDetailIds, array_map('intval', $this->approvedItems)));
        $rejectedItems = array_values(array_diff($allDetailIds, $approvedItems));
        $stamp = ['approved_at' => now(), 'approved_by' => $user->id];

        DB::transaction(function () use ($pbIn, $approvedItems, $rejectedItems, $stamp, $user) {
            if ($approvedItems) {
                PbDetail::whereIn('id', $approvedItems)->update(['status' => 'approved'] + $stamp);
            }
            if ($rejectedItems) {
                PbDetail::whereIn('id', $rejectedItems)->update(['status' => 'rejected'] + $stamp);
            }

            // PB disetujui kalau ada minimal satu item yang disetujui
            $pbIn->status = $approvedItems ? 'approved' : 'rejected';
            if ($approvedItems) {
                $pbIn->status_control = 'open'; // Belum ada yang diterima
            }
            $pbIn->approved_by = $user->id;
            $pbIn->approved_at = now();
            $pbIn->save();
        });

        if (!$approvedItems) {
            $message = 'Semua item permintaan barang (' . count($allDetailIds) . ' item) telah ditolak.';
            $icon = 'warning';
        } elseif (!$rejectedItems) {
            $message = 'Semua item permintaan barang (' . count($approvedItems) . ' item) telah disetujui.';
            $icon = 'success';
        } else {
            $message = 'Permintaan barang berhasil diproses. ' . count($approvedItems) . ' item disetujui, ' . count($rejectedItems) . ' item ditolak.';
            $icon = 'success';
        }

        $this->reset('approveId', 'approvedItems');
        $this->dispatch('pb-modal', modal: 'approve', action: 'hide');
        $this->dispatch('pb-notify', icon: $icon, message: $message);
    }

    public function openSuppliers($id)
    {
        $this->supplierPbId = $id;
    }

    /**
     * Item PB yang disetujui, dikelompokkan per supplier barangnya.
     */
    private function supplierGroups(PbIn $pbIn)
    {
        return $pbIn->details()
            ->with('barang:id,kode,nama_barang,stok,supplier_id', 'barang.supplier:id,nama')
            ->where('status', 'approved')
            ->get()
            ->groupBy(fn ($detail) => $detail->barang->supplier_id ?? 0)
            ->map(fn ($items, $supplierId) => [
                'id'    => $supplierId,
                'nama'  => $items->first()->barang->supplier->nama ?? 'Tanpa Supplier',
                'items' => $items,
            ])
            ->values();
    }

    public function render()
    {
        $user = Auth::user();

        $query = PbIn::query()
            ->with('approvedBy:id,name')
            ->leftJoin('pb_detail', 'pb_in.id', '=', 'pb_detail.pb_in_id')
            ->select('pb_in.id', 'pb_in.nomor_pb', 'pb_in.tanggal_pengajuan', 'pb_in.status',
                'pb_in.approved_by', 'pb_in.approved_at', 'pb_in.keterangan', 'pb_in.uuid', 'pb_in.sync_status', 'pb_in.sync_error')
            ->selectRaw('COUNT(DISTINCT pb_detail.barang_id) as details_count')
            ->groupBy('pb_in.id', 'pb_in.nomor_pb', 'pb_in.tanggal_pengajuan', 'pb_in.status',
                'pb_in.approved_by', 'pb_in.approved_at', 'pb_in.keterangan', 'pb_in.uuid', 'pb_in.sync_status', 'pb_in.sync_error');

        if (in_array($user->role->role, ['kepala gudang', 'admin gudang'])) {
            $query->whereIn('pb_in.status', ['pending', 'approved', 'rejected']);
        }

        if ($this->search !== '') {
            $search = $this->search;
            $query->where(function ($q) use ($search) {
                $q->where('pb_in.tanggal_pengajuan', 'like', "%{$search}%")
                    ->orWhere('pb_in.nomor_pb', 'like', "%{$search}%")
                    ->orWhere('pb_in.status', 'like', "%{$search}%")
                    ->orWhere('pb_in.keterangan', 'like', "%{$search}%");
            });
        }

        // Pending dulu, lalu approved, lalu rejected; terbaru di atas
        $pbIns = $query->orderByRaw("FIELD(pb_in.status, 'pending', 'approved', 'rejected')")
            ->orderBy('pb_in.tanggal_pengajuan', 'desc')
            ->paginate($this->perPage);

        $detailPb = $this->detailId
            ? PbIn::with(['details.barang.supplier:id,nama', 'createdBy', 'approvedBy'])->find($this->detailId)
            : null;

        $approvePb = $this->approveId
            ? PbIn::with(['details.barang:id,kode,nama_barang,uom', 'createdBy:id,name'])->find($this->approveId)
            : null;

        $supplierPb = $this->supplierPbId ? PbIn::find($this->supplierPbId) : null;

        return view('livewire.pb-in-table', [
            'pbIns'          => $pbIns,
            'detailPb'       => $detailPb,
            'approvePb'      => $approvePb,
            'supplierPb'     => $supplierPb,
            'supplierGroups' => $supplierPb ? $this->supplierGroups($supplierPb) : collect(),
            'isKepalaGudang' => $user->role->role === 'kepala gudang',
        ]);
    }
}
