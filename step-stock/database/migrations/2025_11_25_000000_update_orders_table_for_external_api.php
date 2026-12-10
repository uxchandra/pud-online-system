<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Ubah requester_id menjadi nullable karena bisa dari sistem external
            if (Schema::hasColumn('orders', 'requester_id')) {
                try {
                    $table->unsignedBigInteger('requester_id')->nullable()->change();
                } catch (\Exception $e) {
                    // Column sudah nullable, skip
                }
            }
            
            // Tambah kolom untuk mendukung order dari sistem external
            if (!Schema::hasColumn('orders', 'source_system')) {
                $table->string('source_system')->default('internal')->comment('internal atau external');
            }
            
            if (!Schema::hasColumn('orders', 'external_source')) {
                $table->string('external_source')->nullable()->comment('simfati, etc');
            }
            
            // Tambah kolom tanggal_order jika belum ada
            if (!Schema::hasColumn('orders', 'tanggal_order')) {
                $table->timestamp('tanggal_order')->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Kembalikan requester_id ke required (jika mungkin)
            try {
                $table->unsignedBigInteger('requester_id')->change();
            } catch (\Exception $e) {
                // Skip jika error
            }
            
            // Hapus kolom yang ditambahkan
            if (Schema::hasColumn('orders', 'source_system')) {
                $table->dropColumn('source_system');
            }
            
            if (Schema::hasColumn('orders', 'external_source')) {
                $table->dropColumn('external_source');
            }
            
            if (Schema::hasColumn('orders', 'tanggal_order')) {
                $table->dropColumn('tanggal_order');
            }
        });
    }
};
