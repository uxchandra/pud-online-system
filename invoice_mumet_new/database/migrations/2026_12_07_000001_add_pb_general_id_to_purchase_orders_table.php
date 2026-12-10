<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PO general (menu PO List) bisa dikaitkan ke PB General asalnya.
 * Department PO diambil dari PB General tersebut (dipakai filter Dept di PO List).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->foreignId('pb_general_id')->nullable()->after('supplier_id')
                ->constrained('pb_general')->nullOnDelete()->comment('PB General asal PO (department ikut PB ini)');
        });
    }

    public function down(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('pb_general_id');
        });
    }
};
