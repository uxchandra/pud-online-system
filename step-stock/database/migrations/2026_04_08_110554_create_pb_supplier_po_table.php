<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration 
{
    public function up(): void
    {
        Schema::create('pb_supplier_po', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pb_in_id')->constrained('pb_in')->onDelete('cascade');
            $table->foreignId('supplier_id')->constrained('suppliers')->onDelete('cascade');
            $table->string('no_po')->nullable();
            $table->timestamps();

            $table->unique(['pb_in_id', 'supplier_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pb_supplier_po');
    }
};
