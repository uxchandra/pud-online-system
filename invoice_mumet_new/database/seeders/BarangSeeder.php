<?php

namespace Database\Seeders;

use App\Models\Barang;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Data dummy untuk menu Data Master > Item List.
 * Jalankan: php artisan db:seed --class=BarangSeeder (aman diulang, upsert per kode_barang).
 */
class BarangSeeder extends Seeder
{
    public function run(): void
    {
        $kategori = DB::table('kategori')->pluck('id', 'nama');

        $items = [
            // [kode, nama, kategori, satuan, harga, keterangan]
            ['APD-001', 'Helm Safety Putih', 'APD', 'PCS', 65000, 'Standar SNI'],
            ['APD-002', 'Sarung Tangan Katun', 'APD', 'PSG', 8500, null],
            ['APD-003', 'Sarung Tangan Karet Nitrile', 'APD', 'BOX', 95000, 'Isi 100 pcs'],
            ['APD-004', 'Masker Medis 3 Ply', 'APD', 'BOX', 35000, 'Isi 50 pcs'],
            ['APD-005', 'Kacamata Safety Bening', 'APD', 'PCS', 27500, null],
            ['APD-006', 'Earplug Busa', 'APD', 'PSG', 4500, null],
            ['APD-007', 'Sepatu Safety Size 42', 'APD', 'PSG', 325000, 'Ujung besi'],
            ['APD-008', 'Rompi Safety Reflektif', 'APD', 'PCS', 45000, 'Warna hijau stabilo'],
            ['APD-009', 'Apron Karet', 'APD', 'PCS', 55000, null],
            ['APD-010', 'Full Body Harness', 'APD', 'SET', 850000, 'Double lanyard'],
            ['ATK-001', 'Kertas HVS A4 70gsm', 'ATK', 'RIM', 52000, null],
            ['ATK-002', 'Kertas HVS F4 70gsm', 'ATK', 'RIM', 58000, null],
            ['ATK-003', 'Pulpen Hitam 0.5mm', 'ATK', 'BOX', 30000, 'Isi 12 pcs'],
            ['ATK-004', 'Spidol Whiteboard Hitam', 'ATK', 'PCS', 9500, null],
            ['ATK-005', 'Map Plastik Snelhecter', 'ATK', 'PCS', 3500, null],
            ['ATK-006', 'Ordner Besar', 'ATK', 'PCS', 28000, null],
            ['ATK-007', 'Stapler No. 10', 'ATK', 'PCS', 22000, null],
            ['ATK-008', 'Isi Staples No. 10', 'ATK', 'BOX', 3000, null],
            ['ATK-009', 'Lakban Bening 2 Inch', 'ATK', 'ROLL', 12000, null],
            ['ATK-010', 'Tinta Printer Epson Hitam', 'ATK', 'BTL', 95000, '70 ml'],
            ['MSN-001', 'Mesin Press Hidrolik 50T', null, 'UNIT', null, 'Line produksi A'],
            ['MSN-002', 'Mesin Bubut CNC', null, 'UNIT', null, 'Line produksi B'],
            ['MSN-003', 'Kompresor Angin 10HP', null, 'UNIT', null, 'Utility'],
            ['MSN-004', 'Forklift 3 Ton', null, 'UNIT', null, 'Warehouse'],
            ['SPR-001', 'V-Belt A-52', null, 'PCS', 45000, 'Sparepart kompresor'],
            ['SPR-002', 'Bearing 6205 ZZ', null, 'PCS', 38000, null],
            ['SPR-003', 'Oli Hidrolik ISO 68', null, 'LTR', 42000, null],
            ['SPR-004', 'Filter Udara Kompresor', null, 'PCS', 175000, null, false],
        ];

        foreach ($items as $row) {
            [$kode, $nama, $kat, $satuan, $harga, $ket] = $row;
            Barang::updateOrCreate(['kode_barang' => $kode], [
                'nama_barang' => $nama,
                'kategori_id' => $kat ? ($kategori[$kat] ?? null) : null,
                'satuan'      => $satuan,
                'harga'       => $harga,
                'keterangan'  => $ket,
                'is_active'   => $row[6] ?? true,
            ]);
        }
    }
}
