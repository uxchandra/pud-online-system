<?php

namespace App\Http\Controllers;

use App\Models\GeneralDelivery;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Surat jalan PO General oleh supplier. Barang dikirim ke department pemilik PB;
 * admin department mengonfirmasi lewat menu Penerimaan Barang (tidak lewat scan gudang).
 */
class GeneralDeliveryController extends Controller
{
    public function create(PurchaseOrder $po)
    {
        $this->pastikanPoMilikSupplier($po);
        $po->load('items.deliveryItems.delivery', 'pbGeneral.department');

        if ($po->items->sum(fn (PurchaseOrderItem $item) => $item->sisaKirim()) <= 0) {
            return redirect()->route('deliveries.index')->with('error', "Semua barang PO {$po->po_number} sudah dikirim.");
        }

        return view('deliveries.create-general', compact('po'));
    }

    public function store(Request $request, PurchaseOrder $po)
    {
        $this->pastikanPoMilikSupplier($po);

        $data = $request->validate([
            'tanggal_kirim' => 'required|date_format:Y-m-d|after_or_equal:today',
            'catatan'       => 'nullable|string|max:1000',
            'qty'           => 'required|array',
            'qty.*'         => 'nullable|numeric|min:0',
        ], [
            'tanggal_kirim.after_or_equal' => 'Tanggal kirim tidak boleh sebelum hari ini.',
        ]);

        $delivery = DB::transaction(function () use ($po, $data) {
            $po = PurchaseOrder::with('items.deliveryItems.delivery')->lockForUpdate()->findOrFail($po->id);

            $kirim = [];
            foreach ($po->items as $item) {
                $qty = round((float) ($data['qty'][$item->id] ?? 0), 2);
                if ($qty <= 0) {
                    continue;
                }
                if ($qty > $item->sisaKirim()) {
                    abort(back()->withInput()->with('error', "Qty kirim {$item->nama_barang} melebihi sisa ({$item->sisaKirim()})."));
                }
                $kirim[] = [$item, $qty];
            }

            if (! $kirim) {
                abort(back()->withInput()->with('error', 'Isi qty kirim minimal untuk satu barang.'));
            }

            $tanggal = Carbon::parse($data['tanggal_kirim']);
            $delivery = GeneralDelivery::create([
                'nomor_sj'          => GeneralDelivery::nomorBaru($tanggal),
                'purchase_order_id' => $po->id,
                'supplier_id'       => $po->supplier_id,
                'tanggal_kirim'     => $tanggal,
                'catatan'           => $data['catatan'] ?? null,
                'status'            => GeneralDelivery::STATUS_SHIPPED,
                'created_by'        => auth()->id(),
            ]);

            foreach ($kirim as [$item, $qty]) {
                $delivery->items()->create([
                    'purchase_order_item_id' => $item->id,
                    'kode_barang'            => $item->kode_barang,
                    'nama_barang'            => $item->nama_barang,
                    'satuan'                 => $item->satuan,
                    'qty_kirim'              => $qty,
                ]);
            }

            return $delivery;
        });

        return redirect()->route('deliveries.index')
            ->with('notif_sj', [
                'judul' => "Surat jalan {$delivery->nomor_sj} dibuat",
                'pesan' => 'Cetak surat jalan dan bawa bersama barang. Department penerima akan mengonfirmasi saat barang diterima.',
                'cetak' => route('deliveries.general.print', $delivery),
            ]);
    }

    public function show(GeneralDelivery $generalDelivery)
    {
        abort_unless((int) $generalDelivery->supplier_id === (int) auth()->id(), 403);
        $generalDelivery->load('items', 'purchaseOrder.pbGeneral.department', 'penerima');

        return view('deliveries.show-general', ['delivery' => $generalDelivery]);
    }

    public function print(GeneralDelivery $generalDelivery)
    {
        abort_unless((int) $generalDelivery->supplier_id === (int) auth()->id(), 403);

        return self::halamanCetak($generalDelivery);
    }

    public function cancel(GeneralDelivery $generalDelivery)
    {
        abort_unless((int) $generalDelivery->supplier_id === (int) auth()->id(), 403);

        DB::transaction(function () use ($generalDelivery) {
            $delivery = GeneralDelivery::lockForUpdate()->findOrFail($generalDelivery->id);
            if (! $delivery->menungguKonfirmasi()) {
                abort(back()->with('error', 'Hanya surat jalan yang belum dikonfirmasi penerima yang bisa dibatalkan.'));
            }

            $delivery->update(['status' => GeneralDelivery::STATUS_CANCELLED]);
        });

        return back()->with('notif_sj', ['judul' => "Surat jalan {$generalDelivery->nomor_sj} dibatalkan"]);
    }

    /** Format cetak sama dengan SJ PO Warehouse, tanpa QR (tidak di-scan gudang). Dipakai juga oleh Penerimaan Barang. */
    public static function halamanCetak(GeneralDelivery $delivery)
    {
        $delivery->load('items', 'purchaseOrder', 'supplier.company');

        return view('deliveries.print', [
            'delivery' => $delivery,
            'nomorPo'  => $delivery->purchaseOrder->po_number,
            'qrSvg'    => null,
        ]);
    }

    /** PO General milik supplier yang sudah dirilis & masih berjalan. */
    private function pastikanPoMilikSupplier(PurchaseOrder $po): void
    {
        abort_unless(
            (int) $po->supplier_id === (int) auth()->id()
                && in_array($po->status, PurchaseOrder::STATUS_BISA_DITAGIH, true)
                && $po->pb_general_id
                && ! $po->poWarehouse()->exists(),
            404
        );
    }
}
