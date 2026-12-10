<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('pb_backup', function (Blueprint $table) {
            $table->id();
            $table->json('pb_to_supplier_data');
            $table->json('pb_detail_data');
            $table->json('pb_detail_delivery_data');
            $table->timestamps();
        });
        
        // Backup existing data
        DB::table('pb_backup')->insert([
            'pb_to_supplier_data' => json_encode(DB::table('pb_to_supplier')->get()),
            'pb_detail_data' => json_encode(DB::table('pb_detail')->get()),
            'pb_detail_delivery_data' => json_encode(DB::table('pb_detail_delivery')->get()),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pb_backup');
    }
};
