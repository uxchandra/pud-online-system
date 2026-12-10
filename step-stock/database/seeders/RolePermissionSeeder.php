<?php


namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use App\Models\User;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        // Daftar permissions berdasarkan menu di layout.app
        $permissions = [
            'view_dashboard',
            'view_barang',
            'edit_barang',
            'view_jenis_barang',
            'view_department',
            'view_supplier',
            'view_barang_masuk',
            'view_barang_keluar',
            'view_orders',
            'view_laporan_stok',
            'view_laporan_barang_masuk',
            'view_laporan_barang_keluar',
            'view_laporan_permintaan',
            'view_master_event',
            'view_scan_label',
            'view_sto_items',
            'view_data_pengguna',
            'manage_permissions',
        ];

        // Buat permissions kalau belum ada
        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // Buat atau ambil role
        $superadmin = Role::firstOrCreate(['role' => 'superadmin', 'role' => 'superadmin', 'guard_name' => 'web']);
        $kepalaGudang = Role::firstOrCreate(['role' => 'kepala gudang', 'role' => 'kepala gudang', 'guard_name' => 'web']);
        $adminGudang = Role::firstOrCreate(['role' => 'admin gudang', 'role' => 'admin gudang', 'guard_name' => 'web']);
        $adminDivisi = Role::firstOrCreate(['role' => 'admin divisi', 'role' => 'admin divisi', 'guard_name' => 'web']);
        $kepalaDivisi = Role::firstOrCreate(['role' => 'kepala divisi', 'role' => 'kepala divisi', 'guard_name' => 'web']);

        // Assign permissions ke role
        $superadmin->syncPermissions($permissions); // Superadmin dapat semua akses
        $kepalaGudang->syncPermissions([
            'view_dashboard',
            'view_barang',
            'view_jenis_barang',
            'view_department',
            'view_supplier',
            'view_barang_masuk',
            'view_barang_keluar',
            'view_orders',
            'view_laporan_stok',
            'view_laporan_barang_masuk',
            'view_laporan_barang_keluar',
            'view_laporan_permintaan',
            'view_master_event',
            'view_scan_label',
            'view_sto_items',
            'view_data_pengguna',
        ]);
        $adminGudang->syncPermissions([
            'view_dashboard',
            'view_barang',
            'view_jenis_barang',
            'view_department',
            'view_supplier',
            'view_barang_masuk',
            'view_barang_keluar',
            'view_orders',
            'view_laporan_stok',
            'view_laporan_barang_masuk',
            'view_laporan_barang_keluar',
            'view_laporan_permintaan',
            'view_master_event',
            'view_scan_label',
            'view_sto_items',
        ]);
        $adminDivisi->syncPermissions([
            'view_dashboard',
            'view_orders',
            'view_laporan_permintaan',
        ]);
        $kepalaDivisi->syncPermissions([
            'view_dashboard',
            'view_orders',
            'view_laporan_permintaan',
        ]);
    }
}