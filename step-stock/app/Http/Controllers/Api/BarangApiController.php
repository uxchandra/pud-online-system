<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class BarangApiController extends Controller
{
    /**
     * Get barang dengan UOM box only untuk maintenance project
     */
    public function getBarangBoxOnly(Request $request): JsonResponse
    {
        try {
            $query = Barang::where('uom', 'RIM')
                ->with(['jenis:id,jenis_barang', 'supplier:id,nama'])
                ->select([
                    'id',
                    'kode',
                    'nama_barang',
                    'nama_barang_apb',
                    'jenis_id',
                    'subkategori',
                    'size',
                    'price',
                    'uom',
                    'stok',
                    'supplier_id'
                ]);

            // Optional: filter berdasarkan status aktif (jika ada field status)
            // $query->where('status', 'active');

            // Optional: pagination
            if ($request->has('per_page')) {
                $perPage = min($request->per_page, 100); // Max 100 items per page
                $barangs = $query->paginate($perPage);
            } else {
                $barangs = $query->get();
            }

            return response()->json([
                'success' => true,
                'message' => 'Data barang berhasil diambil',
                'data' => $barangs
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil data barang',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Search barang dengan UOM box
     */
    public function searchBarang(Request $request): JsonResponse
    {
        try {
            $search = $request->get('q', '');
            
            $query = Barang::where('uom', 'RIM')
                ->with(['jenis:id,jenis_barang', 'supplier:id,nama'])
                ->select([
                    'id',
                    'kode',
                    'nama_barang',
                    'nama_barang_apb',
                    'jenis_id',
                    'subkategori',
                    'size',
                    'price',
                    'uom',
                    'stok',
                    'supplier_id'
                ]);

            if (!empty($search)) {
                $query->where(function($q) use ($search) {
                    $q->where('nama_barang', 'LIKE', "%{$search}%")
                      ->orWhere('kode', 'LIKE', "%{$search}%")
                      ->orWhere('nama_barang_apb', 'LIKE', "%{$search}%");
                });
            }

            $barangs = $query->limit(50)->get(); // Limit untuk performance

            return response()->json([
                'success' => true,
                'message' => 'Data barang berhasil diambil',
                'data' => $barangs
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mencari data barang',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}