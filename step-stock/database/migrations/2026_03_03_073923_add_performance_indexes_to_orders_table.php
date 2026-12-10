<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration 
{
    /**
     * Run the migrations.
     * Menambah index untuk optimasi query history-orders:
     * - Filter by status (Completed/Rejected)
     * - Filter by department_id (role-based access)
     * - Sort by tanggal_order
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Composite index untuk query utama di HistoryOrderController
            // Mencakup: WHERE status IN (...) AND department_id IN (...) ORDER BY tanggal_order
            $table->index(['status', 'department_id', 'tanggal_order'], 'idx_orders_history_main');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('idx_orders_history_main');
        });
    }
};
