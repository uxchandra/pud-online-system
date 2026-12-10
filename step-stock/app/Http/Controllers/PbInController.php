<?php

namespace App\Http\Controllers;

use App\Models\PbIn;
use Illuminate\Http\Request;
use App\Exports\PbInExport;
use Maatwebsite\Excel\Facades\Excel;
use Dompdf\Dompdf;

class PbInController extends Controller
{
    public function printPdf($id)
    {
        // Ambil data PbIn dengan relasi
        $pbIn = PbIn::with(['details.barang', 'createdBy', 'approvedBy'])
            ->findOrFail($id);

        // Pending dan approved boleh dicetak.
        if (!in_array($pbIn->status, ['pending', 'approved'])) {
            return redirect()->back()->with('error', 'Print PDF hanya tersedia untuk PB dengan status Pending atau Approved');
        }

        // Inisialisasi Dompdf
        $dompdf = new Dompdf();
        $html = view('pb-in.pdf', compact('pbIn'))->render();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        return $dompdf->stream($pbIn->nomor_pb . '.pdf', ['Attachment' => false]);
    }


    // Method existing tetap sama
    public function exportExcel($id)
    {
        $pbIn = PbIn::findOrFail($id);

        // Cek apakah status approved
        if ($pbIn->status !== 'approved') {
            return redirect()->back()->with('error', 'Export hanya tersedia untuk PB dengan status Approved');
        }

        return Excel::download(new PbInExport($id), $pbIn->nomor_pb . '.xlsx');
    }

    public function index()
    {
        // Tabel, approve, detail, pilih supplier, print & export ditangani komponen Livewire PbInTable
        return view('pb-in.index');
    }

    // Buat PB baru, barang awal opsional dari Laporan Stok (?barang_ids[]=..): komponen Livewire PbInForm
    public function create(Request $request)
    {
        return view('pb-in.create', ['barangIds' => array_map('intval', (array) $request->query('barang_ids', []))]);
    }

    // Revisi PB: komponen Livewire PbInForm
    public function edit($id)
    {
        $pbIn = PbIn::findOrFail($id);

        // PB alur baru sudah dikirim ke sistem invoice: revisi dilakukan Manager di sana
        if ($pbIn->uuid) {
            return redirect()->route('pb-in.index')
                ->with('error', 'PB ' . $pbIn->nomor_pb . ' sudah dikirim ke sistem invoice dan hanya bisa diubah oleh Manager di sana.');
        }

        return view('pb-in.edit', ['pbIn' => $pbIn]);
    }
}
