<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supplier_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::table('companies', function (Blueprint $table) {
            $table->foreignId('supplier_category_id')->nullable()->after('name')
                ->constrained('supplier_categories')->nullOnDelete();
        });

        DB::table('supplier_categories')->insert([
            ['name' => 'Consumable', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Raw Material', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropConstrainedForeignId('supplier_category_id');
        });

        Schema::dropIfExists('supplier_categories');
    }
};
