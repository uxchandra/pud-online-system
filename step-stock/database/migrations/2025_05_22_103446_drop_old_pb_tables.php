<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::dropIfExists('pb_detail_delivery');
        Schema::dropIfExists('pb_detail');
        Schema::dropIfExists('pb_to_supplier');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
