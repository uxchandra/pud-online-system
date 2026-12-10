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
        // Update purchase_orders table
        Schema::table('purchase_orders', function (Blueprint $table) {
            // Financial columns
            $table->decimal('discount_percent', 5, 2)->default(0)->after('catatan');
            $table->decimal('vat_percent', 5, 2)->default(11)->after('discount_percent');
            $table->decimal('total_amount', 15, 2)->default(0)->after('vat_percent');
            $table->decimal('discount_amount', 15, 2)->default(0)->after('total_amount');
            $table->decimal('subtotal_amount', 15, 2)->default(0)->after('discount_amount');
            $table->decimal('vat_amount', 15, 2)->default(0)->after('subtotal_amount');
            $table->decimal('grand_total', 15, 2)->default(0)->after('vat_amount');
        });

        // Update po_detail table
        Schema::table('po_detail', function (Blueprint $table) {
            // Price columns
            $table->decimal('unit_price', 15, 2)->default(0)->after('jumlah');
            $table->decimal('amount', 15, 2)->default(0)->after('unit_price');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop columns from purchase_orders table
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->dropColumn([
                'discount_percent',
                'vat_percent', 
                'total_amount',
                'discount_amount',
                'subtotal_amount',
                'vat_amount',
                'grand_total'
            ]);
        });

        // Drop columns from po_detail table
        Schema::table('po_detail', function (Blueprint $table) {
            $table->dropColumn([
                'unit_price',
                'amount'
            ]);
        });
    }
};