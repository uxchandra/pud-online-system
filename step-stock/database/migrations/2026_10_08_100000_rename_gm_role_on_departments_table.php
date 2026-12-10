<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * gm   -> name    (nama pejabat penanda tangan approval PO)
     * role -> jabatan (jabatannya, mis. General Manager; dulu bernama role dan mudah tertukar dengan role user)
     */
    public function up(): void
    {
        Schema::table('departments', function (Blueprint $table) {
            $table->renameColumn('gm', 'name');
            $table->renameColumn('role', 'jabatan');
        });
    }

    public function down(): void
    {
        Schema::table('departments', function (Blueprint $table) {
            $table->renameColumn('name', 'gm');
            $table->renameColumn('jabatan', 'role');
        });
    }
};
