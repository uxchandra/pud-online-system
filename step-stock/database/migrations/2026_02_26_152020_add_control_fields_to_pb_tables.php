<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration 
{
    public function up(): void
    {
        // Tambah kolom control ke pb_in
        Schema::table('pb_in', function (Blueprint $table) {
            $table->string('no_po')->nullable()->after('keterangan');
            $table->enum('status_control', ['open', 'partial', 'closed'])->default('open')->after('no_po');
        });

        // Tambah qty_diterima ke pb_detail
        Schema::table('pb_detail', function (Blueprint $table) {
            $table->integer('qty_diterima')->default(0)->after('jumlah');
        });
    }

    public function down(): void
    {
        Schema::table('pb_in', function (Blueprint $table) {
            $table->dropColumn(['no_po', 'status_control']);
        });

        Schema::table('pb_detail', function (Blueprint $table) {
            $table->dropColumn('qty_diterima');
        });
    }
};
