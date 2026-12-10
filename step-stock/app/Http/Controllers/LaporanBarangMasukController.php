<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\BarangMasukItem;
use App\Models\Jenis;
use Dompdf\Dompdf;
use App\Models\BarangMasuk;
use App\Exports\BarangMasukExport;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\DB;

class LaporanBarangMasukController extends Controller
{
    public function index()
    {
        // Filter & tabel ditangani komponen Livewire LaporanBarangMasukTable
        return view('laporan-barang-masuk.index');
    }


    public function printBarangMasuk(Request $request)
    {
        $tanggalMulai = $request->input('tanggal_mulai');
        $tanggalSelesai = $request->input('tanggal_selesai');
        $jenisId = $request->input('jenis_id');

        $query = BarangMasukItem::query()
            ->join('barang_masuks', 'barang_masuk_items.barang_masuk_id', '=', 'barang_masuks.id')
            ->join('barangs', 'barang_masuk_items.barang_id', '=', 'barangs.id')
            ->leftJoin('jenis', 'barangs.jenis_id', '=', 'jenis.id')
            ->select([
            'barang_masuks.tanggal_masuk',
            'barangs.nama_barang',
            'barang_masuk_items.quantity as jumlah_masuk'
        ]);

        if ($tanggalMulai && $tanggalSelesai) {
            $query->whereBetween('barang_masuks.tanggal_masuk', [$tanggalMulai, $tanggalSelesai]);
        }

        if ($jenisId) {
            $query->where('barangs.jenis_id', $jenisId);
        }

        $data = $query->get();

        // Generate PDF
        $dompdf = new Dompdf();
        $html = view('/laporan-barang-masuk/print-barang-masuk', compact('data', 'tanggalMulai', 'tanggalSelesai'))->render();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        $dompdf->stream('print-barang-masuk.pdf', ['Attachment' => false]);
    }

    public function exportExcel(Request $request)
    {
        $tanggalMulai = $request->input('tanggal_mulai');
        $tanggalSelesai = $request->input('tanggal_selesai');
        $jenisId = $request->input('jenis_id');

        // Generate filename dengan format yang diminta
        $filename = 'Laporan Barang Masuk';

        if ($tanggalMulai && $tanggalSelesai) {
            $tanggalMulaiFormatted = \Carbon\Carbon::parse($tanggalMulai)->format('d F Y');
            $tanggalSelesaiFormatted = \Carbon\Carbon::parse($tanggalSelesai)->format('d F Y');
            $filename .= ' ' . $tanggalMulaiFormatted . ' to ' . $tanggalSelesaiFormatted;
        }
        else {
            $filename .= ' ' . date('d F Y');
        }

        $filename .= '.xlsx';

        return Excel::download(
            new BarangMasukExport($tanggalMulai, $tanggalSelesai, $jenisId),
            $filename
        );
    }
}