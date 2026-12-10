<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Barang;
use Dompdf\Dompdf;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use App\Exports\LaporanStokExport;
use Maatwebsite\Excel\Facades\Excel;

class LaporanStokController extends Controller
{
    /**
     * Info PB aktif per barang: tanggal PB (paling lama) & sisa balance (belum diterima).
     * Key = barang_id, value = ['tanggal_pb' => string, 'balance' => int]
     */
    private function getActivePbInfo(): array
    {
        $rows = DB::table('pb_detail')
            ->join('pb_in', 'pb_detail.pb_in_id', '=', 'pb_in.id')
            ->where('pb_in.status', 'approved')
            ->whereIn('pb_in.status_control', ['open', 'partial'])
            ->where('pb_detail.status', 'approved')
            ->whereRaw('COALESCE(pb_detail.qty_diterima, 0) < pb_detail.jumlah')
            ->select(
                'pb_detail.barang_id',
                'pb_in.tanggal_pengajuan',
                DB::raw('(pb_detail.jumlah - COALESCE(pb_detail.qty_diterima, 0)) as sisa')
            )
            ->get();

        $info = [];
        foreach ($rows as $row) {
            if (!isset($info[$row->barang_id])) {
                $info[$row->barang_id] = [
                    'tanggal_pb' => $row->tanggal_pengajuan,
                    'balance' => 0,
                ];
            }
            $info[$row->barang_id]['balance'] += $row->sisa;
            if ($row->tanggal_pengajuan < $info[$row->barang_id]['tanggal_pb']) {
                $info[$row->barang_id]['tanggal_pb'] = $row->tanggal_pengajuan;
            }
        }

        return $info;
    }

    private function getActivePbBarangIds(): array
    {
        return array_keys($this->getActivePbInfo());
    }

    private function buildFilteredBarangQuery(string $selectedOption, string $selectedSupplier, string $selectedJenis, array $activePbBarangIds)
    {
        $query = Barang::query()
            ->with('supplier')
            ->select('id', 'kode', 'nama_barang', 'uom', 'stok', 'address', 'stok_minimum', 'stok_maximum', 'supplier_id', 'jenis_id');

        if ($selectedOption == 'minimum') {
            $query->whereRaw('stok <= stok_minimum');
        }
        elseif ($selectedOption == 'stok-habis') {
            $query->where('stok', 0);
        }
        elseif ($selectedOption == 'sudah-pb') {
            $query->whereIn('id', $activePbBarangIds);
        }

        if ($selectedSupplier !== 'semua') {
            $query->where('supplier_id', $selectedSupplier);
        }

        if ($selectedJenis !== 'semua') {
            $query->where('jenis_id', $selectedJenis);
        }

        return $query;
    }

    public function index()
    {
        // Filter, tabel & pilihan barang untuk PB ditangani komponen Livewire LaporanStokTable
        return view('laporan-stok.index');
    }


    public function printStok(Request $request)
    {
        $selectedOption = $request->input('opsi', 'semua');
        $selectedSupplier = $request->input('supplier', 'semua');
        $selectedJenis = $request->input('jenis', 'semua');
        $activePbBarangIds = $this->getActivePbBarangIds();
        $query = $this->buildFilteredBarangQuery($selectedOption, $selectedSupplier, $selectedJenis, $activePbBarangIds)
            ->select('kode', 'nama_barang', 'stok', 'address', 'stok_minimum', 'stok_maximum', 'supplier_id', 'jenis_id');
        $barangs = $query->get();

        $dompdf = new Dompdf();
        $html = view('laporan-stok.print-stok', compact('barangs', 'selectedOption', 'selectedSupplier', 'selectedJenis'))->render();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        $dompdf->stream('print-stok.pdf', ['Attachment' => false]);
    }

    public function exportExcel(Request $request)
    {
        $selectedOption = $request->input('opsi', 'semua');
        $selectedSupplier = $request->input('supplier', 'semua');
        $selectedJenis = $request->input('jenis', 'semua');
        $filename = 'laporan-stok-' . now()->format('Y-m-d-H-i-s') . '.xlsx';

        return Excel::download(new LaporanStokExport($selectedOption, $selectedSupplier, $selectedJenis), $filename);
    }
}