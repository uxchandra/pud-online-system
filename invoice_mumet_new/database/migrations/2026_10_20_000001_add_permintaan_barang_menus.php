<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Grup dropdown "Permintaan Barang" tepat di bawah Dashboard (sort_order 1).
     */
    private array $menus = [
        [
            'name'       => 'Warehouse',
            'key'        => 'admin_permintaan_warehouse',
            'route_name' => 'admin.permintaan-barang.warehouse',
            'icon'       => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4',
            'sort_order' => 2,
        ],
        [
            'name'       => 'General',
            'key'        => 'admin_permintaan_general',
            'route_name' => 'admin.permintaan-barang.general',
            'icon'       => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-3h.01M9 16h.01',
            'sort_order' => 3,
        ],
    ];

    public function up(): void
    {
        // Geser menu setelah Dashboard ke bawah untuk memberi tempat 2 menu baru
        DB::table('menus')->where('sort_order', '>=', 2)->increment('sort_order', count($this->menus));

        $adminRole = DB::table('roles')->where('name', 'admin')->first();

        foreach ($this->menus as $menu) {
            $menuId = DB::table('menus')->insertGetId($menu + [
                'group'      => 'Permintaan Barang',
                'is_active'  => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Role lain diatur lewat halaman Hak Akses Role
            if ($adminRole) {
                DB::table('role_menu_permissions')->insert([
                    'role_id'    => $adminRole->id,
                    'menu_id'    => $menuId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        $menuIds = DB::table('menus')->whereIn('key', array_column($this->menus, 'key'))->pluck('id');
        DB::table('role_menu_permissions')->whereIn('menu_id', $menuIds)->delete();
        DB::table('menus')->whereIn('id', $menuIds)->delete();

        DB::table('menus')->where('sort_order', '>', 3)->decrement('sort_order', count($this->menus));
    }
};
