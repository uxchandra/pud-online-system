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
        // Ubah semua record dengan status 'printed' menjadi 'draft'
        DB::table('purchase_orders')
            ->where('status', 'printed')
            ->update(['status' => 'draft']);

        // Ubah enum status untuk menghapus 'printed'
        DB::statement("ALTER TABLE purchase_orders MODIFY COLUMN status ENUM('draft', 'sent', 'open', 'partial', 'completed') DEFAULT 'draft'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Kembalikan enum status untuk menambahkan 'printed'
        DB::statement("ALTER TABLE purchase_orders MODIFY COLUMN status ENUM('draft', 'printed', 'sent', 'open', 'partial', 'completed') DEFAULT 'draft'");
    }
};
