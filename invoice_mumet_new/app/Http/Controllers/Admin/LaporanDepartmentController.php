<?php

namespace App\Http\Controllers\Admin;

use App\Exports\LaporanDepartmentExport;
use App\Http\Controllers\Controller;
use App\Models\PbGeneral;
use App\Models\PbGeneralItem;
use App\Models\PurchaseOrder;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Rekap Department: per barang PB General, dari diminta → dipesan (PO) → diterima department.
 * Halaman: komponen Livewire Admin\LaporanDepartment. Data department sendiri kecuali izin laporan_department.view_all.
 */
class LaporanDepartmentController extends Controller
{
    public const STATUS_BARIS = [
        'belum_po'  => 'Belum PO',
        'proses'    => 'Dalam Proses',
        'sebagian'  => 'Diterima Sebagian',
        'selesai'   => 'Selesai',
    ];

    public function export(Request $request)
    {
        $baris = self::baris($request->only(['search', 'date_from', 'date_to', 'department_id', 'status']), $request->user());

        return Excel::download(new LaporanDepartmentExport($baris), 'rekap-department-' . now()->format('Y-m-d_H-i') . '.xlsx');
    }

    /**
     * Baris rekap per item PB (hanya PB Approved). Filter: search, date_from, date_to (tanggal PB), department_id, status.
     */
    public static function baris(array $filter, User $user): Collection
    {
        $lihatSemua = $user->can('laporan_department.view_all');
        $search = trim($filter['search'] ?? '');

        $items = PbGeneralItem::query()
            ->whereHas('pb', function ($pb) use ($filter, $lihatSemua, $user) {
                $pb->where('status', PbGeneral::STATUS_APPROVED)
                    ->when(! $lihatSemua, fn ($q) => $q->where('department_id', $user->department_id ?? 0))
                    ->when($lihatSemua && ! empty($filter['department_id']), fn ($q) => $q->where('department_id', (int) $filter['department_id']))
                    ->when(! empty($filter['date_from']), fn ($q) => $q->whereDate('tanggal', '>=', $filter['date_from']))
                    ->when(! empty($filter['date_to']), fn ($q) => $q->whereDate('tanggal', '<=', $filter['date_to']));
            })
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('nama_barang', 'like', "%{$search}%")
                ->orWhere('kode_barang', 'like', "%{$search}%")
                ->orWhereHas('pb', fn ($pb) => $pb->where('nomor', 'like', "%{$search}%"))))
            ->with([
                'pb:id,nomor,tanggal,department_id', 'pb.department:id,name',
                'poItems' => fn ($q) => $q->whereHas('purchaseOrder', fn ($po) => $po->where('status', '!=', PurchaseOrder::STATUS_CANCELLED)),
                'poItems.purchaseOrder:id,po_number,po_date,status,supplier_id', 'poItems.purchaseOrder.supplier.company:id,name',
                'poItems.deliveryItems.delivery',
            ])
            ->get()
            ->sortBy([fn ($a, $b) => $b->pb->tanggal <=> $a->pb->tanggal, fn ($a, $b) => $a->pb_general_id <=> $b->pb_general_id, ['line_no', 'asc']])
            ->values();

        return $items->map(function (PbGeneralItem $item) {
            $diminta = (float) $item->qty;
            $dipesan = (float) $item->poItems->sum('qty');
            $diterima = (float) $item->poItems->sum(fn ($poItem) => $poItem->qtyDiterima());
            $pos = $item->poItems->pluck('purchaseOrder')->filter()->unique('id');

            $status = match (true) {
                $dipesan <= 0                          => 'belum_po',
                $diterima >= $diminta                  => 'selesai',
                $diterima > 0                          => 'sebagian',
                default                                => 'proses',
            };

            return (object) [
                'pb_nomor'    => $item->pb->nomor,
                'pb_tanggal'  => $item->pb->tanggal,
                'department'  => $item->pb->department?->name ?? '-',
                'kode_barang' => $item->kode_barang,
                'nama_barang' => $item->nama_barang,
                'satuan'      => $item->satuan,
                'diminta'     => $diminta,
                'dipesan'     => $dipesan,
                'diterima'    => $diterima,
                'sisa'        => max(0, round($diminta - $diterima, 2)),
                'po'          => $pos->pluck('po_number')->implode(', '),
                'supplier'    => $pos->map(fn ($po) => $po->supplier?->company?->name ?? $po->supplier?->name)->filter()->unique()->implode(', '),
                'status'      => $status,
            ];
        })->when(! empty($filter['status']), fn ($rows) => $rows->where('status', $filter['status'])->values());
    }
}
