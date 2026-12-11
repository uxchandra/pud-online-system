<?php

namespace App\Http\Controllers;

use App\Models\Delivery;
use App\Models\GeneralDelivery;
use App\Models\PoWarehouse;
use App\Models\PoWarehouseItem;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Surat jalan (delivery) oleh supplier untuk PO warehouse yang sudah Signed.
 * SJ dicetak & dibawa bersama barang; gudang menerima lewat Scan SJ.
 */
class DeliveryController extends Controller
{
    public function index(Request $request)
    {
        $deliveries = Delivery::with('po:id,nomor_po')
            ->withSum('items', 'qty_kirim')
            ->where('supplier_id', auth()->id())
            ->orderByDesc('id')
            ->paginate($this->perPage($request));

        // PO yang masih punya sisa qty untuk dikirim
        $poTerbuka = PoWarehouse::with('items.deliveryItems.delivery')
            ->where('supplier_id', auth()->id())
            ->where('status', PoWarehouse::STATUS_SENT)
            ->orderBy('tanggal_po')
            ->get()
            ->filter(fn (PoWarehouse $po) => $po->items->sum(fn (PoWarehouseItem $item) => $item->sisaKirim()) > 0);

        // PO General (dari PB department) yang masih punya sisa kirim
        $poGeneralTerbuka = PurchaseOrder::general()
            ->with('items.deliveryItems.delivery', 'pbGeneral.department:id,name')
            ->where('supplier_id', auth()->id())
            ->whereIn('status', PurchaseOrder::STATUS_BISA_DITAGIH)
            ->whereNotNull('pb_general_id')
            ->has('items')
            ->orderBy('po_date')
            ->get()
            ->filter(fn (PurchaseOrder $po) => $po->items->sum(fn (PurchaseOrderItem $item) => $item->sisaKirim()) > 0);

        $suratJalanGeneral = GeneralDelivery::with('purchaseOrder:id,po_number,pb_general_id', 'purchaseOrder.pbGeneral.department:id,name')
            ->withSum('items', 'qty_kirim')
            ->where('supplier_id', auth()->id())
            ->orderByDesc('id')
            ->paginate($this->perPage($request), ['*'], 'sj_general');

        return view('deliveries.index', compact('deliveries', 'poTerbuka', 'poGeneralTerbuka', 'suratJalanGeneral'));
    }

    public function create(PoWarehouse $po)
    {
        $this->pastikanPoMilikSupplier($po);
        $po->load('items.deliveryItems.delivery');

        if ($po->items->sum(fn (PoWarehouseItem $item) => $item->sisaKirim()) === 0) {
            return redirect()->route('deliveries.index')->with('error', "Semua barang PO {$po->nomor_po} sudah dikirim.");
        }

        return view('deliveries.create', compact('po'));
    }

    public function store(Request $request, PoWarehouse $po)
    {
        $this->pastikanPoMilikSupplier($po);

        $data = $request->validate([
            'tanggal_kirim' => 'required|date_format:Y-m-d|after_or_equal:today',
            'catatan'       => 'nullable|string|max:1000',
            'qty'           => 'required|array',
            'qty.*'         => 'nullable|integer|min:0',
        ], [
            'tanggal_kirim.after_or_equal' => 'Tanggal kirim tidak boleh sebelum hari ini.',
        ]);

        $delivery = DB::transaction(function () use ($po, $data) {
            $po = PoWarehouse::with('items.deliveryItems.delivery')->lockForUpdate()->findOrFail($po->id);

            $kirim = [];
            foreach ($po->items as $item) {
                $qty = (int) ($data['qty'][$item->id] ?? 0);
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
            $delivery = Delivery::create([
                'uuid'          => (string) Str::uuid(),
                'nomor_sj'      => Delivery::nomorBaru($tanggal),
                'po_warehouse_id' => $po->id,
                'supplier_id'   => $po->supplier_id,
                'tanggal_kirim' => $tanggal,
                'catatan'       => $data['catatan'] ?? null,
                'status'        => Delivery::STATUS_SHIPPED,
                'created_by'    => auth()->id(),
            ]);

            foreach ($kirim as [$item, $qty]) {
                $delivery->items()->create([
                    'uuid'                 => (string) Str::uuid(),
                    'po_warehouse_item_id' => $item->id,
                    'kode_barang'          => $item->kode_barang,
                    'nama_barang'          => $item->nama_barang,
                    'satuan'               => $item->satuan,
                    'qty_kirim'            => $qty,
                ]);
            }

            $delivery->kirimKeGudang('delivery.created');

            return $delivery;
        });

        return redirect()->route('deliveries.index')
            // Ditampilkan sebagai SweetAlert di halaman Delivery (bukan flash "success" layout)
            ->with('notif_sj', [
                'judul' => "Surat jalan {$delivery->nomor_sj} dibuat",
                'pesan' => 'Cetak surat jalan dan bawa bersama barang. QR-nya akan di-scan gudang saat barang diterima.',
                'cetak' => route('deliveries.print', $delivery),
            ]);
    }

    public function show(Delivery $delivery)
    {
        abort_unless((int) $delivery->supplier_id === (int) auth()->id(), 403);
        $delivery->load('items', 'po');

        return view('deliveries.show', compact('delivery'));
    }

    public function print(Delivery $delivery)
    {
        abort_unless((int) $delivery->supplier_id === (int) auth()->id(), 403);

        return self::halamanCetak($delivery);
    }

    public function cancel(Delivery $delivery)
    {
        abort_unless((int) $delivery->supplier_id === (int) auth()->id(), 403);

        DB::transaction(function () use ($delivery) {
            $delivery = Delivery::lockForUpdate()->findOrFail($delivery->id);
            if ($delivery->status !== Delivery::STATUS_SHIPPED) {
                abort(back()->with('error', 'Hanya surat jalan yang belum diterima gudang yang bisa dibatalkan.'));
            }

            $delivery->update(['status' => Delivery::STATUS_CANCELLED]);
            $delivery->kirimKeGudang('delivery.cancelled');
        });

        return back()->with('notif_sj', ['judul' => "Surat jalan {$delivery->nomor_sj} dibatalkan"]);
    }

    // Dipakai juga oleh menu Delivery admin
    public static function halamanCetak(Delivery $delivery)
    {
        $delivery->load('items', 'po', 'supplier.company');

        return view('deliveries.print', [
            'delivery' => $delivery,
            // QR berisi nomor SJ, dibaca Scan SJ di gudang
            'qrSvg'    => class_exists('SimpleSoftwareIO\QrCode\Facades\QrCode')
                ? (string) \QrCode::size(72)->margin(0)->generate($delivery->nomor_sj)
                : null,
        ]);
    }

    private function pastikanPoMilikSupplier(PoWarehouse $po): void
    {
        abort_unless((int) $po->supplier_id === (int) auth()->id() && $po->status === PoWarehouse::STATUS_SENT, 404);
    }
}
