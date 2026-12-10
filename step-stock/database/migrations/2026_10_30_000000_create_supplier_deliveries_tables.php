<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Salinan surat jalan supplier dari sistem invoice (SIS). SJ dibuat supplier di SIS untuk PO warehouse,
 * diambil lewat sinkronisasi (delivery.created / delivery.cancelled), lalu diterima di sini lewat Scan SJ.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supplier_deliveries', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('nomor_sj')->unique();
            $table->string('nomor_po')->nullable();
            $table->string('supplier')->nullable();
            $table->date('tanggal_kirim')->nullable();
            $table->string('driver')->nullable();
            $table->string('no_kendaraan', 30)->nullable();
            // shipped -> received (Scan SJ) ; shipped -> cancelled (dibatalkan supplier di SIS)
            $table->string('status', 20)->default('shipped')->index();
            $table->dateTime('received_at')->nullable();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('supplier_delivery_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_delivery_id')->constrained('supplier_deliveries')->cascadeOnDelete();
            $table->uuid('uuid')->unique();
            // Dicocokkan dari uuid item PB; barang & PB tujuan penerimaan diambil dari sini
            $table->foreignId('pb_detail_id')->nullable()->constrained('pb_detail')->nullOnDelete();
            $table->string('kode_barang')->nullable();
            $table->string('nama_barang');
            $table->string('satuan', 50)->nullable();
            $table->unsignedInteger('qty_kirim');
            $table->unsignedInteger('qty_terima')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_delivery_items');
        Schema::dropIfExists('supplier_deliveries');
    }
};
