<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\BudgetingExport;

class LaporanBudgetingController extends Controller
{
    public function index()
    {
        // Ringkasan per department ditangani komponen Livewire LaporanBudgetingTable
        return view('laporan-budgeting.index');
    }

    /**
     * Halaman detail per departemen (halaman baru)
     */
    public function detail()
    {
        // Ringkasan, progress & rincian ditangani komponen Livewire LaporanBudgetingDetail
        return view('laporan-budgeting.detail');
    }

    public function exportExcel(Request $request)
    {
        $departmentId  = $request->input('department_id');
        $periode       = $request->input('periode');
        $tanggalMulai  = $request->input('tanggal_mulai');
        $tanggalSelesai = $request->input('tanggal_selesai');

        return Excel::download(
            new BudgetingExport($departmentId, $periode, $tanggalMulai, $tanggalSelesai),
            'laporan-budgeting-' . date('Y-m-d') . '.xlsx'
        );
    }
}

