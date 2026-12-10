<?php

namespace App\Livewire\Concerns;

/**
 * Pencarian tanggal untuk daftar yang dikelompokkan per hari:
 * "2024", "Mei", "Mei 2024", "12 Mei", "12 Mei 2024", atau potongan "2024-05-12".
 */
trait CariTanggal
{
    private static array $namaBulan = [
        'januari' => '01', 'jan' => '01', 'februari' => '02', 'feb' => '02', 'maret' => '03', 'mar' => '03',
        'april' => '04', 'apr' => '04', 'mei' => '05', 'may' => '05', 'juni' => '06', 'jun' => '06',
        'juli' => '07', 'jul' => '07', 'agustus' => '08', 'agt' => '08', 'aug' => '08',
        'september' => '09', 'sep' => '09', 'oktober' => '10', 'okt' => '10', 'oct' => '10',
        'november' => '11', 'nov' => '11', 'desember' => '12', 'des' => '12', 'dec' => '12',
    ];

    /**
     * Tambahkan kondisi pencarian tanggal ke $q (di dalam where/orWhere milik pemanggil).
     */
    protected function kondisiTanggal($q, string $kolom, string $search): void
    {
        $q->orWhereRaw("DATE($kolom) LIKE ?", ['%' . $search . '%']);

        $kata = strtolower(trim($search));

        if (preg_match('/^(20\d{2})$/', $kata)) {
            $q->orWhereRaw("YEAR($kolom) = ?", [$kata]);
        }

        foreach (self::$namaBulan as $nama => $bulan) {
            if ($kata === $nama) {
                $q->orWhereRaw("MONTH($kolom) = ?", [$bulan]);
            } elseif (preg_match('/^' . $nama . '\s+(20\d{2})$/', $kata, $m)) {
                $q->orWhereRaw("MONTH($kolom) = ? AND YEAR($kolom) = ?", [$bulan, $m[1]]);
            } elseif (preg_match('/^(\d{1,2})\s+' . $nama . '$/', $kata, $m)) {
                $q->orWhereRaw("DAY($kolom) = ? AND MONTH($kolom) = ?", [$m[1], $bulan]);
            } elseif (preg_match('/^(\d{1,2})\s+' . $nama . '\s+(20\d{2})$/', $kata, $m)) {
                $q->orWhereRaw("DAY($kolom) = ? AND MONTH($kolom) = ? AND YEAR($kolom) = ?", [$m[1], $bulan, $m[2]]);
            }
        }
    }
}
