<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Verifikasi invoice ditiadakan (dokumen fisik dicek manual). Menu "Verifikasi Invoice" menjadi "Invoice"
 * (daftar invoice + pembayaran + import pembayaran), menu "Pembayaran" dihapus.
 */
return new class extends Migration
{
    private const IKON_PEMBAYARAN = 'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z';

    public function up(): void
    {
        DB::table('menus')->where('key', 'admin_invoice_verification')->update([
            'name'       => 'Invoice',
            'key'        => 'admin_invoices',
            'route_name' => 'admin.invoices.index',
            'icon'       => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
            'updated_at' => now(),
        ]);

        $bayar = DB::table('menus')->where('key', 'admin_invoice_payment')->first();
        if ($bayar) {
            DB::table('role_menu_permissions')->where('menu_id', $bayar->id)->delete();
            DB::table('menus')->where('id', $bayar->id)->delete();
            DB::table('menus')->where('sort_order', '>', $bayar->sort_order)->decrement('sort_order');
        }
    }

    public function down(): void
    {
        $menu = DB::table('menus')->where('key', 'admin_invoices')->first();
        if (! $menu) {
            return;
        }

        DB::table('menus')->where('id', $menu->id)->update([
            'name'       => 'Verifikasi Invoice',
            'key'        => 'admin_invoice_verification',
            'route_name' => 'admin.invoices.verification',
            'icon'       => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
        ]);

        DB::table('menus')->where('sort_order', '>', $menu->sort_order)->increment('sort_order');
        $id = DB::table('menus')->insertGetId([
            'name' => 'Pembayaran', 'key' => 'admin_invoice_payment', 'route_name' => 'admin.invoices.payment',
            'icon' => self::IKON_PEMBAYARAN, 'group' => 'Invoice', 'sort_order' => $menu->sort_order + 1,
            'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        foreach (DB::table('role_menu_permissions')->where('menu_id', $menu->id)->pluck('role_id') as $roleId) {
            DB::table('role_menu_permissions')->insertOrIgnore(['role_id' => $roleId, 'menu_id' => $id, 'created_at' => now(), 'updated_at' => now()]);
        }
    }
};
