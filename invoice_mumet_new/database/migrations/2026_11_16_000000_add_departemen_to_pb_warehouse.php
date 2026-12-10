<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Kode departemen pemohon PB dari gudang (IT, PUD, ...), sama dengan departments.name di SIS
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pb_warehouse', function (Blueprint $table) {
            $table->string('departemen', 50)->nullable()->after('dibuat_oleh');
        });
    }

    public function down(): void
    {
        Schema::table('pb_warehouse', function (Blueprint $table) {
            $table->dropColumn('departemen');
        });
    }
};
