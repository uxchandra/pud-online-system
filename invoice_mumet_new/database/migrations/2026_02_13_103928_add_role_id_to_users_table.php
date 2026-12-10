<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Add role_id column (nullable first for data migration)
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('role_id')->nullable()->after('email')->constrained()->onDelete('restrict');
        });

        // Migrate existing data: map role string to role_id
        $roles = DB::table('roles')->select('id', 'name')->get()->keyBy('name');
        
        // Update users with role_id based on their current role
        DB::table('users')->update([
            'role_id' => DB::raw("CASE 
                WHEN role = 'admin' THEN " . $roles['admin']->id . "
                WHEN role = 'supplier' THEN " . $roles['supplier']->id . "
                WHEN role = 'reception' THEN " . $roles['reception']->id . "
                ELSE " . $roles['supplier']->id . "
            END")
        ]);

        // Make role_id NOT NULL now that all data is migrated
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('role_id')->nullable(false)->change();
        });

        // Drop old role column
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('role');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Re-add role column
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['admin', 'supplier', 'reception'])->default('supplier')->after('email');
        });

        // Migrate data back from role_id to role string
        DB::table('users')
            ->join('roles', 'users.role_id', '=', 'roles.id')
            ->update(['users.role' => DB::raw('roles.name')]);

        // Drop role_id column and foreign key
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['role_id']);
            $table->dropColumn('role_id');
        });
    }
};
