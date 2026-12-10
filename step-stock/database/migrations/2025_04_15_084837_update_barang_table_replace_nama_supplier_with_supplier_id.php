<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\Supplier;
use App\Models\Barang;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Tambah kolom supplier_id
        Schema::table('barangs', function (Blueprint $table) {
            $table->unsignedBigInteger('supplier_id')->nullable()->after('nama_supplier');
            $table->foreign('supplier_id')->references('id')->on('suppliers')->onDelete('set null');
        });

        // Petakan nama_supplier ke supplier_id
        $barangs = Barang::all();
        foreach ($barangs as $barang) {
            if ($barang->nama_supplier) {
                // Cari atau buat supplier berdasarkan nama_supplier
                $supplier = Supplier::firstOrCreate(
                    ['nama' => $barang->nama_supplier],
                    ['nama' => $barang->nama_supplier]
                );
                $barang->update(['supplier_id' => $supplier->id]);
            }
        }

        // Hapus kolom nama_supplier
        Schema::table('barangs', function (Blueprint $table) {
            $table->dropColumn('nama_supplier');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Tambah kembali nama_supplier
        Schema::table('barangs', function (Blueprint $table) {
            $table->string('nama_supplier')->nullable()->after('stok');
        });

        // Kembalikan data nama_supplier dari supplier_id
        $barangs = Barang::all();
        foreach ($barangs as $barang) {
            if ($barang->supplier_id) {
                $supplier = Supplier::find($barang->supplier_id);
                $barang->update(['nama_supplier' => $supplier ? $supplier->nama : null]);
            }
        }

        // Hapus kolom supplier_id dan foreign key
        Schema::table('barangs', function (Blueprint $table) {
            $table->dropForeign(['supplier_id']);
            $table->dropColumn('supplier_id');
        });
    }
};
