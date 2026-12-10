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
            $table->string('type')->default('general')->after('id'); // 'general' or 'invoice'
            $table->foreignId('ticket_id')->nullable()->after('type')->constrained('tickets')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('guest_registrations', function (Blueprint $table) {
            $table->dropForeign(['ticket_id']);
            $table->dropColumn(['type', 'ticket_id']);
        });
    }
};
