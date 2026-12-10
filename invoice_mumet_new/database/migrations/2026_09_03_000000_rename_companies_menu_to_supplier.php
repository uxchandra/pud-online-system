<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('menus')
            ->where('key', 'admin_companies')
            ->update(['name' => 'Supplier', 'updated_at' => now()]);
    }

    public function down(): void
    {
        DB::table('menus')
            ->where('key', 'admin_companies')
            ->update(['name' => 'Companies', 'updated_at' => now()]);
    }
};
