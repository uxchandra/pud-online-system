<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pb_detail', function (Blueprint $table) {
            $table->string('no_po', 100)->nullable()->after('qty_diterima');
        });
    }

    public function down(): void
    {
        Schema::table('pb_detail', function (Blueprint $table) {
            $table->dropColumn('no_po');
        });
    }
};
