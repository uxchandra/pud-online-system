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
        Schema::table('guest_registrations', function (Blueprint $table) {
            // Drop the foreign key constraint
            $table->dropForeign(['register']);
            
            // Make the register column nullable
            $table->unsignedBigInteger('register')->nullable()->change();
            
            // Add the foreign key constraint back with nullable support
            $table->foreign('register')->references('id')->on('karyawans')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('guest_registrations', function (Blueprint $table) {
            // Drop the foreign key constraint
            $table->dropForeign(['register']);
            
            // Make the register column NOT NULL again
            $table->unsignedBigInteger('register')->nullable(false)->change();
            
            // Add the foreign key constraint back
            $table->foreign('register')->references('id')->on('karyawans')->onDelete('cascade');
        });
    }
};
