<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Izin per aksi di dalam menu (melengkapi role_menu_permissions yang mengatur akses menu).
 * Dipakai lewat Gate: $user->can('po.manage'), @can('po.manage'), middleware can:po.manage.
 * Role admin selalu lolos semua izin (lihat AppServiceProvider).
 */
return new class extends Migration
{
    /** [menu key => [permission key => [nama, deskripsi]]] */
    public const PERMISSIONS = [
        'admin_dashboard' => [
            'dashboard.overview' => ['Dashboard procurement', 'Melihat dashboard seluruh procurement. Tanpa izin ini, dashboard hanya berisi data department sendiri.'],
        ],
        'admin_permintaan_general' => [
            'pb_general.view_all' => ['Lihat PB semua department', 'Tanpa izin ini, user hanya melihat PB department sendiri, buatannya, dan yang perlu dia approve.'],
        ],
        'admin_po_list' => [
            'po.create'   => ['Buat PO', 'Membuat PO General baru dari PB yang sudah Approved.'],
            'po.manage'   => ['Kelola PO', 'Edit, release, close, cancel, dan hapus PO.'],
            'po.view_all' => ['Lihat PO semua department', 'Tanpa izin ini, user hanya melihat PO dari PB department sendiri.'],
        ],
    ];

    public function up(): void
    {
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('menu_id')->nullable()->constrained('menus')->cascadeOnDelete();
            $table->string('key')->unique();
            $table->string('name');
            $table->string('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('role_permissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained('permissions')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['role_id', 'permission_id']);
        });

        foreach (self::PERMISSIONS as $menuKey => $permissions) {
            $menuId = DB::table('menus')->where('key', $menuKey)->value('id');
            $urutan = 0;

            foreach ($permissions as $key => [$nama, $deskripsi]) {
                $permissionId = DB::table('permissions')->insertGetId([
                    'menu_id' => $menuId, 'key' => $key, 'name' => $nama, 'description' => $deskripsi,
                    'sort_order' => ++$urutan, 'created_at' => now(), 'updated_at' => now(),
                ]);

                // Pertahankan perilaku lama: role yang sudah punya menunya tetap bisa melakukan semua aksinya
                $roleIds = $menuId ? DB::table('role_menu_permissions')->where('menu_id', $menuId)->pluck('role_id') : collect();
                foreach ($roleIds as $roleId) {
                    DB::table('role_permissions')->insertOrIgnore([
                        'role_id' => $roleId, 'permission_id' => $permissionId, 'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }
        }

        // Dulu PB semua department hanya terlihat oleh admin & PUD (PbGeneral::lihatSemua); role lain dengan menu PB tetap dibatasi
        $pbViewAll = DB::table('permissions')->where('key', 'pb_general.view_all')->value('id');
        DB::table('role_permissions')->where('permission_id', $pbViewAll)
            ->whereNotIn('role_id', DB::table('roles')->whereIn('name', ['admin', 'PUD'])->pluck('id'))
            ->delete();
        foreach (DB::table('roles')->whereIn('name', ['admin', 'PUD'])->pluck('id') as $roleId) {
            DB::table('role_permissions')->insertOrIgnore([
                'role_id' => $roleId, 'permission_id' => $pbViewAll, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('role_permissions');
        Schema::dropIfExists('permissions');
    }
};
