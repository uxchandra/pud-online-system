<?php

namespace App\Services;

use App\Models\PoDelivery;
use App\Models\PurchaseOrder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PoDeliveryService
{
    /**
     * Supplier mengirim barang PO: satu nomor surat jalan untuk semua baris kiriman,
     * qty terkirim per detail bertambah, status detail & PO diperbarui.
     *
     * @param  array  $kirim  [po_detail_id => qty]
     * @return string nomor surat jalan
     */
    public function kirim(PurchaseOrder $po, string $tanggal, array $kirim): string
    {
        return DB::transaction(function () use ($po, $tanggal, $kirim) {
            $po = PurchaseOrder::with('details.barang', 'supplier')->lockForUpdate()->findOrFail($po->id);
            if (!in_array($po->status, ['open', 'partial'])) {
                throw new RuntimeException('PO ini tidak dalam status yang bisa dikirim.');
            }

            $nomor = $this->nomorSuratJalan($po);
            $ada = false;

            foreach ($po->details as $d) {
                $qty = (int) ($kirim[$d->id] ?? 0);
                if ($qty <= 0) {
                    continue;
                }
                $sisa = $d->jumlah - $d->jumlah_dikirim;
                if ($qty > $sisa) {
                    throw new RuntimeException("Jumlah kirim untuk {$d->barang?->nama_barang} melebihi sisa quantity ({$sisa})");
                }

                PoDelivery::create([
                    'po_detail_id'       => $d->id,
                    'nomor_surat_jalan'  => $nomor,
                    'jumlah_dikirim'     => $qty,
                    'tanggal_pengiriman' => $tanggal,
                    'status'             => 'sent',
                ]);

                $d->jumlah_dikirim += $qty;
                $d->status = $d->jumlah_dikirim >= $d->jumlah ? 'completed' : 'partial';
                $d->save();
                $ada = true;
            }

            if (!$ada) {
                throw new RuntimeException('Tidak ada barang yang dikirim');
            }

            $po->load('details');
            $selesai = $po->details->where('status', 'completed')->count();
            $po->status = $selesai === $po->details->count() ? 'completed'
                : ($selesai > 0 || $po->details->where('status', 'partial')->isNotEmpty() ? 'partial' : 'open');
            $po->save();

            return $nomor;
        });
    }

    /** Nomor surat jalan: KODESUPPLIER/STEP/BULAN-ROMAWI/YY/urutan */
    public function nomorSuratJalan(PurchaseOrder $po): string
    {
        $romawi = [null, 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'][(int) now()->format('n')];
        $prefix = ($po->supplier->kode_supplier ?? 'SUP') . '/STEP/' . $romawi . '/' . now()->format('y');

        $terakhir = PoDelivery::where('nomor_surat_jalan', 'like', "$prefix/%")->lockForUpdate()->pluck('nomor_surat_jalan')
            ->map(fn ($n) => (int) last(explode('/', $n)))->max() ?? 0;

        return $prefix . '/' . str_pad($terakhir + 1, 3, '0', STR_PAD_LEFT);
    }
}
