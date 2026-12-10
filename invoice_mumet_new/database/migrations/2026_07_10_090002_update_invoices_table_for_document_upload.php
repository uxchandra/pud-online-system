<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn(['no_seri_fp', 'barang', 'jasa', 'discount', 'subtotal1', 'tax', 'subtotal2', 'pph23']);
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->date('faktur_pajak_date')->nullable()->after('tax_invoice_number');
            $table->decimal('dpp', 15, 2)->nullable()->after('faktur_pajak_date');
            $table->decimal('pph', 15, 2)->nullable()->after('dpp');
            $table->string('invoice_file_path')->nullable()->after('grand_total');
            $table->string('faktur_pajak_file_path')->nullable()->after('invoice_file_path');
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn(['faktur_pajak_date', 'dpp', 'pph', 'invoice_file_path', 'faktur_pajak_file_path']);
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->string('no_seri_fp')->nullable()->after('ticket_id');
            $table->decimal('barang', 15, 2)->default(0);
            $table->decimal('jasa', 15, 2)->default(0);
            $table->decimal('discount', 15, 2)->default(0);
            $table->decimal('subtotal1', 15, 2)->default(0);
            $table->decimal('tax', 15, 2)->default(0);
            $table->decimal('subtotal2', 15, 2)->default(0);
            $table->decimal('pph23', 15, 2)->default(0);
        });
    }
};
