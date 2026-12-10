<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * PO general (menu PO List) punya tahap seperti PO Warehouse:
 * draft (belum dirilis ke supplier) dan cancelled (dibatalkan sebelum ditagih).
 * Default tetap 'open' supaya PO yang didaftarkan otomatis dari PO Warehouse tidak berubah.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE purchase_orders MODIFY status ENUM('draft', 'open', 'invoiced', 'closed', 'cancelled') NOT NULL DEFAULT 'open'");
    }

    public function down(): void
    {
        DB::table('purchase_orders')->where('status', 'draft')->update(['status' => 'open']);
        DB::table('purchase_orders')->where('status', 'cancelled')->update(['status' => 'closed']);

        DB::statement("ALTER TABLE purchase_orders MODIFY status ENUM('open', 'invoiced', 'closed') NOT NULL DEFAULT 'open'");
    }
};
