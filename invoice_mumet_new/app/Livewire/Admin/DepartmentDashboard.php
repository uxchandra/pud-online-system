<?php

namespace App\Livewire\Admin;

use App\Models\GeneralDelivery;
use App\Models\GeneralDeliveryItem;
use App\Models\PbGeneral;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use Livewire\Component;

/**
 * Dashboard untuk user department (role tanpa izin dashboard.overview, mis. staff & admin_dept):
 * hanya data PB → PO → penerimaan barang milik department user.
 */
class DepartmentDashboard extends Component
{
    public function render()
    {
        $user = auth()->user();
        $deptId = $user->department_id ?? 0;
        $role = $user->role;

        $pb = fn () => PbGeneral::where('department_id', $deptId);
        $po = fn () => PurchaseOrder::general()->whereHas('pbGeneral', fn ($q) => $q->where('department_id', $deptId));
        $sj = fn () => GeneralDelivery::whereHas('purchaseOrder.pbGeneral', fn ($q) => $q->where('department_id', $deptId));

        $pbStatus = $pb()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $sjMenunggu = $sj()->where('status', GeneralDelivery::STATUS_SHIPPED)->count();

        // PB approved yang barangnya belum dibuatkan PO seluruhnya
        $pbApproved = $pb()->where('status', PbGeneral::STATUS_APPROVED)->with('items')->get();
        $pbBelumPo = $pbApproved->filter(fn ($p) => $p->items->contains(fn ($item) => PurchaseOrderItem::sisaPb($item) > 0))->count();

        $kartu = [
            ['label' => 'PB Dalam Approval', 'nilai' => (int) ($pbStatus[PbGeneral::STATUS_IN_APPROVAL] ?? 0), 'ket' => 'menunggu persetujuan',
             'url' => route('admin.permintaan-barang.general'), 'warna' => 'border-t-sky-500'],
            ['label' => 'PB Menunggu PO', 'nilai' => $pbBelumPo, 'ket' => 'approved, diproses purchasing',
             'url' => route('admin.permintaan-barang.general'), 'warna' => 'border-t-[#364e4c]'],
            ['label' => 'PO Berjalan', 'nilai' => $po()->whereIn('status', PurchaseOrder::STATUS_BISA_DITAGIH)->count(), 'ket' => 'sudah dirilis ke supplier',
             'url' => $role->hasMenuAccess('admin_po_list') ? route('admin.purchase-orders.index') : null, 'warna' => 'border-t-amber-500'],
            ['label' => 'Barang Datang', 'nilai' => $sjMenunggu, 'ket' => 'surat jalan menunggu konfirmasi',
             'url' => $role->hasMenuAccess('admin_penerimaan') ? route('admin.penerimaan.index') : null, 'warna' => 'border-t-emerald-500'],
        ];

        // Perlu tindakan
        $tindakan = collect();
        if ($sjMenunggu && $role->hasMenuAccess('admin_penerimaan')) {
            $tindakan->push(['judul' => "{$sjMenunggu} surat jalan menunggu konfirmasi penerimaan", 'url' => route('admin.penerimaan.index'), 'warna' => 'bg-emerald-500']);
        }
        $dikembalikan = $pb()->where('status', PbGeneral::STATUS_RETURNED)->count();
        if ($dikembalikan) {
            $tindakan->push(['judul' => "{$dikembalikan} PB dikembalikan approver, perlu direvisi", 'url' => route('admin.permintaan-barang.general'), 'warna' => 'bg-red-500']);
        }
        $draft = $pb()->where('status', PbGeneral::STATUS_DRAFT)->where('created_by', $user->id)->count();
        if ($draft) {
            $tindakan->push(['judul' => "{$draft} PB draft Anda belum diajukan", 'url' => route('admin.permintaan-barang.general'), 'warna' => 'bg-slate-400']);
        }

        // Pelacakan PB terbaru: qty diminta → dipesan (PO) → diterima
        $pbTerbaru = $pb()->whereIn('status', [PbGeneral::STATUS_IN_APPROVAL, PbGeneral::STATUS_APPROVED, PbGeneral::STATUS_RETURNED])
            ->with('items', 'purchaseOrders.items.deliveryItems.delivery')
            ->orderByDesc('tanggal')->orderByDesc('id')
            ->limit(8)->get()
            ->map(function (PbGeneral $p) {
                $poAktif = $p->purchaseOrders->where('status', '!=', PurchaseOrder::STATUS_CANCELLED);
                $itemPo = $poAktif->flatMap->items;
                $diminta = (float) $p->items->sum('qty');

                return [
                    'pb'       => $p,
                    'jumlahPo' => $poAktif->whereNotIn('status', [PurchaseOrder::STATUS_DRAFT])->count(),
                    'diminta'  => $diminta,
                    'dipesan'  => (float) $itemPo->sum('qty'),
                    'diterima' => (float) $itemPo->sum(fn (PurchaseOrderItem $i) => $i->qtyDiterima()),
                    'persen'   => $diminta > 0 ? min(100, round($itemPo->sum(fn (PurchaseOrderItem $i) => $i->qtyDiterima()) / $diminta * 100)) : 0,
                ];
            });

        $penerimaanTerbaru = $sj()->whereIn('status', [GeneralDelivery::STATUS_RECEIVED, GeneralDelivery::STATUS_PARTIAL, GeneralDelivery::STATUS_REJECTED])
            ->with('supplier.company', 'purchaseOrder:id,po_number', 'penerima:id,name')
            ->orderByDesc('tanggal_terima')->limit(6)->get();

        $barangBulanIni = GeneralDeliveryItem::whereHas('delivery', fn ($q) => $q
                ->whereIn('status', [GeneralDelivery::STATUS_RECEIVED, GeneralDelivery::STATUS_PARTIAL])
                ->where('tanggal_terima', '>=', now()->startOfMonth())
                ->whereHas('purchaseOrder.pbGeneral', fn ($q) => $q->where('department_id', $deptId)))
            ->count();

        return view('livewire.admin.department-dashboard', [
            'adaDepartment'     => (bool) $user->department_id,
            'kartu'             => $kartu,
            'tindakan'          => $tindakan,
            'pbTerbaru'         => $pbTerbaru,
            'penerimaanTerbaru' => $penerimaanTerbaru,
            'pbStatus'          => $pbStatus,
            'barangBulanIni'    => $barangBulanIni,
        ]);
    }
}
