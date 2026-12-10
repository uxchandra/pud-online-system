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
        Schema::table('suppliers', function (Blueprint $table) {
            $table->string('badan_usaha')->nullable()->after('kode_supplier');
            $table->string('tahun_bergabung')->nullable()->after('badan_usaha');
            $table->enum('status', ['aktif', 'tidak aktif'])->default('aktif')->after('tahun_bergabung');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('suppliers', function (Blueprint $table) {
             $table->dropColumn(['badan_usaha', 'tahun_bergabung', 'status']);
        });
    }
};
