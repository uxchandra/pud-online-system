<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\BarangMasuk;
use App\Models\BarangKeluar;
use App\Models\DepartmentBudget;
use App\Models\Order;
use App\Models\User;
use App\Models\Department;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

/**
 * Data untuk halaman dashboard (Inventory, Spending, Procurement).
 * Dipindah apa adanya dari DashboardController supaya bisa dipakai komponen Livewire.
 */
class DashboardData
{
    /** Data dashboard Inventory (/dashboard) */
    public function inventory(): array
    {
        $user = Auth::user();
        $userRole = $user->role->role;

        // Get user's department IDs for multi-department support
        $userDepartmentIds = $this->getUserDepartmentIds($user);

        // Inisialisasi variabel
        $jumlahPermintaan = 0;
        $total = [];
        $label = [];
        $expenseLabels = [];
        $expenseSeries = [];
        $expenseMonths = [];
        $expenseDataByMonth = [];

        // Data umum (untuk semua role)
        $barang = Barang::count();
        $barangMasuk = BarangMasuk::count();
        $barangKeluar = BarangKeluar::count();
        $userCount = User::count();

        // Data barang dengan stok minimum
        $barangMinimum = Barang::select('kode', 'nama_barang', 'stok', 'stok_minimum')
            ->whereRaw('stok <= stok_minimum')
            ->orderBy('stok', 'asc')
            ->take(5)
            ->get()
            ->map(function ($item) {
                $item->status_stok = $item->stok <= ($item->stok_minimum / 2) ? 'danger' : 'warning';
                return $item;
            });

        // Data chart barang masuk & keluar (untuk semua role)
        $barangMasukData = BarangMasuk::select(
            DB::raw("DATE_FORMAT(tanggal_masuk, '%Y-%m') as date"),
            DB::raw('count(*) as total')
        )
            ->groupBy('date')
            ->orderBy('date', 'desc')
            ->limit(6)
            ->get()
            ->reverse()
            ->values();

        $barangKeluarData = BarangKeluar::select(
            DB::raw("DATE_FORMAT(tanggal_keluar, '%Y-%m') as date"),
            DB::raw('count(*) as total')
        )
            ->groupBy('date')
            ->orderBy('date', 'desc')
            ->limit(6)
            ->get()
            ->reverse()
            ->values();

        // Ambil data jumlah permintaan per departemen
        $departmentRequestsData = $this->getDepartmentRequests();
        $requestMonths = $departmentRequestsData['requestMonths'];
        $requestDataByMonth = $departmentRequestsData['requestDataByMonth'];
        $departmentIds = $departmentRequestsData['departmentIds'];
        $departments = $departmentRequestsData['departments'];
        $departmentCodes = $departmentRequestsData['departmentCodes'];
        $departmentRequestLabels = $departmentRequestsData['departmentRequestLabels'];
        $departmentRequestData = $departmentRequestsData['departmentRequestData'];
        $currentMonth = $departmentRequestsData['currentMonth'];

        // Data permintaan berdasarkan department user (support multi-department)
        $permintaan = Order::whereIn('department_id', $userDepartmentIds)->get();

        // Ambil data department budgets berdasarkan role
        $departmentBudgets = $this->getDepartmentBudgets($user, $userRole, $userDepartmentIds);

        // Data orders berdasarkan role (dengan multi-department support)
        $ordersKadiv = $this->getOrdersForKepalaDivisi($userRole, $userDepartmentIds);
        $ordersReady = $this->getOrdersReady($userRole, $userDepartmentIds);
        $orders = $this->getOrdersForKepalaGudang($userRole);
        $ordersAdmin = $this->getOrdersForAdminGudang($userRole);

        // Tambahkan data PbIn yang pending untuk kepala gudang
        $pendingPbIns = collect();
        if ($userRole === 'kepala gudang') {
            $pendingPbIns = \App\Models\PbIn::where('status', 'pending')->get();
        }

        // Data pengeluaran (6 bulan terakhir)
        $startDate = Carbon::now()->subMonths(5)->startOfMonth();
        $endDate = Carbon::now()->endOfMonth();

        // Untuk admin divisi/kepala divisi: pengeluaran untuk departments user (support multi-department)
        if ($userRole === 'admin divisi' || $userRole === 'kepala divisi') {
            $result = $this->getDepartmentExpenses($userDepartmentIds, $startDate, $endDate);
            $expenseLabels = $result['labels'];
            $expenseSeries = $result['series'];
        }

        // Untuk kepala gudang/admin gudang/superadmin: pengeluaran per department per bulan
        if (in_array($userRole, ['kepala gudang', 'admin gudang', 'superadmin', 'manager'])) {
            $result = $this->getAllDepartmentExpenses($startDate, $endDate);
            $expenseMonths = $result['months'];
            $expenseDataByMonth = $result['data'];
            $departmentIds = $result['departmentIds']; 
            $departments = $result['departments']; 
        } else {
            $departmentIds = []; 
            $departments = [];
        }

        // Data barang terpopuler (untuk admin divisi, kepala divisi, superadmin) - support multi-department
        if (in_array($userRole, ['admin divisi', 'kepala divisi', 'superadmin'])) {
            $result = $this->getPopularItems($userDepartmentIds);
            $jumlahPermintaan = $result['jumlahPermintaan'];
            $total = $result['total'];
            $label = $result['label'];
        }

        //Supplier stats (for supplier role)
        $supplierStats = null;
        if ($userRole === 'supplier') {
            $supplierId = $user->supplier_id ?? null;
            if ($supplierId) {
                $supplierStats = [
                    'total' => \App\Models\PurchaseOrder::where('supplier_id', $supplierId)->whereNotIn('status', ['draft'])->count(),
                    'sent' => \App\Models\PurchaseOrder::where('supplier_id', $supplierId)->where('status', 'sent')->count(),
                    'open' => \App\Models\PurchaseOrder::where('supplier_id', $supplierId)->where('status', 'open')->count(),
                    'partial' => \App\Models\PurchaseOrder::where('supplier_id', $supplierId)->where('status', 'partial')->count(),
                    'completed' => \App\Models\PurchaseOrder::where('supplier_id', $supplierId)->where('status', 'completed')->count(),
                ];
            } else {
                $supplierStats = [
                    'total' => 0,
                    'sent' => 0,
                    'open' => 0,
                    'partial' => 0,
                    'completed' => 0,
                ];
            }
        }

        return [
            'barang' => $barang,
            'barangMasuk' => $barangMasuk,
            'barangKeluar' => $barangKeluar,
            'userCount' => $userCount,
            'barangMinimum' => $barangMinimum,
            'barangMasukData' => $barangMasukData,
            'barangKeluarData' => $barangKeluarData,
            'ordersKadiv' => $ordersKadiv,
            'orders' => $orders,
            'ordersAdmin' => $ordersAdmin,
            'ordersReady' => $ordersReady,
            'pendingPbIns' => $pendingPbIns, // Tambahkan ini
            'ordersReadyCount' => $ordersReady->count(),
            'jumlahPermintaan' => $jumlahPermintaan,
            'permintaanPending' => $permintaan->where('status', 'Pending')->count(),
            'permintaanProses' => $permintaan->whereIn('status', ['Approved by Kadiv', 'Approved by Kagud', 'Ready'])->count(),
            'permintaanSelesai' => $permintaan->where('status', 'Completed')->count(),
            'total' => $total,
            'label' => $label,
            'departmentRequestLabels' => $departmentRequestLabels,
            'departmentRequestData' => $departmentRequestData,
            'departmentIds' => $departmentIds,
            'departments' => $departments,
            'departmentCodes' => $departmentCodes,
            'currentMonth' => $currentMonth,
            'departmentBudgets' => $departmentBudgets,
            'expenseLabels' => $expenseLabels,
            'expenseSeries' => $expenseSeries,
            'expenseMonths' => $expenseMonths,
            'expenseDataByMonth' => $expenseDataByMonth,
            'requestMonths' => $requestMonths,
            'requestDataByMonth' => $requestDataByMonth,
            'supplierStats' => $supplierStats,
            'userDepartmentIds' => $userDepartmentIds, // Add this for view
            'popularItemsByDepartment' => $result['popularItemsByDepartment'] ?? [],
            'hasMultipleDepartments' => $result['hasMultipleDepartments'] ?? false,
        ];
    }

    private function getUserDepartmentIds($user)
    {
        if ($user->userDepartments && $user->userDepartments->count() > 0) {
            return $user->userDepartments->pluck('department_id')->toArray();
        }
        
        // Fallback ke department lama
        return $user->department_id ? [$user->department_id] : [];
    }

    // Helper method untuk ambil department names
    private function getUserDepartmentNames($user)
    {
        if ($user->userDepartments && $user->userDepartments->count() > 0) {
            return $user->userDepartments->map(function ($ud) {
                return [
                    'id' => $ud->department_id,
                    'kode' => $ud->department->kode,
                    'nama' => $ud->department->nama_departemen,
                    'is_primary' => $ud->is_primary
                ];
            });
        }
        
        // Fallback ke department lama
        if ($user->department) {
            return collect([[
                'id' => $user->department->id,
                'kode' => $user->department->kode,
                'nama' => $user->department->nama_departemen,
                'is_primary' => true
            ]]);
        }
        
        return collect([]);
    }

    /** Data dashboard Spending (/spending-dashboard) */
    public function spending(): array
    {
        $user = Auth::user();
        $userRole = $user->role->role;

        // Get user's department IDs for multi-department support - TAMBAHKAN INI
        $userDepartmentIds = $this->getUserDepartmentIds($user);

        // Inisialisasi variabel
        $jumlahPermintaan = 0;
        $total = [];
        $label = [];
        $expenseLabels = [];
        $expenseSeries = [];
        $expenseMonths = [];
        $expenseDataByMonth = [];

        // Ambil data jumlah permintaan per departemen
        $departmentRequestsData = $this->getDepartmentRequests();
        $requestMonths = $departmentRequestsData['requestMonths'];
        $requestDataByMonth = $departmentRequestsData['requestDataByMonth'];
        $departmentIds = $departmentRequestsData['departmentIds'];
        $departments = $departmentRequestsData['departments'];
        $departmentCodes = $departmentRequestsData['departmentCodes'];
        $departmentRequestLabels = $departmentRequestsData['departmentRequestLabels'];
        $departmentRequestData = $departmentRequestsData['departmentRequestData'];
        $currentMonth = $departmentRequestsData['currentMonth'];

        // Ambil data department budgets berdasarkan role - UPDATE INI
        $departmentBudgets = $this->getDepartmentBudgets($user, $userRole, $userDepartmentIds);

        // Data pengeluaran (6 bulan terakhir)
        $startDate = Carbon::now()->subMonths(5)->startOfMonth();
        $endDate = Carbon::now()->endOfMonth();

        // Untuk kepala gudang/admin gudang/superadmin: pengeluaran per department per bulan
        if (in_array($userRole, ['kepala gudang', 'admin gudang', 'superadmin', 'manager'])) {
            $result = $this->getAllDepartmentExpenses($startDate, $endDate);
            $expenseMonths = $result['months'];
            $expenseDataByMonth = $result['data'];
            $departmentIds = $result['departmentIds']; 
            $departments = $result['departments']; 
        } else {
            $departmentIds = []; 
            $departments = [];
        }

        // Get data for cards budget alert and total permintaan
        $budgetAlertData = $this->getBudgetAlertData();
        $totalRequestData = $this->getTotalRequestData();
        $totalExpenseData = $this->getTotalExpenseData();
        $departmentRequests = $departmentRequestsData['departmentRequests'];
        $departmentCodeToId = collect($departmentRequests)->mapWithKeys(function ($item) {
            return [$item->department_code => $item->department_id];
        })->toArray();

        return [
            'jumlahPermintaan' => $jumlahPermintaan,
            'total' => $total,
            'label' => $label,
            'departmentRequestLabels' => $departmentRequestLabels,
            'departmentRequestData' => $departmentRequestData,
            'departmentIds' => $departmentIds,
            'departments' => $departments,
            'departmentCodes' => $departmentCodes,
            'currentMonth' => $currentMonth,
            'departmentBudgets' => $departmentBudgets,
            'expenseLabels' => $expenseLabels,
            'expenseSeries' => $expenseSeries,
            'expenseMonths' => $expenseMonths,
            'expenseDataByMonth' => $expenseDataByMonth,
            'requestMonths' => $requestMonths,
            'requestDataByMonth' => $requestDataByMonth,
            'budgetAlertData' => $budgetAlertData,
            'totalRequestData' => $totalRequestData,
            'totalExpenseData' => $totalExpenseData,
            'departmentCodeToId' => $departmentCodeToId,
        ];
    }

    /** Data dashboard Procurement (/procurement-dashboard) */
    public function procurement(): array
    {
        // Ambil data permintaan barang berdasarkan status
        $pbStatusCounts = [
            'pending' => \App\Models\PbIn::where('status', 'pending')->count(),
            'approved' => \App\Models\PbIn::where('status', 'approved')->count(),
            'open' => \App\Models\PbIn::where('status', 'open')->count(),
            'partial' => \App\Models\PbIn::where('status', 'partial')->count(),
            'completed' => \App\Models\PbIn::where('status', 'completed')->count(),
        ];
        
        // Ambil data PB terbaru
        $latestPbs = \App\Models\PbIn::with(['supplier', 'approvedBy'])
            ->orderBy('tanggal_pengajuan', 'desc')
            ->take(5)
            ->get();
        
        // Ambil data untuk partial delivery
        $partialDeliveryData = \App\Models\PbDetail::where('status', 'partial')
            ->with(['pbToSupplier', 'barang'])
            ->orderBy('updated_at', 'desc')
            ->take(5)
            ->get();
        
        // Hitungan total PB
        $totalPb = array_sum($pbStatusCounts);
        
        // Hitung persentase setiap status
        $pbStatusPercentages = [];
        if ($totalPb > 0) {
            foreach ($pbStatusCounts as $status => $count) {
                $pbStatusPercentages[$status] = round(($count / $totalPb) * 100, 1);
            }
        } else {
            foreach ($pbStatusCounts as $status => $count) {
                $pbStatusPercentages[$status] = 0;
            }
        }

        return [
            'pbStatusCounts' => $pbStatusCounts,
            'pbStatusPercentages' => $pbStatusPercentages,
            'totalPb' => $totalPb,
            'latestPbs' => $latestPbs,
            'partialDeliveryData' => $partialDeliveryData
        ];
    }


    private function getBudgetAlertData()
    {
        // Define threshold untuk budget alert (misal 20%)
        $threshold = 20;
        
        // Ambil data department budgets yang kurang dari threshold
        $alertDepartments = DepartmentBudget::with('department')
            ->where('periode', Carbon::now()->format('Y'))
            ->get()
            ->filter(function($budget) use ($threshold) {
                // Hitung persentase sisa budget terhadap budget awal
                if ($budget->saldo_awal == 0) return false;
                $percentage = ($budget->saldo_sisa / $budget->saldo_awal) * 100;
                return $percentage <= $threshold;
            });
        
        // Hitung jumlah department yang dalam status alert
        $alertCount = $alertDepartments->count();
        
        // Ambil nama department yang dalam status alert (max 3)
        $alertDepartmentNames = $alertDepartments->take(3)->pluck('department.kode')->toArray();
        
        // Persentase department dalam kondisi alert dari total department
        $totalDepartments = Department::count();
        $alertPercentage = $totalDepartments > 0 ? ($alertCount / $totalDepartments) * 100 : 0;
        
        return [
            'alertCount' => $alertCount,
            'alertDepartmentNames' => $alertDepartmentNames,
            'alertPercentage' => $alertPercentage
        ];
    }

    /**
     * Mengambil data untuk card total permintaan
     */
    private function getTotalRequestData()
    {
        // Ambil bulan-bulan yang ada data orders dari database
        $availableMonths = Order::select(
                DB::raw("DATE_FORMAT(created_at, '%Y-%m') as month_key"),
                DB::raw("DATE_FORMAT(created_at, '%M %Y') as month_label")
            )
            ->groupBy('month_key', 'month_label')
            ->orderBy('month_key', 'desc')
            ->get();

        // Get current month and previous month
        $currentMonth = Carbon::now();
        $previousMonth = Carbon::now()->subMonth();
        
        // Count requests for current month
        $currentMonthRequests = Order::whereMonth('created_at', $currentMonth->month)
            ->whereYear('created_at', $currentMonth->year)
            ->whereIn('status', ['Completed'])
            ->count();
        
        // Count requests for previous month
        $previousMonthRequests = Order::whereMonth('created_at', $previousMonth->month)
            ->whereYear('created_at', $previousMonth->year)
            ->whereIn('status', ['Completed'])
            ->count();
        
        // Calculate percentage change
        $percentageChange = 0;
        if ($previousMonthRequests > 0) {
            $percentageChange = (($currentMonthRequests - $previousMonthRequests) / $previousMonthRequests) * 100;
        }
        
        // Count processed requests for current month
        $processedRequests = Order::whereMonth('created_at', $currentMonth->month)
            ->whereYear('created_at', $currentMonth->year)
            ->whereIn('status', ['Completed'])
            ->count();
        
        // Calculate processing percentage
        $processingPercentage = $currentMonthRequests > 0 ? ($processedRequests / $currentMonthRequests) * 100 : 0;
        
        // Prepare data for all available months
        $months = [];
        $requestDataByMonth = [];
        
        foreach ($availableMonths as $monthData) {
            $monthKey = $monthData->month_key;
            $monthLabel = $monthData->month_label;
            
            // Parse tanggal untuk perhitungan
            $targetDate = Carbon::createFromFormat('Y-m', $monthKey)->startOfMonth();
            $previousTargetDate = $targetDate->copy()->subMonth();
            
            // Hitung jumlah permintaan bulan target
            $targetMonthRequests = Order::whereMonth('created_at', $targetDate->month)
                ->whereYear('created_at', $targetDate->year)
                ->count();
            
            // Hitung jumlah permintaan bulan sebelumnya
            $previousTargetRequests = Order::whereMonth('created_at', $previousTargetDate->month)
                ->whereYear('created_at', $previousTargetDate->year)
                ->count();
            
            // Hitung persentase perubahan
            $targetPercentageChange = 0;
            if ($previousTargetRequests > 0) {
                $targetPercentageChange = (($targetMonthRequests - $previousTargetRequests) / $previousTargetRequests) * 100;
            }
            
            // Hitung completion rate
            $targetCompletedRequests = Order::whereMonth('created_at', $targetDate->month)
                ->whereYear('created_at', $targetDate->year)
                ->whereIn('status', ['Completed'])
                ->count();
            
            $targetCompletionRate = $targetMonthRequests > 0 ? ($targetCompletedRequests / $targetMonthRequests) * 100 : 0;
            
            $months[$monthKey] = $monthLabel;
            $requestDataByMonth[$monthKey] = [
                'requests' => $targetMonthRequests,
                'change' => round($targetPercentageChange, 1),
                'completion' => round($targetCompletionRate, 0)
            ];
        }
        
        // Tentukan bulan terbaru yang ada data
        $latestMonthKey = $availableMonths->first() ? $availableMonths->first()->month_key : null;
        $latestMonthData = $latestMonthKey && isset($requestDataByMonth[$latestMonthKey]) 
            ? $requestDataByMonth[$latestMonthKey] 
            : null;
        
        return [
            'currentMonthRequests' => $latestMonthData ? $latestMonthData['requests'] : $currentMonthRequests,
            'percentageChange' => $latestMonthData ? $latestMonthData['change'] : $percentageChange,
            'processingPercentage' => $latestMonthData ? $latestMonthData['completion'] : $processingPercentage,
            'currentMonth' => $currentMonth->format('F Y'),
            'months' => $months,
            'requestDataByMonth' => $requestDataByMonth,
            'latestMonthKey' => $latestMonthKey
        ];
    }

    private function getTotalExpenseData()
    {
        // Ambil bulan-bulan yang ada data pengeluaran dari database
        $availableMonths = Order::select(
                DB::raw("DATE_FORMAT(created_at, '%Y-%m') as month_key"),
                DB::raw("DATE_FORMAT(created_at, '%M %Y') as month_label")
            )
            ->whereNotNull('total_cost')
            ->where('total_cost', '>', 0)
            ->groupBy('month_key', 'month_label')
            ->orderBy('month_key', 'desc')
            ->get();

        // Get current month and previous month
        $currentMonth = Carbon::now();
        $previousMonth = Carbon::now()->subMonth();
        
        // Calculate current month expenses
        $currentMonthExpenses = Order::whereMonth('created_at', $currentMonth->month)
            ->whereYear('created_at', $currentMonth->year)
            ->sum('total_cost') ?? 0;
        
        // Calculate previous month expenses
        $previousMonthExpenses = Order::whereMonth('created_at', $previousMonth->month)
            ->whereYear('created_at', $previousMonth->year)
            ->sum('total_cost') ?? 0;
        
        // Calculate percentage change
        $percentageChange = 0;
        if ($previousMonthExpenses > 0) {
            $percentageChange = (($currentMonthExpenses - $previousMonthExpenses) / $previousMonthExpenses) * 100;
        }

        // Get total budget for current month (sum of all departments)
        $totalMonthlyBudget = DepartmentBudget::where('periode', $currentMonth->format('Y'))
            ->sum('saldo_awal') / 12; // Assuming annual budget divided by 12

        // Calculate budget usage percentage
        $budgetUsage = $totalMonthlyBudget > 0 ? ($currentMonthExpenses / $totalMonthlyBudget) * 100 : 0;
        
        // Prepare data for all available months
        $months = [];
        $expenseDataByMonth = [];
        
        foreach ($availableMonths as $monthData) {
            $monthKey = $monthData->month_key;
            $monthLabel = $monthData->month_label;
            
            // Parse tanggal untuk perhitungan
            $targetDate = Carbon::createFromFormat('Y-m', $monthKey)->startOfMonth();
            $previousTargetDate = $targetDate->copy()->subMonth();
            
            // Hitung total pengeluaran bulan target
            $targetMonthExpenses = Order::whereMonth('created_at', $targetDate->month)
                ->whereYear('created_at', $targetDate->year)
                ->sum('total_cost') ?? 0;
            
            // Hitung total pengeluaran bulan sebelumnya
            $previousTargetExpenses = Order::whereMonth('created_at', $previousTargetDate->month)
                ->whereYear('created_at', $previousTargetDate->year)
                ->sum('total_cost') ?? 0;
            
            // Hitung persentase perubahan
            $targetPercentageChange = 0;
            if ($previousTargetExpenses > 0) {
                $targetPercentageChange = (($targetMonthExpenses - $previousTargetExpenses) / $previousTargetExpenses) * 100;
            }
            
            // Hitung budget usage untuk bulan target
            $targetBudgetUsage = $totalMonthlyBudget > 0 ? ($targetMonthExpenses / $totalMonthlyBudget) * 100 : 0;
            
            $months[$monthKey] = $monthLabel;
            $expenseDataByMonth[$monthKey] = [
                'expense' => $targetMonthExpenses,
                'change' => round($targetPercentageChange, 1),
                'budgetUsage' => round($targetBudgetUsage, 0),
                'formattedExpense' => 'Rp ' . number_format($targetMonthExpenses, 0, ',', '.')
            ];
        }
        
        // Tentukan bulan terbaru yang ada data
        $latestMonthKey = $availableMonths->first() ? $availableMonths->first()->month_key : null;
        $latestMonthData = $latestMonthKey && isset($expenseDataByMonth[$latestMonthKey]) 
            ? $expenseDataByMonth[$latestMonthKey] 
            : null;
        
        return [
            'currentMonthExpenses' => $latestMonthData ? $latestMonthData['expense'] : $currentMonthExpenses,
            'formattedExpenses' => $latestMonthData ? $latestMonthData['formattedExpense'] : 'Rp ' . number_format($currentMonthExpenses, 0, ',', '.'),
            'percentageChange' => $latestMonthData ? $latestMonthData['change'] : round($percentageChange, 1),
            'budgetUsage' => $latestMonthData ? $latestMonthData['budgetUsage'] : round($budgetUsage, 0),
            'currentMonth' => $currentMonth->format('F Y'),
            'months' => $months,
            'expenseDataByMonth' => $expenseDataByMonth,
            'latestMonthKey' => $latestMonthKey
        ];
    }

    private function getDepartmentRequests()
    {
        // Tentukan rentang waktu 6 bulan terakhir
        $startDate = Carbon::now()->subMonths(5)->startOfMonth();
        $endDate = Carbon::now()->endOfMonth();

        // Ambil data permintaan per departemen
        $departmentRequests = DB::table('orders')
            ->join('departments', 'orders.department_id', '=', 'departments.id')
            ->select(
                'departments.id as department_id',
                'departments.nama_departemen as department_name',
                'departments.kode as department_code',
                DB::raw("DATE_FORMAT(orders.created_at, '%Y-%m') as month"),
                DB::raw('COUNT(orders.id) as request_count')
            )
            ->whereBetween('orders.created_at', [$startDate, $endDate])
            ->groupBy('departments.id', 'departments.nama_departemen', 'departments.kode', 'month')
            ->orderBy('month', 'asc')
            ->get();

        // Format data untuk grafik
        $requestMonths = $departmentRequests->pluck('month')->unique()->values()->toArray();
        $departments = $departmentRequests->pluck('department_name')->unique()->values()->toArray();
        $departmentCodes = $departmentRequests->pluck('department_code')->unique()->values()->toArray();
        $departmentIds = $departmentRequests->pluck('department_id')->unique()->values()->toArray();

        // Format data: [month => [department_code => request_count]]
        $requestDataByMonth = [];
        foreach ($requestMonths as $month) {
            $requestDataByMonth[$month] = [];
            foreach ($departmentCodes as $code) {
                $requestDataByMonth[$month][$code] = 0;
            }
        }

        foreach ($departmentRequests as $request) {
            $requestDataByMonth[$request->month][$request->department_code] = (int) $request->request_count;
        }

        // Format requestMonths untuk dropdown
        $requestMonths = array_map(function ($month) {
            return Carbon::createFromFormat('Y-m', $month)->format('M Y');
        }, $requestMonths);

        // Data untuk bulan saat ini (default)
        $currentMonth = Carbon::now()->format('M Y');
        $currentMonthRaw = Carbon::now()->format('Y-m');
        $departmentRequestLabels = isset($requestDataByMonth[$currentMonthRaw]) 
            ? array_keys($requestDataByMonth[$currentMonthRaw]) 
            : [];
        $departmentRequestData = isset($requestDataByMonth[$currentMonthRaw]) 
            ? array_values($requestDataByMonth[$currentMonthRaw]) 
            : [];

        return [
            'requestMonths' => $requestMonths,
            'requestDataByMonth' => $requestDataByMonth,
            'departmentIds' => $departmentIds,
            'departments' => $departments,
            'departmentCodes' => $departmentCodes,
            'departmentRequestLabels' => $departmentRequestLabels,
            'departmentRequestData' => $departmentRequestData,
            'currentMonth' => $currentMonth,
            'departmentRequests' => $departmentRequests,
        ];
    }

    /**
     * Ambil data department budgets berdasarkan role user
     */
    private function getDepartmentBudgets($user, $userRole, $userDepartmentIds)
    {
        if (in_array($userRole, ['kepala gudang', 'admin gudang', 'superadmin', 'manager'])) {
            // Untuk kepala gudang/admin gudang/superadmin, ambil semua department budgets
            return DepartmentBudget::with('department')
                ->where('periode', Carbon::now()->format('Y'))
                ->get();
        } else {
            // Untuk admin divisi/kepala divisi, ambil budget untuk semua departments yang dimiliki
            return DepartmentBudget::with('department')
                ->whereIn('department_id', $userDepartmentIds)
                ->where('periode', Carbon::now()->format('Y'))
                ->get();
        }
    }

    /**
     * Ambil orders untuk kepala divisi
     */
    private function getOrdersForKepalaDivisi($userRole, $userDepartmentIds)
    {
        if ($userRole === 'kepala divisi') {
            return Order::where('status', 'Pending')
                ->whereNull('tanggal_approve_kadiv')
                ->whereIn('department_id', $userDepartmentIds)
                ->get();
        }
        return collect();
    }

    /**
     * Ambil orders ready untuk admin divisi/kepala divisi
     */
    private function getOrdersReady($userRole, $userDepartmentIds)
    {
        if ($userRole === 'admin divisi' || $userRole === 'kepala divisi') {
            return Order::where('status', 'Ready')
                ->whereIn('department_id', $userDepartmentIds)
                ->get();
        }
        return collect();
    }

    /**
     * Ambil orders untuk kepala gudang
     */
    private function getOrdersForKepalaGudang($userRole)
    {
        if ($userRole === 'kepala gudang') {
            return Order::where('status', 'Approved by Kadiv')
                ->whereNull('tanggal_approve_kagud')
                ->get();
        }
        return collect();
    }

    /**
     * Ambil orders untuk admin gudang
     */
    private function getOrdersForAdminGudang($userRole)
    {
        if ($userRole === 'admin gudang') {
            return Order::where('status', 'Approved by Kagud')
                ->whereDoesntHave('barangKeluar')
                ->get();
        }
        return collect();
    }

    /**
     * Ambil data pengeluaran untuk department tertentu (admin divisi/kepala divisi)
     */
    private function getDepartmentExpenses($departmentIds, $startDate, $endDate)
    {
        $departmentExpenses = DB::table('orders')
            ->join('departments', 'orders.department_id', '=', 'departments.id')
            ->select(
                'departments.id as department_id',
                'departments.kode as department_code',
                'departments.nama_departemen as department_name',
                DB::raw("DATE_FORMAT(orders.created_at, '%Y-%m') as month"),
                DB::raw('SUM(COALESCE(orders.total_cost, 0)) as total_expense') // GUNAKAN total_cost
            )
            ->whereIn('orders.department_id', $departmentIds)
            ->whereBetween('orders.created_at', [$startDate, $endDate])
            ->groupBy('departments.id', 'departments.kode', 'departments.nama_departemen', 'month')
            ->orderBy('month', 'asc')
            ->get();

        // Rest of the method remains the same...
        $months = [];
        $currentDate = Carbon::now()->endOfMonth();
        for ($i = 5; $i >= 0; $i--) {
            $month = $currentDate->copy()->subMonths($i);
            $months[] = $month->format('Y-m');
        }

        $departments = $departmentExpenses->groupBy('department_id')->map(function ($items) {
            $first = $items->first();
            return [
                'id' => $first->department_id,
                'kode' => $first->department_code,
                'nama' => $first->department_name
            ];
        })->values();

        $expenseDataByDepartment = [];
        foreach ($departments as $dept) {
            $expenseDataByDepartment[$dept['kode']] = array_fill(0, count($months), 0);
        }

        foreach ($departmentExpenses as $expense) {
            $monthIndex = array_search($expense->month, $months);
            if ($monthIndex !== false) {
                $expenseDataByDepartment[$expense->department_code][$monthIndex] = (int) $expense->total_expense;
            }
        }

        $expenseLabels = array_map(function ($month) {
            return Carbon::createFromFormat('Y-m', $month)->format('M Y');
        }, $months);

        $expenseSeries = [];
        foreach ($departments as $dept) {
            $expenseSeries[] = [
                'name' => $dept['kode'],
                'data' => $expenseDataByDepartment[$dept['kode']],
            ];
        }

        return [
            'labels' => $expenseLabels,
            'series' => $expenseSeries,
        ];
    }

    /**
     * Ambil data pengeluaran semua department (kepala gudang/admin gudang/superadmin)
     */
    private function getAllDepartmentExpenses($startDate, $endDate)
    {
        $departmentExpenses = DB::table('orders')
            ->join('departments', 'orders.department_id', '=', 'departments.id')
            ->select(
                'departments.id as department_id',
                'departments.nama_departemen as department_name',
                'departments.kode as department_code',
                DB::raw("DATE_FORMAT(orders.created_at, '%Y-%m') as month"),
                DB::raw('SUM(COALESCE(orders.total_cost, 0)) as total_expense') // GUNAKAN total_cost
            )
            ->whereBetween('orders.created_at', [$startDate, $endDate])
            ->groupBy('departments.id', 'departments.nama_departemen', 'departments.kode', 'month')
            ->orderBy('month', 'asc')
            ->get();

        // Rest remains the same...
        $departments = $departmentExpenses->pluck('department_name')->unique()->values()->toArray();
        $departmentIds = $departmentExpenses->pluck('department_id')->unique()->values()->toArray();
        $departmentCodes = $departmentExpenses->pluck('department_code')->unique()->values()->toArray();
        $expenseMonths = $departmentExpenses->pluck('month')->unique()->values()->toArray();

        $expenseDataByMonth = [];
        foreach ($expenseMonths as $month) {
            $expenseDataByMonth[$month] = [];
            foreach ($departmentCodes as $code) {
                $expenseDataByMonth[$month][$code] = 0;
            }
        }

        foreach ($departmentExpenses as $expense) {
            $expenseDataByMonth[$expense->month][$expense->department_code] = (int) $expense->total_expense;
        }

        $expenseMonths = array_map(function ($month) {
            return Carbon::createFromFormat('Y-m', $month)->format('M Y');
        }, $expenseMonths);

        return [
            'months' => $expenseMonths,
            'data' => $expenseDataByMonth,
            'departmentIds' => $departmentIds,
            'departments' => $departments,
            'departmentCodes' => $departmentCodes
        ];
    }

    /**
     * Ambil data barang terpopuler (admin divisi/kepala divisi/superadmin)
     */
    private function getPopularItems($departmentIds)
    {
        // Get popular items for each department separately
        $popularItemsByDepartment = [];
        $departmentNames = Department::whereIn('id', $departmentIds)->get()->keyBy('id');
        
        foreach ($departmentIds as $departmentId) {
            $barangPalingBanyakDiminta = DB::table('order_items')
                ->join('orders', 'order_items.order_id', '=', 'orders.id')
                ->join('barangs', 'order_items.barang_id', '=', 'barangs.id')
                ->select('barangs.nama_barang', DB::raw('SUM(order_items.quantity) as total'))
                ->where('orders.department_id', $departmentId)
                ->where('orders.status', 'Completed')
                ->groupBy('barangs.nama_barang')
                ->orderBy('total', 'desc')
                ->take(5)
                ->get();

            $total = $barangPalingBanyakDiminta->pluck('total')
                ->map(function ($value) {
                    return (int) $value;
                })->toArray();

            $label = $barangPalingBanyakDiminta->pluck('nama_barang')->toArray();
            
            $department = $departmentNames->get($departmentId);
            $popularItemsByDepartment[] = [
                'department_id' => $departmentId,
                'department_kode' => $department ? $department->kode : 'Unknown',
                'department_nama' => $department ? $department->nama_departemen : 'Unknown',
                'total' => $total,
                'label' => $label,
                'has_data' => count($total) > 0,
                'total_requests' => Order::where('department_id', $departmentId)->count()
            ];
        }
        
        // Get total requests across all departments
        $jumlahPermintaan = Order::whereIn('department_id', $departmentIds)->count();
        
        // For single department backward compatibility
        if (count($departmentIds) == 1) {
            $singleDept = $popularItemsByDepartment[0] ?? null;
            return [
                'jumlahPermintaan' => $jumlahPermintaan,
                'total' => $singleDept['total'] ?? [],
                'label' => $singleDept['label'] ?? [],
                'popularItemsByDepartment' => $popularItemsByDepartment,
                'hasMultipleDepartments' => false
            ];
        }

        return [
            'jumlahPermintaan' => $jumlahPermintaan,
            'total' => [], // Empty for multi-department
            'label' => [], // Empty for multi-department
            'popularItemsByDepartment' => $popularItemsByDepartment,
            'hasMultipleDepartments' => true
        ];
    }
}
