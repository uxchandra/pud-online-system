<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\GeneralDeliveryController;
use App\Models\GeneralDelivery;
use Illuminate\Support\Facades\Storage;

/**
 * Menu Penerimaan Barang: konfirmasi surat jalan PO General oleh department penerima.
 * Daftar & konfirmasi lewat komponen Livewire Admin\PenerimaanBarang.
 */
class PenerimaanBarangController extends Controller
{
    public function index()
    {
        return view('admin.penerimaan.index');
    }

    public function print(GeneralDelivery $generalDelivery)
    {
        $this->pastikanTerlihat($generalDelivery);

        return GeneralDeliveryController::halamanCetak($generalDelivery);
    }

    /** Foto surat jalan bertanda tangan (disimpan di disk private). */
    public function foto(GeneralDelivery $generalDelivery)
    {
        $this->pastikanTerlihat($generalDelivery);
        abort_unless($generalDelivery->foto_sj && Storage::disk('local')->exists($generalDelivery->foto_sj), 404);

        return Storage::disk('local')->response($generalDelivery->foto_sj);
    }

    private function pastikanTerlihat(GeneralDelivery $delivery): void
    {
        abort_unless(GeneralDelivery::terlihatOleh(auth()->user())->whereKey($delivery->id)->exists(), 404);
    }
}
