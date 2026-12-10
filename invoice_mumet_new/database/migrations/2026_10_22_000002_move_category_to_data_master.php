<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Menu Category pindah ke grup dropdown "Data Master", tepat di bawah Dashboard.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->pindahkan('Data Master', DB::table('menus')->where('key', 'admin_dashboard')->value('sort_order') + 1);
    }

    public function down(): void
    {
        $this->pindahkan('Purchase Order', DB::table('menus')->where('key', 'admin_po_warehouse')->value('sort_order') + 1);
    }

    private function pindahkan(string $grup, int $tujuan): void
    {
        $menu = DB::table('menus')->where('key', 'admin_kategori')->first();
        if (! $menu) {
            return;
        }

        // Keluarkan dulu dari urutan, lalu sisipkan di posisi tujuan
        DB::table('menus')->where('sort_order', '>', $menu->sort_order)->decrement('sort_order');
        if ($tujuan > $menu->sort_order) {
            $tujuan--;
        }
        DB::table('menus')->where('id', '!=', $menu->id)->where('sort_order', '>=', $tujuan)->increment('sort_order');
        DB::table('menus')->where('id', $menu->id)->update(['group' => $grup, 'sort_order' => $tujuan, 'updated_at' => now()]);
    }
};
