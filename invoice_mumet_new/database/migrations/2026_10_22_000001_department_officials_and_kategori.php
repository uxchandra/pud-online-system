<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * - Department punya pejabat (nama + jabatan) seperti di step-stock; dipakai untuk kolom "Checked by"
 *   dokumen PO warehouse, menggantikan tabel po_approvers.
 * - Tabel kategori menjadi master kode PO (menggantikan po_jenis), dikelola lewat menu Purchase Order > Category.
 */
return new class extends Migration
{
    // Pejabat dari step-stock -> kode department di SIS
    private array $pejabat = [
        'IT'  => ['Adi Winata K.P', 'General Manager'],
        'HRD' => ['Adi Winata K.P', 'General Manager'],
        'MKD' => ['Takahara', 'General Manager'],
        'PUD' => ['Sugito', 'Ast. Manager'],
        'AFD' => ['Yamada Y', 'General Manager'],
    ];

    public function up(): void
    {
        Schema::table('departments', function (Blueprint $table) {
            $table->string('nama_pejabat')->nullable()->after('description');
            $table->string('jabatan')->nullable()->after('nama_pejabat');
        });
        foreach ($this->pejabat as $kode => [$nama, $jabatan]) {
            // Singkatan department tersimpan di kolom name (mis. PUD), nama panjangnya di code
            DB::table('departments')->where(fn ($q) => $q->where('name', $kode)->orWhere('code', $kode))
                ->update(['nama_pejabat' => $nama, 'jabatan' => $jabatan]);
        }

        Schema::create('kategori', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('kode_po', 20)->unique();
            $table->text('deskripsi')->nullable();
            $table->timestamps();
        });
        foreach (DB::table('po_jenis')->get() as $jenis) {
            DB::table('kategori')->insert(['nama' => $jenis->nama, 'kode_po' => $jenis->kode_po, 'created_at' => now(), 'updated_at' => now()]);
        }
        Schema::drop('po_jenis');

        Schema::table('po_warehouse', function (Blueprint $table) {
            $table->dropConstrainedForeignId('po_approver_id');
            $table->foreignId('department_id')->nullable()->after('catatan')->constrained('departments')->nullOnDelete()
                ->comment('Department pemohon, pejabatnya tanda tangan di kolom Checked by');
        });
        Schema::drop('po_approvers');

        // Menu Purchase Order > Category setelah Warehouse
        $warehouse = DB::table('menus')->where('key', 'admin_po_warehouse')->value('sort_order');
        DB::table('menus')->where('sort_order', '>', $warehouse)->increment('sort_order');
        $menuId = DB::table('menus')->insertGetId([
            'name'       => 'Category',
            'key'        => 'admin_kategori',
            'route_name' => 'admin.kategori.index',
            'icon'       => 'M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z',
            'group'      => 'Purchase Order',
            'sort_order' => $warehouse + 1,
            'is_active'  => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        foreach (DB::table('roles')->whereIn('name', ['admin', 'manager'])->pluck('id') as $roleId) {
            DB::table('role_menu_permissions')->insertOrIgnore(['role_id' => $roleId, 'menu_id' => $menuId, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        $menu = DB::table('menus')->where('key', 'admin_kategori')->first();
        if ($menu) {
            DB::table('role_menu_permissions')->where('menu_id', $menu->id)->delete();
            DB::table('menus')->where('id', $menu->id)->delete();
            DB::table('menus')->where('sort_order', '>', $menu->sort_order)->decrement('sort_order');
        }

        Schema::create('po_approvers', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('departemen');
            $table->string('jabatan');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        foreach (DB::table('departments')->whereNotNull('nama_pejabat')->get() as $d) {
            DB::table('po_approvers')->insert(['nama' => $d->nama_pejabat, 'departemen' => $d->description ?: $d->name, 'jabatan' => (string) $d->jabatan, 'created_at' => now(), 'updated_at' => now()]);
        }
        Schema::table('po_warehouse', function (Blueprint $table) {
            $table->dropConstrainedForeignId('department_id');
            $table->foreignId('po_approver_id')->nullable()->after('catatan')->constrained('po_approvers')->nullOnDelete();
        });

        Schema::create('po_jenis', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('kode_po', 20)->unique();
            $table->timestamps();
        });
        foreach (DB::table('kategori')->get() as $k) {
            DB::table('po_jenis')->insert(['nama' => $k->nama, 'kode_po' => $k->kode_po, 'created_at' => now(), 'updated_at' => now()]);
        }
        Schema::drop('kategori');

        Schema::table('departments', function (Blueprint $table) {
            $table->dropColumn(['nama_pejabat', 'jabatan']);
        });
    }
};
