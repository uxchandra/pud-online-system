<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\BarangKeluar;
use App\Models\Jenis;
use Dompdf\Dompdf;
use App\Exports\BarangKeluarExport;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\DB;

class LaporanBarangKeluarController extends Controller
{
    public function index()
    {
        // Filter & tabel ditangani komponen Livewire LaporanBarangKeluarTable
        return view('laporan-barang-keluar.index');
    }


    public function printBarangKeluar(Request $request)
    {
        $tanggalMulai = $request->input('tanggal_mulai');
        $tanggalSelesai = $request->input('tanggal_selesai');
        $departmentId = $request->input('department_id');
        $jenisId = $request->input('jenis_id');

        $barangKeluar = BarangKeluar::with(['order.department', 'items.barang']);

        if ($tanggalMulai && $tanggalSelesai) {
            $barangKeluar->whereBetween('tanggal_keluar', [$tanggalMulai, $tanggalSelesai]);
        }

        if ($departmentId) {
            if ($departmentId === 'null') {
                // Filter untuk barang keluar tanpa department
                $barangKeluar->whereDoesntHave('order.department')
                    ->orWhereHas('order', function ($query) {
                    $query->whereNull('department_id');
                });
            }
            else {
                // Filter untuk department tertentu
                $barangKeluar->whereHas('order.department', function ($query) use ($departmentId) {
                    $query->where('id', $departmentId);
                });
            }
        }

        if ($jenisId) {
            $barangKeluar->whereHas('items.barang', function ($query) use ($jenisId) {
                $query->where('jenis_id', $jenisId);
            });
        }

        $data = $barangKeluar->get()->map(function ($item) use ($jenisId) {
            $barangData = [];

            foreach ($item->items as $barangItem) {
                // Filter per item jika jenis dipilih
                if ($jenisId && $barangItem->barang->jenis_id != $jenisId) {
                    continue;
                }

                // Cek apakah order ada
                $departmentName = "-";
                if ($item->order && $item->order->department) {
                    $departmentName = $item->order->department->kode;
                }

                $barangData[] = [
                    'id' => $item->id,
                    'tanggal_keluar' => $item->tanggal_keluar,
                    'department' => $departmentName,
                    'nama_barang' => $barangItem->barang->nama_barang,
                    'jumlah_keluar' => $barangItem->quantity
                ];
            }
            return $barangData;
        })->flatten(1);

        $dompdf = new Dompdf();
        $html = view('/laporan-barang-keluar/print-barang-keluar', compact('data', 'tanggalMulai', 'tanggalSelesai'))->render();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        $dompdf->stream('print-barang-keluar.pdf', ['Attachment' => false]);
    }

    public function exportExcel(Request $request)
    {
        $tanggalMulai = $request->input('tanggal_mulai');
        $tanggalSelesai = $request->input('tanggal_selesai');
        $departmentId = $request->input('department_id');
        $jenisId = $request->input('jenis_id');

        // Generate filename dengan format yang diminta
        $filename = 'Laporan Barang Keluar';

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
            new BarangKeluarExport($tanggalMulai, $tanggalSelesai, $departmentId, $jenisId),
            $filename
        );
    }
}