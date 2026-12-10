<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Surat jalan yang ditagih lewat invoice. Satu SJ hanya bisa masuk satu invoice;
 * kalau invoice dihapus (edit/hapus tiket), SJ otomatis bisa ditagih lagi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('deliveries', function (Blueprint $table) {
            $table->foreignId('invoice_id')->nullable()->after('status')->constrained('invoices')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('deliveries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('invoice_id');
        });
    }
};
