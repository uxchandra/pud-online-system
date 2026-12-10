<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

/**
 * Halaman dashboard. Isi & datanya ditangani komponen Livewire
 * (DashboardInventory, DashboardSpending, DashboardProcurement) lewat App\Services\DashboardData.
 */
class DashboardController extends Controller
{
    public function index()
    {
        if (auth()->user() && auth()->user()->role && auth()->user()->role->role === 'admin scanner') {
            return redirect()->route('mobile.dashboard');
        }

        return view('dashboard');
    }

    public function spending()
    {
        return view('dashboard-spending');
    }

    public function procurement()
    {
        return view('dashboard-procurement');
    }

    public function mobile()
    {
        if (auth()->user() && auth()->user()->role && auth()->user()->role->role !== 'admin scanner') {
            return redirect()->route('dashboard');
        }

        return view('mobile-dashboard');
    }

    /**
     * Method untuk debugging - cek data pengeluaran
     * Tambahkan ini di DashboardController untuk mengecek data
     */
    public function debugExpenses()
    {
        $startDate = Carbon::now()->subMonths(5)->startOfMonth();
        $endDate = Carbon::now()->endOfMonth();
        
        // 1. Cek total orders per department dengan berbagai status
        $ordersByStatus = DB::table('orders')
            ->join('departments', 'orders.department_id', '=', 'departments.id')
            ->select(
                'departments.kode as dept_code',
                'orders.status',
                DB::raw('COUNT(*) as order_count'),
                DB::raw('SUM(COALESCE(orders.total_cost, 0)) as total_from_order'),
            )
            ->whereBetween('orders.created_at', [$startDate, $endDate])
            ->groupBy('departments.kode', 'orders.status')
            ->get();
        
        // 2. Cek total dari order_items vs total_cost di orders
        $comparisonData = DB::table('orders')
            ->join('departments', 'orders.department_id', '=', 'departments.id')
            ->leftJoin('order_items', 'orders.id', '=', 'order_items.order_id')
            ->leftJoin('barangs', 'order_items.barang_id', '=', 'barangs.id')
            ->select(
                'orders.id',
                'departments.kode as dept_code',
                'orders.status',
                'orders.total_cost as order_total_cost',
                DB::raw('SUM(order_items.quantity * COALESCE(barangs.price, 0)) as calculated_total')
            )
            ->whereBetween('orders.created_at', [$startDate, $endDate])
            ->groupBy('orders.id', 'departments.kode', 'orders.status', 'orders.total_cost')
            ->get();
        
        // 3. Cek order yang tidak memiliki order_items
        $ordersWithoutItems = DB::table('orders')
            ->join('departments', 'orders.department_id', '=', 'departments.id')
            ->leftJoin('order_items', 'orders.id', '=', 'order_items.order_id')
            ->select('orders.id', 'departments.kode', 'orders.status', 'orders.total_cost')
            ->whereNull('order_items.id')
            ->whereBetween('orders.created_at', [$startDate, $endDate])
            ->get();
        
        // 4. Cek barang yang tidak memiliki harga
        $itemsWithoutPrice = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->join('barangs', 'order_items.barang_id', '=', 'barangs.id')
            ->join('departments', 'orders.department_id', '=', 'departments.id')
            ->select('order_items.id', 'departments.kode', 'barangs.nama_barang', 'barangs.price')
            ->where(function($query) {
                $query->whereNull('barangs.price')
                    ->orWhere('barangs.price', 0);
            })
            ->whereBetween('orders.created_at', [$startDate, $endDate])
            ->get();
        
        return response()->json([
            'orders_by_status' => $ordersByStatus,
            'comparison_data' => $comparisonData,
            'orders_without_items' => $ordersWithoutItems,
            'items_without_price' => $itemsWithoutPrice,
            'debug_info' => [
                'start_date' => $startDate->format('Y-m-d'),
                'end_date' => $endDate->format('Y-m-d'),
                'total_orders' => Order::whereBetween('created_at', [$startDate, $endDate])->count(),
                'completed_orders' => Order::where('status', 'Completed')->whereBetween('created_at', [$startDate, $endDate])->count()
            ]
        ]);
    }
}