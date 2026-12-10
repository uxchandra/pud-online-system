<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use App\Models\StoItem;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        // Gunakan chunk untuk memproses data secara berurutan dan efisien
        StoItem::chunk(100, function ($items) {
            foreach ($items as $item) {
                $newSelisih = $item->stok_aktual - $item->stok_sistem;
                $item->update(['selisih' => $newSelisih]);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down()
    {
        // Opsional: Jika ingin rollback, kembalikan ke rumus lama (jika diketahui)
        // Catatan: Rumus lama (stok_sistem - stok_aktual) mungkin sudah tidak relevan
        StoItem::chunk(100, function ($items) {
            foreach ($items as $item) {
                $oldSelisih = $item->stok_sistem - $item->stok_aktual;
                $item->update(['selisih' => $oldSelisih]);
            }
        });
    }
};