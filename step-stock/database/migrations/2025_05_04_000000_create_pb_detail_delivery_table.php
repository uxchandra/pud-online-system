<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('pb_detail_delivery', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pb_detail_id')->constrained('pb_detail')->onDelete('cascade');
            $table->unsignedInteger('jumlah_dikirim');
            $table->dateTime('tanggal_konfirmasi');
            $table->enum('status', ['partial', 'complete']);
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('pb_detail_delivery');
    }
}; 