<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sinkronisasi PB dengan sistem invoice (hosting). PB yang punya uuid memakai alur baru:
 * dibuat di gudang -> dikirim ke invoice -> manager approve/edit/isi PO di invoice -> perubahan ditarik ke sini.
 * PB lama (uuid null) tetap memakai alur lama.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pb_in', function (Blueprint $table) {
            $table->uuid('uuid')->nullable()->unique()->after('id');
            // menunggu_kirim / terkirim / gagal (null = PB lama, tidak disinkronkan)
            $table->string('sync_status', 20)->nullable()->after('closed_at');
            $table->text('sync_error')->nullable()->after('sync_status');
            $table->timestamp('synced_at')->nullable()->after('sync_error');
        });

        Schema::table('pb_detail', function (Blueprint $table) {
            $table->uuid('uuid')->nullable()->unique()->after('id');
            // Qty awal dari gudang; kolom jumlah mengikuti qty yang disetujui manager
            $table->unsignedInteger('jumlah_diminta')->nullable()->after('jumlah');
        });

        // Event untuk sistem invoice, dikirim oleh `php artisan sync:invoice` (dan langsung saat dibuat bila bisa)
        Schema::create('sync_outbox', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('type', 50);
            $table->unsignedBigInteger('pb_in_id')->nullable()->index();
            $table->json('payload');
            $table->string('status', 20)->default('pending')->index(); // pending / sent / failed
            $table->unsignedInteger('attempts')->default(0);
            $table->text('last_error')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });

        // Penanda posisi terakhir perubahan yang sudah diambil dari invoice
        Schema::create('sync_state', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->string('value')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sync_state');
        Schema::dropIfExists('sync_outbox');

        Schema::table('pb_detail', function (Blueprint $table) {
            $table->dropUnique(['uuid']);
            $table->dropColumn(['uuid', 'jumlah_diminta']);
        });

        Schema::table('pb_in', function (Blueprint $table) {
            $table->dropUnique(['uuid']);
            $table->dropColumn(['uuid', 'sync_status', 'sync_error', 'synced_at']);
        });
    }
};
