<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Master barang lokal SIS (menu Data Master > Item List), terpisah dari master barang gudang (step-stock).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('barang', function (Blueprint $table) {
            $table->id();
            $table->string('kode_barang', 50)->unique();
            $table->string('nama_barang');
            $table->foreignId('kategori_id')->nullable()->constrained('kategori')->restrictOnDelete();
            $table->string('satuan', 50)->nullable();
            $table->decimal('harga', 15, 3)->nullable();
            $table->text('keterangan')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Menu Data Master > Item List tepat di bawah Category
        $kategori = DB::table('menus')->where('key', 'admin_kategori')->first();
        $posisi = $kategori ? $kategori->sort_order + 1 : (int) DB::table('menus')->max('sort_order') + 1;
        DB::table('menus')->where('sort_order', '>=', $posisi)->increment('sort_order');
        $menuId = DB::table('menus')->insertGetId([
            'name'       => 'Item List',
            'key'        => 'admin_barang',
            'route_name' => 'admin.barang.index',
            'icon'       => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4',
            'group'      => $kategori->group ?? 'Data Master',
            'sort_order' => $posisi,
            'is_active'  => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Hak akses mengikuti menu Category
        $roleIds = $kategori
            ? DB::table('role_menu_permissions')->where('menu_id', $kategori->id)->pluck('role_id')
            : DB::table('roles')->whereIn('name', ['admin', 'manager'])->pluck('id');
        foreach ($roleIds as $roleId) {
            DB::table('role_menu_permissions')->insertOrIgnore(['role_id' => $roleId, 'menu_id' => $menuId, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        $menu = DB::table('menus')->where('key', 'admin_barang')->first();
        if ($menu) {
            DB::table('role_menu_permissions')->where('menu_id', $menu->id)->delete();
            DB::table('menus')->where('id', $menu->id)->delete();
            DB::table('menus')->where('sort_order', '>', $menu->sort_order)->decrement('sort_order');
        }

        Schema::dropIfExists('barang');
    }
};
