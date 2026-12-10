<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration 
{
    public function up(): void
    {
        Schema::table('barang_masuks', function (Blueprint $table) {
            // Nullable: barang masuk via scan tidak terkait PB, via Control PB terkait
            $table->unsignedBigInteger('pb_in_id')->nullable()->after('nomor_surat_jalan');
            $table->foreign('pb_in_id')->references('id')->on('pb_in')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::table('barang_masuks', function (Blueprint $table) {
            $table->dropForeign(['pb_in_id']);
            $table->dropColumn('pb_in_id');
        });
    }
};
