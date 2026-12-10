<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PB (permintaan barang) dari sistem gudang step-stock + tabel sinkronisasi antar sistem.
 * PB dibuat di gudang lalu dikirim ke sini; setelah itu pemilik datanya sistem invoice
 * (manager approve/edit qty/isi PO), sedangkan qty diterima tetap dilaporkan dari gudang.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pb_warehouse', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->unsignedBigInteger('source_id')->nullable()->comment('id pb_in di step-stock');
            $table->string('nomor_pb')->unique();
            $table->dateTime('tanggal_pengajuan');
            $table->string('dibuat_oleh')->nullable();
            $table->text('catatan')->nullable();
            // menunggu -> approved/rejected; approved -> partial -> closed mengikuti penerimaan di gudang
            $table->string('status', 20)->default('menunggu')->index();
            $table->text('catatan_manager')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('approved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('pb_warehouse_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pb_warehouse_id')->constrained('pb_warehouse')->cascadeOnDelete();
            $table->uuid('uuid')->unique();
            // Salinan data barang saat PB dibuat (master barang tetap di gudang)
            $table->string('kode_barang')->nullable();
            $table->string('nama_barang');
            $table->string('satuan', 50)->nullable();
            $table->string('supplier_gudang')->nullable()->comment('nama supplier barang menurut gudang');
            $table->unsignedInteger('qty_diminta');
            $table->unsignedInteger('qty_disetujui')->nullable();
            $table->unsignedInteger('qty_diterima')->default(0);
            $table->string('status', 20)->default('menunggu')->comment('menunggu/approved/rejected');
            $table->foreignId('purchase_order_id')->nullable()->constrained('purchase_orders')->nullOnDelete();
            $table->timestamps();
        });

        // Perubahan dari sistem ini yang diambil gudang (GET /api/sync/changes?after=id)
        Schema::create('sync_outbox', function (Blueprint $table) {
            $table->id();
            $table->string('type', 50);
            $table->json('payload');
            $table->timestamp('created_at')->nullable();
        });

        // Event dari gudang yang sudah diproses, supaya kiriman ulang (retry) tidak diproses dua kali
        Schema::create('sync_inbox', function (Blueprint $table) {
            $table->id();
            $table->uuid('event_uuid')->unique();
            $table->string('type', 50);
            $table->timestamp('processed_at')->nullable();
        });

        // Role manager: yang menyetujui/mengubah PB gudang
        $managerId = DB::table('roles')->where('name', 'manager')->value('id')
            ?? DB::table('roles')->insertGetId([
                'name'        => 'manager',
                'description' => 'Manager - persetujuan permintaan barang gudang',
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);

        $menuIds = DB::table('menus')->whereIn('key', ['admin_dashboard', 'admin_permintaan_warehouse', 'admin_po_list'])->pluck('id');
        foreach ($menuIds as $menuId) {
            DB::table('role_menu_permissions')->insertOrIgnore([
                'role_id'    => $managerId,
                'menu_id'    => $menuId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sync_inbox');
        Schema::dropIfExists('sync_outbox');
        Schema::dropIfExists('pb_warehouse_items');
        Schema::dropIfExists('pb_warehouse');

        // Role manager sengaja tidak dihapus bila sudah ada user yang memakainya
        $managerId = DB::table('roles')->where('name', 'manager')->value('id');
        if ($managerId && ! DB::table('users')->where('role_id', $managerId)->exists()) {
            DB::table('role_menu_permissions')->where('role_id', $managerId)->delete();
            DB::table('roles')->where('id', $managerId)->delete();
        }
    }
};
