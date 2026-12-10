<?php

namespace App\Http\Controllers;

use App\Models\PbIn;
use App\Models\PbDetail;
use App\Models\Barang;
use App\Models\BarangMasuk;
use App\Models\BarangMasukItem;
use App\Models\PbSupplierPo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ControlPbController extends Controller
{
    /**
     * Daftar PB approved beserta status control-nya.
     */
    public function index()
    {
        // Tabel, filter, simpan No PO & qty diterima ditangani komponen Livewire ControlPbTable
        return view('control-pb.index');
    }


    /**
     * AJAX: ambil data PB untuk modal edit — dikelompokkan per supplier.
     */
    public function edit($id)
    {
        $pb = PbIn::with([
            'details' => function ($q) {
                $q->where('status', 'approved')->with(['barang.supplier']);
            }
        ])->where('status', 'approved')->findOrFail($id);

        // Ambil no_po yang sudah tersimpan per supplier
        $supplierPoMap = PbSupplierPo::where('pb_in_id', $pb->id)
            ->pluck('no_po', 'supplier_id'); // [supplier_id => no_po]

        // Kelompokkan item per supplier
        $supplierGroups = [];
        foreach ($pb->details as $d) {
            $supplier = $d->barang->supplier ?? null;
            $supplierId = $supplier ? $supplier->id : 0;
            $supplierName = $supplier ? $supplier->nama : 'Tanpa Supplier';

            if (!isset($supplierGroups[$supplierId])) {
                $supplierGroups[$supplierId] = [
                    'supplier_id' => $supplierId,
                    'supplier_name' => $supplierName,
                    'no_po' => $supplierPoMap[$supplierId] ?? '',
                    'items' => [],
                ];
            }

            $supplierGroups[$supplierId]['items'][] = [
                'id' => $d->id,
                'nama_barang' => $d->barang->nama_barang ?? '-',
                'kode_barang' => $d->barang->kode ?? '-',
                'uom' => $d->barang->uom ?? '-',
                'qty_order' => $d->jumlah,
                'qty_diterima' => $d->qty_diterima ?? 0,
                'balance' => $d->balance,
            ];
        }

        return response()->json([
            'id' => $pb->id,
            'nomor_pb' => $pb->nomor_pb,
            'status_control' => $pb->status_control ?? 'open',
            'supplier_groups' => array_values($supplierGroups),
        ]);
    }

    /**
     * Simpan No PO per supplier + qty diterima, update status_control otomatis.
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'supplier_groups' => 'required|array',
            'supplier_groups.*.supplier_id' => 'required|integer',
            'supplier_groups.*.no_po' => 'nullable|string|max:100',
            'supplier_groups.*.items' => 'required|array',
            'supplier_groups.*.items.*.id' => 'required|exists:pb_detail,id',
            'supplier_groups.*.items.*.qty_diterima' => 'required|integer|min:0',
        ]);

        $pb = PbIn::where('status', 'approved')->findOrFail($id);

        DB::beginTransaction();
        try {
            // Kumpulkan semua item dari semua supplier group
            $allItemIds = [];
            foreach ($request->input('supplier_groups') as $group) {
                foreach ($group['items'] as $item) {
                    $allItemIds[] = $item['id'];
                }
            }

            // Snapshot qty lama sebelum update
            $detailsBefore = PbDetail::whereIn('id', $allItemIds)
                ->where('pb_in_id', $pb->id)
                ->pluck('qty_diterima', 'id');

            // Map barang_id per pb_detail_id
            $pbDetailMap = PbDetail::whereIn('id', $allItemIds)
                ->pluck('barang_id', 'id');

            $itemsToRecord = [];

            foreach ($request->input('supplier_groups') as $group) {
                $supplierId = $group['supplier_id'];
                $noPo = $group['no_po'] ?? null;

                // Simpan / update no_po per supplier
                if ($supplierId > 0) {
                    PbSupplierPo::updateOrCreate(
                        ['pb_in_id' => $pb->id, 'supplier_id' => $supplierId],
                        ['no_po' => $noPo]
                    );
                }

                foreach ($group['items'] as $item) {
                    if ($item['qty_diterima'] > 0) {
                        PbDetail::where('id', $item['id'])
                            ->where('pb_in_id', $pb->id)
                            ->increment('qty_diterima', $item['qty_diterima']);
                    }
                }
            }

            // Reload detail setelah update
            $detailsAfter = PbDetail::whereIn('id', $allItemIds)
                ->where('pb_in_id', $pb->id)
                ->pluck('qty_diterima', 'id');

            // Hitung delta stok dan kumpulkan items untuk barang_masuk
            foreach ($allItemIds as $detailId) {
                $qtyBaru = $detailsAfter[$detailId] ?? 0;
                $qtyLama = $detailsBefore[$detailId] ?? 0;
                $delta = $qtyBaru - $qtyLama;
                $barangId = $pbDetailMap[$detailId] ?? null;

                if ($delta != 0 && $barangId) {
                    Barang::where('id', $barangId)->increment('stok', $delta);
                }
                if ($delta > 0 && $barangId) {
                    $itemsToRecord[$barangId] = ($itemsToRecord[$barangId] ?? 0) + $delta;
                }
            }

            // Buat record barang_masuk baru
            if (!empty($itemsToRecord)) {
                $barangMasuk = BarangMasuk::create([
                    'tanggal_masuk' => now()->toDateString(),
                    'user_id' => Auth::id(),
                    'pb_in_id' => $pb->id,
                ]);
                foreach ($itemsToRecord as $barangId => $qty) {
                    BarangMasukItem::create([
                        'barang_masuk_id' => $barangMasuk->id,
                        'barang_id' => $barangId,
                        'quantity' => $qty,
                    ]);
                }
            }

            // Hitung ulang status_control
            $pb->refresh();
            $pb->updateStatusControl();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Data berhasil disimpan.',
                'status_control' => $pb->fresh()->status_control,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Force-close PB: set semua qty_diterima = qty_order,
     * update stok (delta sisa), catat barang_masuk, dan set status_control = closed.
     */
    public function forceClose($id)
    {
        $pb = PbIn::with([
            'details' => function ($q) {
                $q->where('status', 'approved');
            }
        ])->where('status', 'approved')->findOrFail($id);

        if ($pb->status_control === 'closed') {
            return response()->json(['success' => false, 'message' => 'PB sudah ditutup.'], 422);
        }

        DB::beginTransaction();
        try {
            // Hanya tandai semua item sebagai diterima penuh
            // TIDAK update stok — stok PB lama sudah masuk via scan barang
            foreach ($pb->details as $d) {
                $d->qty_diterima = $d->jumlah;
                $d->save();
            }

            $pb->status_control = 'closed';
            $pb->save();
            app(\App\Services\InvoiceSync::class)->kirimProgress($pb);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'PB berhasil ditutup.',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal menutup PB: ' . $e->getMessage(),
            ], 500);
        }
    }



    /**
     * View halaman History Control PB (hanya status closed).
     */
    public function historyIndex()
    {
        return view('history-control-pb.index');
    }

}
