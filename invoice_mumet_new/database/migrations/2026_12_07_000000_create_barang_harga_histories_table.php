<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Riwayat perubahan harga barang (Data Master > Item List).
 * Satu baris per perubahan: harga lama -> harga baru, kapan & oleh siapa.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('barang_harga_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barang_id')->constrained('barang')->cascadeOnDelete();
            $table->decimal('harga_lama', 15, 3)->nullable()->comment('null = belum ada harga sebelumnya');
            $table->decimal('harga_baru', 15, 3)->nullable()->comment('null = harga dikosongkan');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();

            $table->index(['barang_id', 'created_at']);
        });

        // Harga yang sudah ada dicatat sebagai harga awal, supaya riwayat tidak kosong
        $awal = DB::table('barang')->whereNotNull('harga')->get(['id', 'harga', 'created_at'])
            ->map(fn ($b) => [
                'barang_id'  => $b->id,
                'harga_lama' => null,
                'harga_baru' => $b->harga,
                'user_id'    => null,
                'created_at' => $b->created_at ?? now(),
            ])->all();

        foreach (array_chunk($awal, 500) as $chunk) {
            DB::table('barang_harga_histories')->insert($chunk);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('barang_harga_histories');
    }
};
