<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Barang;
use App\Models\Department;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class OrderApiController extends Controller
{
    /**
     * Create order dari sistem external (Simfati)
     * POST /api/orders
     */
    public function store(Request $request)
    {
        try {
            // Validasi input
            $validator = Validator::make($request->all(), [
                'requester_name' => 'required|string|max:255',
                'department_id' => 'required|integer|exists:departments,id',
                'items' => 'required|array|min:1',
                'items.*.barang_id' => 'required|integer|exists:barangs,id',
                'items.*.quantity' => 'required|integer|min:1',
                'items.*.keterangan' => 'required|string|max:500',
                'catatan' => 'nullable|string|max:1000',
                'external_source' => 'required|string|in:simfati,other',
            ]);

            if ($validator->fails()) {
                Log::warning('Validation failed for external order', [
                    'errors' => $validator->errors(),
                    'input' => $request->all()
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Validasi gagal',
                    'errors' => $validator->errors()
                ], 422);
            }

            DB::beginTransaction();

            // Validasi department exists
            $department = Department::find($request->department_id);
            if (!$department) {
                return response()->json([
                    'success' => false,
                    'message' => 'Department tidak ditemukan'
                ], 404);
            }

            // Buat Order
            $order = Order::create([
                'requester_name' => $request->requester_name,
                'requester_id' => null, // Dari sistem external, jadi null
                'department_id' => $request->department_id,
                'status' => 'Pending',
                'catatan' => $request->catatan,
                'tanggal_order' => now(),
                'source_system' => 'external', // Dari sistem lain
                'external_source' => $request->external_source, // simfati
            ]);

            $totalCost = 0;
            $totalQuantity = 0;

            // Buat Order Items
            foreach ($request->items as $item) {
                // Validasi barang exists
                $barang = Barang::find($item['barang_id']);
                if (!$barang) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => "Barang dengan ID {$item['barang_id']} tidak ditemukan"
                    ], 404);
                }

                $price = $barang->price ?? $barang->harga ?? 0;
                $quantity = intval($item['quantity']);

                OrderItem::create([
                    'order_id' => $order->id,
                    'barang_id' => $item['barang_id'],
                    'quantity' => $quantity,
                    'price' => $price,
                    'keterangan' => $item['keterangan'],
                    'is_approved' => null,  // Pending status - will be approved/rejected later
                ]);

                $totalCost += ($price * $quantity);
                $totalQuantity += $quantity;
            }

            // Update total cost
            $order->update(['total_cost' => $totalCost]);

            DB::commit();

            // Log untuk audit trail
            Log::info('Order created from external system', [
                'order_id' => $order->id,
                'source' => $request->external_source,
                'requester_name' => $request->requester_name,
                'department_id' => $request->department_id,
                'items_count' => count($request->items),
                'total_quantity' => $totalQuantity,
                'total_cost' => $totalCost
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Order berhasil dibuat',
                'data' => [
                    'order_id' => $order->id,
                    'status' => $order->status,
                    'tanggal_order' => $order->tanggal_order,
                    'total_items' => $totalQuantity,
                    'total_cost' => $totalCost
                ]
            ], 201);

        } catch (\Illuminate\Database\QueryException $e) {
            DB::rollBack();
            
            Log::error('Database error creating order from external system', [
                'error' => $e->getMessage(),
                'error_info' => $e->errorInfo ?? 'N/A'
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Database error: ' . $e->getMessage()
            ], 500);

        } catch (\Exception $e) {
            DB::rollBack();
            
            Log::error('Error creating order from external system', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal membuat order: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get order status
     * GET /api/orders/{order_id}
     */
    public function show($orderId)
    {
        try {
            $order = Order::with('orderItems.barang')->find($orderId);

            if (!$order) {
                return response()->json([
                    'success' => false,
                    'message' => 'Order tidak ditemukan'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $order
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil data order'
            ], 500);
        }
    }
}