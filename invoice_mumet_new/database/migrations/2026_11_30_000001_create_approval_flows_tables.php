<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Alur approval per department per jenis dokumen (menu Data Master > Approval Flows), mengikuti SPOT.
 * Contoh tahap: 1. Checked (Bp Pambudi) -> 2. Approved (Bp Jamil).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('approval_flows', function (Blueprint $table) {
            $table->id();
            $table->string('document_type', 50);
            $table->foreignId('department_id')->constrained('departments')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['document_type', 'department_id']);
        });

        Schema::create('approval_flow_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('approval_flow_id')->constrained('approval_flows')->cascadeOnDelete();
            $table->unsignedTinyInteger('step_order');
            $table->string('name', 50);
            // User dihapus: tahap tetap ada tanpa approver dan ditandai di halaman Approval Flows
            $table->foreignId('approver_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['approval_flow_id', 'step_order']);
        });

        // Menu Data Master > Approval Flows di bawah Item List
        $acuan = DB::table('menus')->where('key', 'admin_barang')->first()
            ?? DB::table('menus')->where('key', 'admin_kategori')->first();
        $posisi = $acuan ? $acuan->sort_order + 1 : (int) DB::table('menus')->max('sort_order') + 1;
        DB::table('menus')->where('sort_order', '>=', $posisi)->increment('sort_order');
        $menuId = DB::table('menus')->insertGetId([
            'name'       => 'Approval Flows',
            'key'        => 'admin_approval_flows',
            'route_name' => 'admin.approval-flows.index',
            'icon'       => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4',
            'group'      => $acuan->group ?? 'Data Master',
            'sort_order' => $posisi,
            'is_active'  => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Hanya admin: alur approval menentukan siapa yang menyetujui dokumen
        foreach (DB::table('roles')->where('name', 'admin')->pluck('id') as $roleId) {
            DB::table('role_menu_permissions')->insertOrIgnore(['role_id' => $roleId, 'menu_id' => $menuId, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        $menu = DB::table('menus')->where('key', 'admin_approval_flows')->first();
        if ($menu) {
            DB::table('role_menu_permissions')->where('menu_id', $menu->id)->delete();
            DB::table('menus')->where('id', $menu->id)->delete();
            DB::table('menus')->where('sort_order', '>', $menu->sort_order)->decrement('sort_order');
        }

        Schema::dropIfExists('approval_flow_steps');
        Schema::dropIfExists('approval_flows');
    }
};
