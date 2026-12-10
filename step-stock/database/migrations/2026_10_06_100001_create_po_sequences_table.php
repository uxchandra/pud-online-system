<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Counter nomor PO per jenis per tahun (reset otomatis tiap tahun baru)
        Schema::create('po_sequences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jenis_id')->constrained('jenis')->cascadeOnDelete();
            $table->unsignedSmallInteger('tahun');
            $table->unsignedInteger('seq_terakhir')->default(0);
            $table->timestamps();

            $table->unique(['jenis_id', 'tahun']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('po_sequences');
    }
};
