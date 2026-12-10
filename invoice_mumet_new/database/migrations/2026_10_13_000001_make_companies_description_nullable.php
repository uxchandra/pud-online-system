<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Form supplier menganggap deskripsi opsional, tapi kolomnya NOT NULL -> error saat dikosongkan.
        Schema::table('companies', function (Blueprint $table) {
            $table->string('description')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->string('description')->nullable(false)->change();
        });
    }
};
