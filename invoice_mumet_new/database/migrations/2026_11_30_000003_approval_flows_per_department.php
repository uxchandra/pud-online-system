<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Alur approval cukup satu per department (tidak dibedakan jenis dokumen):
 * - PB General mengikuti alur department pembuatnya
 * - PB Warehouse selalu mengikuti alur department PUD
 */
return new class extends Migration
{
    public function up(): void
    {
        // Sisakan satu alur per department (yang terbaru) sebelum kolom jenis dokumen dihapus
        $hapus = DB::table('approval_flows as a')
            ->join('approval_flows as b', fn ($j) => $j->on('a.department_id', '=', 'b.department_id')->on('a.id', '<', 'b.id'))
            ->pluck('a.id');
        DB::table('approval_flows')->whereIn('id', $hapus)->delete();

        Schema::table('approval_flows', function (Blueprint $table) {
            $table->unique('department_id');
        });
        Schema::table('approval_flows', function (Blueprint $table) {
            $table->dropUnique(['document_type', 'department_id']);
            $table->dropColumn('document_type');
        });
    }

    public function down(): void
    {
        Schema::table('approval_flows', function (Blueprint $table) {
            $table->string('document_type', 50)->default('pb_warehouse')->after('id');
        });
        Schema::table('approval_flows', function (Blueprint $table) {
            $table->unique(['document_type', 'department_id']);
            $table->dropUnique(['department_id']);
        });
    }
};
