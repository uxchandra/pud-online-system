<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            // STEP 1: Tambah nilai 'Rejected' ke ENUM dulu (TANPA menghapus yang lama)
            DB::statement("
                ALTER TABLE orders 
                MODIFY COLUMN status ENUM(
                    'Pending',
                    'Approved by Kadiv', 
                    'Approved by Kagud',
                    'Rejected by Kagud',
                    'Rejected',
                    'Ready',
                    'Completed'
                )
            ");
            
            // STEP 2: Sekarang update data (nilai 'Rejected' sudah ada dalam ENUM)
            DB::statement("UPDATE orders SET status = 'Rejected' WHERE status = 'Rejected by Kagud'");
            
            // STEP 3: Hapus nilai 'Rejected by Kagud' dari ENUM
            DB::statement("
                ALTER TABLE orders 
                MODIFY COLUMN status ENUM(
                    'Pending',
                    'Approved by Kadiv', 
                    'Approved by Kagud',
                    'Rejected',
                    'Ready',
                    'Completed'
                )
            ");
        } else {
            // Untuk database selain MySQL
            $this->updateEnumForNonMySQL();
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            // STEP 1: Tambah kembali 'Rejected by Kagud' ke ENUM
            DB::statement("
                ALTER TABLE orders 
                MODIFY COLUMN status ENUM(
                    'Pending',
                    'Approved by Kadiv', 
                    'Approved by Kagud',
                    'Rejected',
                    'Rejected by Kagud',
                    'Ready',
                    'Completed'
                )
            ");
            
            // STEP 2: Update data kembali
            DB::statement("UPDATE orders SET status = 'Rejected by Kagud' WHERE status = 'Rejected'");
            
            // STEP 3: Hapus 'Rejected' dari ENUM
            DB::statement("
                ALTER TABLE orders 
                MODIFY COLUMN status ENUM(
                    'Pending',
                    'Approved by Kadiv', 
                    'Approved by Kagud',
                    'Rejected by Kagud',
                    'Ready',
                    'Completed'
                )
            ");
        } else {
            $this->rollbackEnumForNonMySQL();
        }
    }

    private function updateEnumForNonMySQL()
    {
        // Implementasi untuk PostgreSQL/SQLite dengan temporary column
        Schema::table('orders', function (Blueprint $table) {
            $table->string('status_temp')->nullable()->after('status');
        });

        DB::statement("UPDATE orders SET status_temp = status");

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('status');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->enum('status', [
                'Pending',
                'Approved by Kadiv', 
                'Approved by Kagud',
                'Rejected',
                'Ready',
                'Completed'
            ])->after('department_id');
        });

        DB::statement("
            UPDATE orders 
            SET status = CASE 
                WHEN status_temp = 'Rejected by Kagud' THEN 'Rejected'
                ELSE status_temp 
            END
        ");

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('status_temp');
        });
    }

    private function rollbackEnumForNonMySQL()
    {
        // Implementasi rollback untuk non-MySQL
        Schema::table('orders', function (Blueprint $table) {
            $table->string('status_temp')->nullable()->after('status');
        });

        DB::statement("UPDATE orders SET status_temp = status");

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('status');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->enum('status', [
                'Pending',
                'Approved by Kadiv', 
                'Approved by Kagud',
                'Rejected by Kagud',
                'Ready',
                'Completed'
            ])->after('department_id');
        });

        DB::statement("
            UPDATE orders 
            SET status = CASE 
                WHEN status_temp = 'Rejected' THEN 'Rejected by Kagud'
                ELSE status_temp 
            END
        ");

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('status_temp');
        });
    }
};