<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Surat jalan untuk PO General. Dibuat supplier di portal, dikonfirmasi admin department pemilik PB
 * lewat menu Penerimaan Barang. Terpisah dari tabel deliveries (PO Warehouse) yang disinkronkan & di-scan gudang.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('general_deliveries', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_sj')->unique();
            $table->foreignId('purchase_order_id')->constrained('purchase_orders');
            $table->foreignId('supplier_id')->constrained('users');
            $table->date('tanggal_kirim');
            $table->text('catatan')->nullable();
            // shipped -> received / partial / rejected (dikonfirmasi department) ; shipped -> cancelled (oleh supplier)
            $table->string('status', 20)->default('shipped')->index();
            $table->dateTime('tanggal_terima')->nullable();
            $table->foreignId('diterima_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->text('catatan_terima')->nullable();
            $table->string('foto_sj')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('general_delivery_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('general_delivery_id')->constrained('general_deliveries')->cascadeOnDelete();
            $table->foreignId('purchase_order_item_id')->constrained('purchase_order_items');
            $table->string('kode_barang')->nullable();
            $table->string('nama_barang');
            $table->string('satuan', 20);
            $table->decimal('qty_kirim', 15, 2);
            $table->decimal('qty_terima', 15, 2)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('general_delivery_items');
        Schema::dropIfExists('general_deliveries');
    }
};
