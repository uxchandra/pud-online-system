<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Make room right after "Tickets" (sort_order 3) by shifting everything from
        // Guest Registration onward down by one slot.
        DB::table('menus')->where('sort_order', '>=', 4)->where('key', '!=', 'admin_laporan')
            ->orderByDesc('sort_order')
            ->get()
            ->each(function ($menu) {
                DB::table('menus')->where('id', $menu->id)->update(['sort_order' => $menu->sort_order + 1]);
            });

        DB::table('menus')->where('key', 'admin_laporan')->update(['sort_order' => 4]);
    }

    public function down(): void
    {
        DB::table('menus')->where('sort_order', '>=', 4)->where('key', '!=', 'admin_laporan')
            ->orderBy('sort_order')
            ->get()
            ->each(function ($menu) {
                DB::table('menus')->where('id', $menu->id)->update(['sort_order' => $menu->sort_order - 1]);
            });

        DB::table('menus')->where('key', 'admin_laporan')->update(['sort_order' => 10]);
    }
};
