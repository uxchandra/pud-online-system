<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Add security role if not exists
        $existingSecurity = DB::table('roles')->where('name', 'security')->first();
        
        if (!$existingSecurity) {
            DB::table('roles')->insert([
                'name' => 'security',
                'description' => 'Security staff for guest check-in and check-out management',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('roles')->where('name', 'security')->delete();
    }
};
