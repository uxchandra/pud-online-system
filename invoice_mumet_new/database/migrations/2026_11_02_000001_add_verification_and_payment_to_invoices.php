<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Verifikasi & pembayaran invoice oleh finance (role AFD).
 * status kosong = belum diputuskan finance, label mengikuti status tiket (lihat Invoice::statusEfektif).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->string('status', 20)->nullable()->index()->after('faktur_pajak_file_path');
            $table->foreignId('verified_by')->nullable()->after('status')->constrained('users')->nullOnDelete();
            $table->dateTime('verified_at')->nullable()->after('verified_by');
            $table->text('rejection_reason')->nullable()->after('verified_at');
            $table->date('paid_at')->nullable()->after('rejection_reason');
            $table->decimal('paid_amount', 15, 2)->nullable()->after('paid_at');
            $table->string('payment_proof_path')->nullable()->after('paid_amount');
            $table->foreignId('paid_by')->nullable()->after('payment_proof_path')->constrained('users')->nullOnDelete();
        });

        // Tepat di bawah menu tiket pada grup Invoice
        $tiket = DB::table('menus')->where('key', 'admin_tickets')->value('sort_order') ?? 9;
        DB::table('menus')->where('sort_order', '>', $tiket)->increment('sort_order', 2);

        $menuIds = [];
        foreach ([
            ['Verifikasi Invoice', 'admin_invoice_verification', 'admin.invoices.verification', $tiket + 1, 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z'],
            ['Pembayaran', 'admin_invoice_payment', 'admin.invoices.payment', $tiket + 2, 'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z'],
        ] as [$nama, $key, $route, $urutan, $ikon]) {
            $menuIds[] = DB::table('menus')->insertGetId([
                'name'       => $nama,
                'key'        => $key,
                'route_name' => $route,
                'icon'       => $ikon,
                'group'      => 'Invoice',
                'sort_order' => $urutan,
                'is_active'  => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        foreach (DB::table('roles')->whereIn('name', ['admin', 'AFD'])->pluck('id') as $roleId) {
            foreach ($menuIds as $menuId) {
                DB::table('role_menu_permissions')->insertOrIgnore([
                    'role_id' => $roleId, 'menu_id' => $menuId, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        $menus = DB::table('menus')->whereIn('key', ['admin_invoice_verification', 'admin_invoice_payment'])->get();
        if ($menus->isNotEmpty()) {
            DB::table('role_menu_permissions')->whereIn('menu_id', $menus->pluck('id'))->delete();
            DB::table('menus')->whereIn('id', $menus->pluck('id'))->delete();
            DB::table('menus')->where('sort_order', '>', $menus->max('sort_order'))->decrement('sort_order', $menus->count());
        }

        Schema::table('invoices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('verified_by');
            $table->dropConstrainedForeignId('paid_by');
            $table->dropColumn(['status', 'verified_at', 'rejection_reason', 'paid_at', 'paid_amount', 'payment_proof_path']);
        });
    }
};
