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
            $table->string('source_system')->default('warehouse')->comment('warehouse|simfati');
            $table->string('external_order_id')->nullable()->comment('Order ID dari sistem external');
            $table->string('external_source')->nullable()->comment('Nama sistem external');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('source_system');
            $table->dropColumn('external_order_id');
            $table->dropColumn('external_source');
        });
    }
};
