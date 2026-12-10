<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Grup "Monitoring" dipecah jadi dropdown per modul. Setiap grup tampil sebagai dropdown di sidebar.
     * key => [group, sort_order]
     */
    private array $baru = [
        'admin_dashboard'   => [null, 1],
        'admin_po_list'     => ['Purchase Order', 2],
        'admin_tickets'     => ['Invoice', 3],
        'admin_laporan'     => ['Laporan', 4],
        'admin_users'       => ['Manajemen User', 5],
        'admin_karyawan'    => ['Manajemen User', 6],
        'admin_departments' => ['Manajemen User', 7],
        'admin_roles'       => ['Manajemen User', 8],
        'admin_companies'   => ['Manajemen User', 9],
        'admin_guests'      => [null, 10],
    ];

    private array $lama = [
        'admin_dashboard'   => [null, 1],
        'admin_po_list'     => ['Monitoring', 2],
        'admin_tickets'     => ['Monitoring', 3],
        'admin_laporan'     => ['Monitoring', 4],
        'admin_guests'      => ['Monitoring', 5],
        'admin_users'       => ['Manajemen User', 6],
        'admin_karyawan'    => ['Manajemen User', 7],
        'admin_departments' => ['Manajemen User', 8],
        'admin_roles'       => ['Manajemen User', 9],
        'admin_companies'   => ['Manajemen User', 10],
    ];

    public function up(): void
    {
        $this->terapkan($this->baru);
    }

    public function down(): void
    {
        $this->terapkan($this->lama);
    }

    private function terapkan(array $susunan): void
    {
        foreach ($susunan as $key => [$group, $urutan]) {
            DB::table('menus')
                ->where('key', $key)
                ->update(['group' => $group, 'sort_order' => $urutan, 'updated_at' => now()]);
        }
    }
};
