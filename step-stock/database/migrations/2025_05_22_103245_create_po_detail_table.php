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
        Schema::create('po_detail', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_order_id')->constrained('purchase_orders')->onDelete('cascade');
            $table->foreignId('pb_detail_id')->constrained('pb_detail_new')->onDelete('restrict');
            $table->foreignId('barang_id')->constrained('barangs')->onDelete('restrict');
            $table->unsignedInteger('jumlah');
            $table->unsignedInteger('jumlah_dikirim')->default(0);
            $table->enum('status', ['open', 'partial', 'completed'])->default('open');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('po_detail');
    }
};
