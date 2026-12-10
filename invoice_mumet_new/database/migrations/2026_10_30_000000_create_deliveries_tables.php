<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Surat jalan (delivery) supplier untuk PO warehouse.
 * Alur: supplier membuat & mencetak SJ dari PO yang sudah Signed -> SJ diambil gudang (sync_outbox, delivery.created)
 * -> gudang Scan SJ saat barang datang -> qty diterima dikirim balik (event delivery.received).
 * Admin/manager memantau lewat menu Delivery (Outstanding PO & Surat Jalan).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deliveries', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('nomor_sj')->unique();
            $table->foreignId('po_warehouse_id')->constrained('po_warehouse');
            $table->foreignId('supplier_id')->constrained('users');
            $table->date('tanggal_kirim');
            $table->string('driver')->nullable();
            $table->string('no_kendaraan', 30)->nullable();
            $table->text('catatan')->nullable();
            // shipped (dalam pengiriman) -> received / partial (qty diterima kurang) ; shipped -> cancelled
            $table->string('status', 20)->default('shipped')->index();
            $table->dateTime('tanggal_terima')->nullable();
            $table->string('diterima_oleh')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('delivery_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_id')->constrained('deliveries')->cascadeOnDelete();
            $table->uuid('uuid')->unique();
            $table->foreignId('po_warehouse_item_id')->constrained('po_warehouse_items');
            $table->string('kode_barang')->nullable();
            $table->string('nama_barang');
            $table->string('satuan', 50)->nullable();
            $table->unsignedInteger('qty_kirim');
            $table->unsignedInteger('qty_terima')->nullable()->comment('diisi dari Scan SJ di gudang');
            $table->timestamps();
        });

        // Grup Delivery tepat di bawah grup Purchase Order
        $poWarehouse = DB::table('menus')->where('key', 'admin_po_warehouse')->value('sort_order') ?? 6;
        DB::table('menus')->where('sort_order', '>', $poWarehouse)->increment('sort_order', 2);

        $menuIds = [];
        foreach ([
            ['Outstanding PO', 'admin_delivery_outstanding', 'admin.delivery.outstanding', $poWarehouse + 1],
            ['Surat Jalan', 'admin_delivery_list', 'admin.delivery.index', $poWarehouse + 2],
        ] as [$nama, $key, $route, $urutan]) {
            $menuIds[] = DB::table('menus')->insertGetId([
                'name'       => $nama,
                'key'        => $key,
                'route_name' => $route,
                // Ikon truk; ikon menu pertama dipakai sebagai ikon grup di sidebar
                'icon'       => 'M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0zM13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0',
                'group'      => 'Delivery',
                'sort_order' => $urutan,
                'is_active'  => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        foreach (DB::table('roles')->whereIn('name', ['admin', 'manager'])->pluck('id') as $roleId) {
            foreach ($menuIds as $menuId) {
                DB::table('role_menu_permissions')->insertOrIgnore([
                    'role_id' => $roleId, 'menu_id' => $menuId, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        $menus = DB::table('menus')->whereIn('key', ['admin_delivery_outstanding', 'admin_delivery_list'])->get();
        if ($menus->isNotEmpty()) {
            DB::table('role_menu_permissions')->whereIn('menu_id', $menus->pluck('id'))->delete();
            DB::table('menus')->whereIn('id', $menus->pluck('id'))->delete();
            DB::table('menus')->where('sort_order', '>', $menus->max('sort_order'))->decrement('sort_order', $menus->count());
        }

        Schema::dropIfExists('delivery_items');
        Schema::dropIfExists('deliveries');
    }
};
