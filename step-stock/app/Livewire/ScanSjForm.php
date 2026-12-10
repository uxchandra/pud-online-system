<?php

namespace App\Livewire;

use App\Models\Barang;
use App\Models\BarangMasuk;
use App\Models\BarangMasukItem;
use App\Models\PoDelivery;
use App\Models\SupplierDelivery;
use App\Services\InvoiceSync;
use App\Services\SupplierDeliveryService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Throwable;

/**
 * Scan nomor surat jalan supplier -> tampilkan item & qty kiriman -> simpan sebagai barang masuk (stok bertambah).
 * Dua sumber SJ: PO gudang lama (po_deliveries) dan SJ supplier dari sistem invoice (supplier_deliveries,
 * qty diterima bisa dikoreksi dan dilaporkan balik ke invoice).
 */
class ScanSjForm extends Component
{
    public $nomor = '';

    // Surat jalan yang sedang ditampilkan
    public $nomorSj = null;

    // SJ dari sistem invoice: id supplier_deliveries & qty diterima per item [item_id => qty]
    public $sjInvoiceId = null;
    public $qtyTerima = [];

    public function scan()
    {
        $nomor = trim($this->nomor);
        $this->reset('nomorSj', 'sjInvoiceId', 'qtyTerima');
        if ($nomor === '') {
            $this->dispatch('scan-sj-notify', icon: 'warning', pesan: 'Nomor surat jalan tidak boleh kosong!');
            return;
        }

        if (BarangMasuk::where('nomor_surat_jalan', $nomor)->exists()) {
            $this->dispatch('scan-sj-notify', icon: 'error', pesan: 'Nomor Surat Jalan sudah pernah discan!');
            return;
        }

        if (PoDelivery::where('nomor_surat_jalan', $nomor)->exists()) {
            $this->nomorSj = $nomor;
            return;
        }

        $sj = $this->sjInvoice($nomor);
        if (!$sj) {
            $this->dispatch('scan-sj-notify', icon: 'error', pesan: 'Surat Jalan tidak ditemukan!');
            return;
        }
        if ($sj->status === SupplierDelivery::STATUS_CANCELLED) {
            $this->dispatch('scan-sj-notify', icon: 'error', pesan: 'Surat Jalan ini sudah dibatalkan supplier.');
            return;
        }
        if ($sj->status === SupplierDelivery::STATUS_RECEIVED) {
            $this->dispatch('scan-sj-notify', icon: 'error', pesan: 'Nomor Surat Jalan sudah pernah discan!');
            return;
        }

        $this->nomorSj = $nomor;
        $this->sjInvoiceId = $sj->id;
        $this->qtyTerima = $sj->items->mapWithKeys(fn ($item) => [$item->id => $item->qty_kirim])->all();
    }

    /**
     * Cari SJ dari invoice; bila belum ada (SJ baru dibuat supplier), ambil perubahan dari invoice dulu.
     */
    private function sjInvoice(string $nomor): ?SupplierDelivery
    {
        $sj = SupplierDelivery::with('items')->where('nomor_sj', $nomor)->first();
        if (!$sj && InvoiceSync::aktif()) {
            try {
                app(InvoiceSync::class)->pull();
            } catch (Throwable $e) {
                report($e);
            }
            $sj = SupplierDelivery::with('items')->where('nomor_sj', $nomor)->first();
        }

        return $sj;
    }

    public function batal()
    {
        $this->reset('nomor', 'nomorSj', 'sjInvoiceId', 'qtyTerima');
    }

    // Item kiriman surat jalan (sumber data untuk tampilan dan simpan)
    private function kiriman()
    {
        return PoDelivery::with(['poDetail.barang', 'poDetail.purchaseOrder.supplier'])
            ->where('nomor_surat_jalan', $this->nomorSj)
            ->get();
    }

    public function simpan()
    {
        if (!$this->nomorSj) {
            return;
        }

        if ($this->sjInvoiceId) {
            $this->simpanSjInvoice();
            return;
        }

        $kiriman = $this->kiriman()->filter(fn ($d) => $d->poDetail?->barang);
        if ($kiriman->isEmpty()) {
            $this->dispatch('scan-sj-notify', icon: 'error', pesan: 'Surat Jalan tidak ditemukan!');
            return;
        }

        try {
            DB::transaction(function () use ($kiriman) {
                // Cek ulang di dalam transaksi supaya surat jalan tidak masuk dua kali
                if (BarangMasuk::where('nomor_surat_jalan', $this->nomorSj)->lockForUpdate()->exists()) {
                    throw new \RuntimeException('Nomor Surat Jalan sudah pernah discan!');
                }

                $bm = BarangMasuk::create([
                    'tanggal_masuk'     => now(),
                    'user_id'           => Auth::id(),
                    'nomor_surat_jalan' => $this->nomorSj,
                ]);

                foreach ($kiriman as $d) {
                    BarangMasukItem::create([
                        'barang_masuk_id' => $bm->id,
                        'barang_id'       => $d->poDetail->barang->id,
                        'quantity'        => $d->jumlah_dikirim,
                    ]);
                    Barang::whereKey($d->poDetail->barang->id)->increment('stok', $d->jumlah_dikirim);
                }
            });
        } catch (\RuntimeException $e) {
            $this->dispatch('scan-sj-notify', icon: 'error', pesan: $e->getMessage());
            return;
        }

        session()->flash('success', 'Barang dari Surat Jalan berhasil masuk!');
        $this->redirectRoute('scan-sj.index', navigate: true);
    }

    private function simpanSjInvoice()
    {
        $sj = SupplierDelivery::find($this->sjInvoiceId);
        if (!$sj) {
            $this->dispatch('scan-sj-notify', icon: 'error', pesan: 'Surat Jalan tidak ditemukan!');
            return;
        }

        try {
            app(SupplierDeliveryService::class)->terima($sj, array_map('intval', (array) $this->qtyTerima), Auth::id());
        } catch (\RuntimeException $e) {
            $this->dispatch('scan-sj-notify', icon: 'error', pesan: $e->getMessage());
            return;
        }

        session()->flash('success', 'Barang dari Surat Jalan berhasil masuk!');
        $this->redirectRoute('scan-sj.index', navigate: true);
    }

    public function render()
    {
        $sjInvoice = $this->sjInvoiceId ? SupplierDelivery::with('items.pbDetail.barang')->find($this->sjInvoiceId) : null;
        $kiriman = $this->nomorSj && !$sjInvoice ? $this->kiriman() : collect();
        $po = $kiriman->first()?->poDetail?->purchaseOrder;

        return view('livewire.scan-sj-form', compact('kiriman', 'po', 'sjInvoice'));
    }
}
