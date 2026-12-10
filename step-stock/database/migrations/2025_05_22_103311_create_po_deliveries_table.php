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
        Schema::create('po_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('po_detail_id')->constrained('po_detail')->onDelete('cascade');
            $table->string('nomor_surat_jalan')->unique();
            $table->unsignedInteger('jumlah_dikirim');
            $table->dateTime('tanggal_pengiriman');
            $table->enum('status', ['partial', 'completed']);
            $table->string('file_surat_jalan')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('po_deliveries');
    }
};
