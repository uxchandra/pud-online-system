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
        Schema::table('pb_detail', function (Blueprint $table) {
            $table->unsignedInteger('jumlah_dikirim')->nullable()->after('jumlah');
            $table->enum('status', ['open', 'partial', 'complete'])->default('open')->after('jumlah_dikirim');
            $table->dateTime('tanggal_konfirmasi')->nullable()->after('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pb_detail', function (Blueprint $table) {
            $table->dropColumn(['jumlah_dikirim', 'status', 'tanggal_konfirmasi']);
        });
    }
};
