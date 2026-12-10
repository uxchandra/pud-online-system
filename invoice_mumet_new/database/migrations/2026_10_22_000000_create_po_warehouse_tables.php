<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PO untuk PB gudang dibuat di SIS (menu Purchase Order > Warehouse), menggantikan pembuatan PO di step-stock.
 * Alur: pilih item PB yang sudah disetujui (dikelompokkan per supplier) -> isi harga/diskon/VAT -> PO draft
 * dicetak untuk ditandatangani -> upload PO bertanda tangan -> PO terdaftar di PO List & No PO terkirim ke gudang.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Referensi dari master barang gudang, dipakai sebagai nilai awal form PO
        Schema::table('pb_warehouse_items', function (Blueprint $table) {
            $table->decimal('harga_gudang', 15, 3)->nullable()->after('supplier_gudang');
            $table->string('jenis_barang')->nullable()->after('harga_gudang');
            $table->string('kode_po', 20)->nullable()->after('jenis_barang');
        });

        // Kode jenis PO untuk penomoran, contoh 0043-APD/STEP/X/26
        Schema::create('po_jenis', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('kode_po', 20)->unique();
            $table->timestamps();
        });

        Schema::create('po_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('kode_po', 20);
            $table->unsignedSmallInteger('tahun');
            $table->unsignedInteger('seq_terakhir')->default(0);
            $table->timestamps();
            $table->unique(['kode_po', 'tahun']);
        });

        // Pejabat department pemohon yang ikut tanda tangan di kolom "Checked by"
        Schema::create('po_approvers', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('departemen');
            $table->string('jabatan');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('po_warehouse', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_po')->unique();
            $table->string('kode_po', 20);
            $table->foreignId('supplier_id')->constrained('users');
            $table->date('tanggal_po');
            $table->decimal('discount_percent', 5, 2)->default(0);
            $table->decimal('vat_percent', 5, 2)->default(11);
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('subtotal_amount', 15, 2)->default(0);
            $table->decimal('vat_amount', 15, 2)->default(0);
            $table->decimal('grand_total', 15, 2)->default(0);
            $table->text('catatan')->nullable();
            $table->foreignId('po_approver_id')->nullable()->constrained('po_approvers')->nullOnDelete();
            // draft (menunggu tanda tangan) -> sent (PO bertanda tangan diupload) / cancelled
            $table->string('status', 20)->default('draft')->index();
            $table->string('file_signed')->nullable();
            $table->foreignId('purchase_order_id')->nullable()->constrained('purchase_orders')->nullOnDelete()
                ->comment('PO di PO List, dibuat saat PO bertanda tangan diupload');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('po_warehouse_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('po_warehouse_id')->constrained('po_warehouse')->cascadeOnDelete();
            $table->foreignId('pb_warehouse_item_id')->constrained('pb_warehouse_items');
            $table->string('kode_barang')->nullable();
            $table->string('nama_barang');
            $table->string('satuan', 50)->nullable();
            $table->unsignedInteger('qty');
            $table->decimal('unit_price', 15, 3);
            $table->decimal('amount', 15, 2);
            $table->timestamps();
        });

        // Data awal dari step-stock: jenis yang punya kode PO & nomor terakhirnya, supaya nomor tidak bentrok
        DB::table('po_jenis')->insert(['nama' => 'APD', 'kode_po' => 'APD', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('po_sequences')->insert(['kode_po' => 'APD', 'tahun' => 2026, 'seq_terakhir' => 42, 'created_at' => now(), 'updated_at' => now()]);

        foreach ([
            ['Adi Winata K.P', 'Information Technology', 'General Manager'],
            ['Adi Winata K.P', 'Human Resource Department', 'General Manager'],
            ['Adi Winata K.P', 'Safety GA', 'General Manager'],
            ['Takahara', 'Marketing Department', 'General Manager'],
            ['Sugito', 'Purchasing Departement', 'Ast. Manager'],
            ['Yamada Y', 'Accounting and Financial Department', 'General Manager'],
        ] as [$nama, $departemen, $jabatan]) {
            DB::table('po_approvers')->insert([
                'nama' => $nama, 'departemen' => $departemen, 'jabatan' => $jabatan,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        // Menu Purchase Order > Warehouse tepat di bawah PO List
        $poList = DB::table('menus')->where('key', 'admin_po_list')->value('sort_order') ?? 4;
        DB::table('menus')->where('sort_order', '>', $poList)->increment('sort_order');
        $menuId = DB::table('menus')->insertGetId([
            'name'       => 'Warehouse',
            'key'        => 'admin_po_warehouse',
            'route_name' => 'admin.po-warehouse.index',
            'icon'       => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4',
            'group'      => 'Purchase Order',
            'sort_order' => $poList + 1,
            'is_active'  => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        foreach (DB::table('roles')->whereIn('name', ['admin', 'manager'])->pluck('id') as $roleId) {
            DB::table('role_menu_permissions')->insertOrIgnore([
                'role_id' => $roleId, 'menu_id' => $menuId, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        $menu = DB::table('menus')->where('key', 'admin_po_warehouse')->first();
        if ($menu) {
            DB::table('role_menu_permissions')->where('menu_id', $menu->id)->delete();
            DB::table('menus')->where('id', $menu->id)->delete();
            DB::table('menus')->where('sort_order', '>', $menu->sort_order)->decrement('sort_order');
        }

        Schema::dropIfExists('po_warehouse_items');
        Schema::dropIfExists('po_warehouse');
        Schema::dropIfExists('po_approvers');
        Schema::dropIfExists('po_sequences');
        Schema::dropIfExists('po_jenis');

        Schema::table('pb_warehouse_items', function (Blueprint $table) {
            $table->dropColumn(['harga_gudang', 'jenis_barang', 'kode_po']);
        });
    }
};
