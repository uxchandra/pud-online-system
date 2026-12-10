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
            // Make the time column nullable (for invoice type registrations)
            $table->time('time')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('guest_registrations', function (Blueprint $table) {
            // Make the time column NOT NULL again
            $table->time('time')->nullable(false)->change();
        });
    }
};
