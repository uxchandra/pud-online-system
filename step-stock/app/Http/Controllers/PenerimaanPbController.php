<?php

namespace App\Http\Controllers;

use App\Models\PbIn;
use App\Models\BarangMasuk;
use Carbon\Carbon;

class PenerimaanPbController extends Controller
{
    /**
     * Halaman index Penerimaan PB.
     */
    public function index()
    {
        // Tabel & modal edit penerimaan ditangani komponen Livewire PenerimaanPbTable
        return view('penerimaan-pb.index');
    }





    /**
     * AJAX: detail item dari satu penerimaan PB (tetap dipertahankan).
     */
    public function getDetail($id)
    {
        $bm = BarangMasuk::with(['items.barang'])->findOrFail($id);

        if (!$bm->pb_in_id) {
            return response()->json(['error' => 'Bukan penerimaan PB'], 404);
        }

        $pb = PbIn::with(['details' => function ($q) {
            $q->where('status', 'approved')->with('barang');
        }])->find($bm->pb_in_id);

        $qtyOrderMap = [];
        if ($pb) {
            foreach ($pb->details as $d) {
                $qtyOrderMap[$d->barang_id] = $d->jumlah;
            }
        }

        $items = $bm->items->map(function ($item) use ($qtyOrderMap) {
            return [
                'kode_barang'  => $item->barang->kode ?? '-',
                'nama_barang'  => $item->barang->nama_barang ?? '-',
                'uom'          => $item->barang->uom ?? '-',
                'qty_order'    => $qtyOrderMap[$item->barang_id] ?? '-',
                'qty_diterima' => $item->quantity,
            ];
        });

        return response()->json([
            'nomor_pb'      => $pb->nomor_pb ?? '-',
            // Ambil no_po dari pb_detail (bisa beda per item, gabung unik)
            'no_po'         => $pb ? $pb->details->pluck('no_po')->filter()->unique()->implode(', ') : '-',
            'tanggal_masuk' => Carbon::parse($bm->tanggal_masuk)->format('d-m-Y'),
            'input_by'      => $bm->user->name ?? '-',
            'items'         => $items,
        ]);
    }

}
