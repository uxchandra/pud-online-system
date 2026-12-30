<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Simpan draft tiket supplier. Status 'draft' sudah ada di enum tickets.status.
 * Isi invoice draft disimpan di draft_invoices, bukan di tabel invoices, supaya belum terhitung
 * di menu Invoice, Laporan, status PO, dan surat jalan. Baru dipindah ke invoices saat disubmit.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->date('planned_delivery_date')->nullable()->change();
            $table->json('draft_invoices')->nullable()->after('document_notes');
        });
    }

    public function down(): void
    {
        // Tanpa draft_invoices, tiket draft tidak punya isi lagi
        DB::table('tickets')->where('status', 'draft')->delete();

        Schema::table('tickets', function (Blueprint $table) {
            $table->dropColumn('draft_invoices');
            $table->date('planned_delivery_date')->nullable(false)->change();
        });
    }
};
