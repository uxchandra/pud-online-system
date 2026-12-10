<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pb_in', function (Blueprint $table) {
            // Kapan status_control menjadi 'closed' (diisi otomatis oleh model PbIn)
            $table->timestamp('closed_at')->nullable()->after('status_control');
        });

        // PB yang sudah closed sebelum kolom ini ada: tanggal pastinya tidak tercatat,
        // pakai perkiraan terbaik = waktu terakhir item PB yang di-approve diperbarui (qty diterima terakhir diisi).
        DB::statement("
            UPDATE pb_in p
            SET p.closed_at = COALESCE(
                (SELECT MAX(pd.updated_at) FROM pb_detail pd WHERE pd.pb_in_id = p.id AND pd.status = 'approved'),
                p.updated_at
            )
            WHERE p.status_control = 'closed' AND p.closed_at IS NULL
        ");
    }

    public function down(): void
    {
        Schema::table('pb_in', function (Blueprint $table) {
            $table->dropColumn('closed_at');
        });
    }
};
