<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Permintaan Barang General (barang selain warehouse), mengikuti SPOT:
 * dibuat user department -> diajukan -> disetujui berurutan sesuai Approval Flows department pembuat.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pb_general', function (Blueprint $table) {
            $table->id();
            $table->string('nomor', 50)->unique()->comment('contoh 101/PUD/08/2026, dibuat saat PB pertama kali disimpan');
            $table->date('tanggal');
            $table->foreignId('department_id')->constrained('departments');
            $table->string('tehai_hyou_no', 50)->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->unsignedSmallInteger('round')->default(0)->comment('sudah berapa kali diajukan');
            $table->unsignedTinyInteger('current_step')->nullable()->comment('tahap approval yang sedang berjalan');
            $table->foreignId('created_by')->constrained('users');
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('pb_general_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pb_general_id')->constrained('pb_general')->cascadeOnDelete();
            $table->unsignedSmallInteger('line_no');
            $table->foreignId('mesin_barang_id')->nullable()->constrained('barang')->nullOnDelete()->comment('mesin/unit dari Item List');
            $table->string('mesin')->nullable()->comment('kode/nama mesin, dari Item List atau diketik manual');
            $table->string('kode_account', 30);
            $table->foreignId('barang_id')->nullable()->constrained('barang')->nullOnDelete()->comment('barang dari Item List');
            $table->string('kode_barang', 50)->nullable();
            $table->string('nama_barang');
            $table->decimal('qty', 15, 2);
            $table->string('satuan', 20);
            $table->date('tanggal_pemakaian');
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });

        // Riwayat approval per dokumen. Tahap disalin dari Approval Flows saat diajukan,
        // jadi perubahan alur tidak memengaruhi dokumen yang sedang berjalan.
        Schema::create('document_approvals', function (Blueprint $table) {
            $table->id();
            $table->string('document_type', 30);
            $table->unsignedBigInteger('document_id');
            $table->unsignedSmallInteger('round');
            $table->unsignedTinyInteger('step_order');
            $table->string('step_name', 50);
            $table->foreignId('approver_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('pending')->comment('pending/approved/rejected/cancelled');
            $table->text('notes')->nullable();
            $table->timestamp('acted_at')->nullable();
            $table->timestamps();

            $table->index(['document_type', 'document_id']);
            $table->index(['approver_id', 'status']);
        });

        // Penomoran dokumen: nomor urut per jenis dokumen, per department, per tahun
        Schema::create('document_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('document_type', 30);
            $table->foreignId('department_id')->constrained('departments')->cascadeOnDelete();
            $table->unsignedSmallInteger('tahun');
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();

            $table->unique(['document_type', 'department_id', 'tahun']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_sequences');
        Schema::dropIfExists('document_approvals');
        Schema::dropIfExists('pb_general_items');
        Schema::dropIfExists('pb_general');
    }
};
