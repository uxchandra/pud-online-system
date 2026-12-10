<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->enum('status', ['open', 'invoiced', 'closed'])->default('open')->after('notes');
        });

        DB::table('purchase_orders')
            ->whereIn('id', DB::table('invoice_purchase_order')->select('purchase_order_id'))
            ->update(['status' => 'invoiced']);
    }

    public function down(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->dropColumn('status');
        });
    }
};
