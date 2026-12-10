<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\PbIn;
use App\Services\BarangKeluarService;
use App\Services\OrderService;
use Illuminate\Support\Facades\Auth;

/**
 * Halaman permintaan barang. Proses data ditangani komponen Livewire:
 * OrderTable (daftar, approve, hapus, complete), OrderForm (buat/edit), BarangKeluarForm (scan),
 * OrderRejectForm (kelola reject item), OrderReturnForm (return & tukar barang).
 */
class OrderController extends Controller
{
    public function index()
    {
        return view('orders.index');
    }

    public function create()
    {
        return view('orders.create');
    }

    public function edit(Order $order)
    {
        return view('orders.edit', ['order' => $order, 'dari' => request('from')]);
    }

    public function scan($id)
    {
        $order = Order::findOrFail($id);

        // Hanya bisa discan bila ada item disetujui, qty > 0, bukan "Barang rekondisi"
        if (!app(BarangKeluarService::class)->itemBisaDiscan($order)) {
            return redirect()->route('orders.index')
                ->with('error', 'Tidak ada barang yang bisa di-scan untuk order ini.');
        }

        return view('barang-keluar.create', ['order' => $order]);
    }

    public function manageRejection($id)
    {
        $order = Order::findOrFail($id);

        if (!$order->orderItems()->where('is_approved', true)->exists()) {
            return redirect()->route('orders.index')->with('error', 'Tidak ada barang yang di-approve untuk order ini.');
        }

        return view('orders.manage-rejection', compact('order'));
    }

    public function showReturn($id)
    {
        $order = Order::findOrFail($id);

        if (!in_array(Auth::user()->role->role, ['admin gudang', 'kepala gudang', 'superadmin'])) {
            return redirect()->route('orders.index')->with('error', 'Anda tidak memiliki akses untuk melakukan return.');
        }
        if (!in_array($order->status, ['Ready', 'Completed'])) {
            return redirect()->route('orders.index')->with('error', 'Order dengan status ini tidak dapat di-return.');
        }
        if (OrderService::itemBisaReturn($order)->isEmpty()) {
            return redirect()->route('orders.index')->with('error', 'Tidak ada barang yang dapat di-return dari order ini.');
        }

        return view('orders.return', ['order' => $order, 'dari' => request('from')]);
    }

    public function print($id)
    {
        $order = Order::with(['orderItems.barang', 'department', 'requester'])->findOrFail($id);

        return view('orders.print', compact('order'));
    }

    public function warehouseMonitor()
    {
        $readyOrders = Order::with(['department', 'requester'])
            ->where('status', 'Ready')
            ->orderBy('created_at', 'desc')
            ->get();

        return view('orders.warehouse-monitor', compact('readyOrders'));
    }

    /**
     * Jumlah notifikasi untuk badge sidebar, per role.
     */
    public function getNotificationCounts()
    {
        $user = Auth::user();
        $role = $user->role->role;
        $dept = OrderService::userDepartmentIds($user);

        $counts = ['pb_out_count' => 0, 'pb_in_count' => 0];

        if (in_array($role, ['admin divisi', 'kepala divisi'])) {
            $counts['pb_out_count'] = Order::whereIn('department_id', $dept)
                ->whereIn('status', ['Pending', 'Approved by Kadiv', 'Approved by Kagud', 'Ready'])
                ->count();
        } elseif ($role === 'kepala gudang') {
            $counts['pb_out_count'] = Order::where('status', 'Approved by Kadiv')->count();
        } elseif ($role === 'admin gudang') {
            $counts['pb_out_count'] = Order::whereIn('status', ['Approved by Kadiv', 'Approved by Kagud', 'Ready'])->count();
        } elseif ($role === 'superadmin') {
            $counts['pb_out_count'] = Order::whereNotIn('status', ['Completed', 'Rejected'])->count();
        }

        if (in_array($role, ['superadmin', 'kepala gudang', 'admin gudang', 'manager', 'staff'])) {
            $counts['pb_in_count'] = PbIn::where('status', 'pending')->count();
        }

        return response()->json($counts);
    }
}
