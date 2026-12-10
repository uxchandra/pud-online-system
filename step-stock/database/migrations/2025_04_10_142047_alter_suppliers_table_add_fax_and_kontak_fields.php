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
        Schema::table('suppliers', function (Blueprint $table) {
            // Ganti nama kolom no_hp menjadi telp
            $table->renameColumn('no_hp', 'telp');

            // Tambah kolom fax
            $table->string('fax')->nullable()->after('telp');

            // Tambah kolom nama_kontak dan no_kontak
            $table->string('nama_kontak')->nullable()->after('fax');
            $table->string('no_kontak')->nullable()->after('nama_kontak');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('suppliers', function (Blueprint $table) {
            // Kembalikan perubahan jika migration di-rollback
            $table->renameColumn('telp', 'no_hp');
            $table->dropColumn('fax');
            $table->dropColumn('nama_kontak');
            $table->dropColumn('no_kontak');
        });
    }
};
