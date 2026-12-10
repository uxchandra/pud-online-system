<?php

namespace App\Http\Controllers;
use App\Models\Order;
use App\Models\Department;
use Carbon\Carbon;
use Dompdf\Dompdf;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;

class LaporanPermintaanController extends Controller
{
    public function index()
    {
        // Filter & tabel ditangani komponen Livewire LaporanPermintaanTable
        return view('laporan-permintaan.index');
    }


    public function printPermintaan(Request $request)
    {
        $user = Auth::user();
        $userRole = $user->role->role;
        $userDepartmentIds = $this->getUserDepartmentIds($user);
        
        $tanggalMulai = $request->input('tanggal_mulai');
        $tanggalSelesai = $request->input('tanggal_selesai');
        $departmentId = $request->input('department_id');

        // Query untuk mendapatkan order dengan items-nya
        $orders = Order::with(['orderItems.barang', 'department'])
            ->where('status', 'Completed');

        // Filter berdasarkan role dan department
        if (in_array($userRole, ['kepala gudang', 'admin gudang', 'superadmin', 'manager'])) {
            // Untuk role ini, bisa lihat semua department
            if ($departmentId) {
                $orders->where('department_id', $departmentId);
            }
        } else {
            // Untuk admin divisi/kepala divisi, filter berdasarkan departments mereka
            $orders->whereIn('orders.department_id', $userDepartmentIds);
            
            // Jika ada filter department spesifik, pastikan dalam scope user
            if ($departmentId && in_array($departmentId, $userDepartmentIds)) {
                $orders->where('department_id', $departmentId);
            }
        }

        // Filter berdasarkan tanggal
        if ($tanggalMulai && $tanggalSelesai) {
            $orders->whereBetween('created_at', [$tanggalMulai, $tanggalSelesai]);
        }

        $orders = $orders->get();

        // Menyiapkan data untuk view - group by tanggal dan department
        $groupedData = [];
        
        foreach ($orders as $order) {
            $tanggal = Carbon::parse($order->created_at)->format('d F Y');
            $departmentKey = $order->department->kode;
            
            if (!isset($groupedData[$tanggal])) {
                $groupedData[$tanggal] = [];
            }
            
            if (!isset($groupedData[$tanggal][$departmentKey])) {
                $groupedData[$tanggal][$departmentKey] = [];
            }
            
            // Menambahkan items ke dalam array tanggal dan department
            foreach ($order->orderItems as $item) {
                $groupedData[$tanggal][$departmentKey][] = [
                    'nama_barang' => $item->barang->nama_barang,
                    'quantity' => $item->quantity
                ];
            }
        }

        // Get department name for filter info
        $selectedDepartment = null;
        if ($departmentId) {
            $selectedDepartment = Department::find($departmentId);
        }

        // Generate PDF
        $dompdf = new Dompdf();
        $html = view('laporan-permintaan.print-permintaan', compact(
            'groupedData', 
            'tanggalMulai', 
            'tanggalSelesai', 
            'selectedDepartment',
            'userRole'
        ))->render();
        
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        $dompdf->stream('laporan-permintaan-barang.pdf', ['Attachment' => false]);
    }

    /**
     * Helper methods untuk multi-department support
     */
    private function getUserDepartmentIds($user)
    {
        if ($user->userDepartments && $user->userDepartments->count() > 0) {
            return $user->userDepartments->pluck('department_id')->toArray();
        }
        
        // Fallback to single department
        return $user->department_id ? [$user->department_id] : [];
    }

    private function getUserDepartments($user)
    {
        if ($user->userDepartments && $user->userDepartments->count() > 0) {
            return $user->userDepartments->map(function ($ud) {
                return [
                    'id' => $ud->department_id,
                    'nama' => $ud->department->nama_departemen,
                    'kode' => $ud->department->kode,
                    'is_primary' => $ud->is_primary
                ];
            });
        }
        
        // Fallback to single department
        if ($user->department) {
            return collect([[
                'id' => $user->department->id,
                'nama' => $user->department->nama_departemen,
                'kode' => $user->department->kode,
                'is_primary' => true
            ]]);
        }
        
        return collect([]);
    }
}