<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Menu untuk user department (Penerimaan Barang & Rekap Department) beserta izinnya,
 * lalu role staff & admin_dept:
 *  - staff      : Dashboard, Permintaan Barang General, Purchase Order (lihat), Rekap Department
 *  - admin_dept : sama dengan staff + Penerimaan Barang (konfirmasi surat jalan PO General)
 * Keduanya hanya melihat data department sendiri.
 */
return new class extends Migration
{
    private const MENUS = [
        // [nama, key, route, group, disisipkan setelah menu key, ikon]
        ['Penerimaan Barang', 'admin_penerimaan', 'admin.penerimaan.index', null, 'admin_delivery_list',
            'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4'],
        ['Rekap Department', 'admin_laporan_department', 'admin.laporan.department', 'Laporan', 'admin_laporan',
            'M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
    ];

    private const PERMISSIONS = [
        'admin_penerimaan' => [
            'penerimaan.confirm'  => ['Konfirmasi penerimaan', 'Menerima (penuh/sebagian) atau menolak surat jalan PO General.'],
            'penerimaan.view_all' => ['Lihat penerimaan semua department', 'Tanpa izin ini, user hanya melihat surat jalan untuk PO department sendiri.'],
        ],
        'admin_laporan_department' => [
            'laporan_department.view_all' => ['Rekap semua department', 'Tanpa izin ini, rekap hanya berisi data department sendiri.'],
        ],
    ];

    private const ROLES = [
        'staff' => [
            'description' => 'Staff department: membuat PB General dan memantau PO & barangnya (data department sendiri).',
            'menus' => ['admin_dashboard', 'admin_permintaan_general', 'admin_po_list', 'admin_laporan_department'],
            'permissions' => [],
        ],
        'admin_dept' => [
            'description' => 'Admin department: seperti staff, ditambah konfirmasi penerimaan barang PO General.',
            'menus' => ['admin_dashboard', 'admin_permintaan_general', 'admin_po_list', 'admin_penerimaan', 'admin_laporan_department'],
            'permissions' => ['penerimaan.confirm'],
        ],
    ];

    public function up(): void
    {
        $now = now();

        foreach (self::MENUS as [$nama, $key, $route, $group, $setelah, $ikon]) {
            $urutan = (DB::table('menus')->where('key', $setelah)->value('sort_order') ?? DB::table('menus')->max('sort_order')) + 1;
            DB::table('menus')->where('sort_order', '>=', $urutan)->increment('sort_order');
            DB::table('menus')->insert([
                'name' => $nama, 'key' => $key, 'route_name' => $route, 'icon' => $ikon, 'group' => $group,
                'sort_order' => $urutan, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        foreach (self::PERMISSIONS as $menuKey => $permissions) {
            $menuId = DB::table('menus')->where('key', $menuKey)->value('id');
            $urutan = 0;
            foreach ($permissions as $key => [$nama, $deskripsi]) {
                DB::table('permissions')->insert([
                    'menu_id' => $menuId, 'key' => $key, 'name' => $nama, 'description' => $deskripsi,
                    'sort_order' => ++$urutan, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }

        // Admin hanya mendapat Rekap Department di sidebar. Penerimaan Barang tidak ditampilkan: konfirmasi oleh department penerima,
        // admin memantau lewat Delivery > Surat Jalan (tab PO General); halaman Penerimaan tetap bisa dibuka admin sebagai cadangan.
        $adminId = DB::table('roles')->where('name', 'admin')->value('id');
        if ($adminId) {
            foreach (DB::table('menus')->where('key', 'admin_laporan_department')->pluck('id') as $menuId) {
                DB::table('role_menu_permissions')->insertOrIgnore(['role_id' => $adminId, 'menu_id' => $menuId, 'created_at' => $now, 'updated_at' => $now]);
            }
        }

        foreach (self::ROLES as $nama => $role) {
            $roleId = DB::table('roles')->where('name', $nama)->value('id')
                ?? DB::table('roles')->insertGetId(['name' => $nama, 'created_at' => $now, 'updated_at' => $now]);
            DB::table('roles')->where('id', $roleId)->update(['description' => $role['description']]);

            foreach (DB::table('menus')->whereIn('key', $role['menus'])->pluck('id') as $menuId) {
                DB::table('role_menu_permissions')->insertOrIgnore(['role_id' => $roleId, 'menu_id' => $menuId, 'created_at' => $now, 'updated_at' => $now]);
            }
            foreach (DB::table('permissions')->whereIn('key', $role['permissions'])->pluck('id') as $permissionId) {
                DB::table('role_permissions')->insertOrIgnore(['role_id' => $roleId, 'permission_id' => $permissionId, 'created_at' => $now, 'updated_at' => $now]);
            }
        }
    }

    public function down(): void
    {
        $menus = DB::table('menus')->whereIn('key', array_column(self::MENUS, 1))->get();
        DB::table('role_menu_permissions')->whereIn('menu_id', $menus->pluck('id'))->delete();
        DB::table('permissions')->whereIn('menu_id', $menus->pluck('id'))->delete();
        DB::table('menus')->whereIn('id', $menus->pluck('id'))->delete();
        foreach ($menus->sortByDesc('sort_order') as $menu) {
            DB::table('menus')->where('sort_order', '>', $menu->sort_order)->decrement('sort_order');
        }

        // Role admin_dept dibuat migration ini; role staff sudah ada sebelumnya, hanya aksesnya yang dicabut
        foreach (['staff', 'admin_dept'] as $nama) {
            $roleId = DB::table('roles')->where('name', $nama)->value('id');
            if (! $roleId) {
                continue;
            }
            DB::table('role_menu_permissions')->where('role_id', $roleId)->delete();
            DB::table('role_permissions')->where('role_id', $roleId)->delete();
            if ($nama === 'admin_dept' && ! DB::table('users')->where('role_id', $roleId)->exists()) {
                DB::table('roles')->where('id', $roleId)->delete();
            }
        }
    }
};
