<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jenis', function (Blueprint $table) {
            // Kode kategori di nomor PO, contoh: C -> 2106-C/STEP/IX/26
            $table->string('kode_po', 5)->nullable()->unique()->after('jenis_barang');
        });
    }

    public function down(): void
    {
        Schema::table('jenis', function (Blueprint $table) {
            $table->dropUnique(['kode_po']);
            $table->dropColumn('kode_po');
        });
    }
};
