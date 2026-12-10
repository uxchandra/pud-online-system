<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration 
{
    public function up(): void
    {
        Schema::create('sto_stock_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sto_event_id')->constrained('sto_events')->onDelete('cascade');
            $table->foreignId('barang_id')->constrained('barangs')->onDelete('cascade');
            $table->string('kode_barang');
            $table->string('nama_barang');
            $table->integer('stok_sistem')->default(0); // stok sebelum reset
            $table->integer('stok_aktual')->nullable(); // null jika tidak discan
            $table->integer('selisih')->nullable(); // null jika tidak discan
            $table->boolean('is_scanned')->default(false);
            $table->string('scanned_by')->nullable();
            $table->timestamp('waktu_scan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sto_stock_snapshots');
    }
};
