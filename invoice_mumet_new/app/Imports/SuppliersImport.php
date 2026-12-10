<?php

namespace App\Imports;

use Maatwebsite\Excel\Concerns\WithCalculatedFormulas;

/**
 * Membaca file hasil Export Excel menu Supplier (lihat SuppliersExport) menjadi baris siap-simpan.
 * Kolom dibaca berdasarkan posisi:
 * A No, B Nama Supplier, C Kategori, D Email, E Telepon, F NPWP, G Alamat, H Deskripsi, I Jumlah User (diabaikan), J Status.
 *
 * Nilai "-" (cara export menulis data kosong) dianggap kosong. Baris yang tidak valid dilewati
 * dengan keterangan; baris lain tetap diimport.
 */
class SuppliersImport implements WithCalculatedFormulas
{
    /**
     * @param  array  $sheetRows  baris mentah sheet pertama (termasuk header)
     * @return array{rows: array, errors: array}
     */
    public static function parse(array $sheetRows): array
    {
        $rows = [];
        $errors = [];

        if (self::normalize($sheetRows[0][1] ?? '') !== 'NAMA SUPPLIER') {
            return ['rows' => [], 'errors' => ['Format file tidak sesuai (kolom B harus "Nama Supplier"). Gunakan file dari Export Excel / Download Template.']];
        }

        $seenNames = [];

        foreach (array_slice($sheetRows, 1) as $i => $cells) {
            $line = $i + 2;
            $cells = array_map([self::class, 'text'], array_pad(array_values($cells), 10, null));

            // Baris kosong (kolom No & Jumlah User tidak dihitung)
            if (collect([1, 2, 3, 4, 5, 6, 7, 9])->every(fn ($c) => $cells[$c] === null)) {
                continue;
            }

            [, $name, $category, $email, $phone, $npwp, $address, $description, , $status] = $cells;

            $rowErrors = [];

            if ($name === null) {
                $rowErrors[] = 'Nama Supplier wajib diisi';
            } elseif (mb_strlen($name) > 255) {
                $rowErrors[] = 'Nama Supplier maksimal 255 karakter';
            } elseif (isset($seenNames[self::normalize($name)])) {
                $rowErrors[] = "Nama Supplier {$name} duplikat dengan baris {$seenNames[self::normalize($name)]}";
            }

            if ($category !== null && mb_strlen($category) > 100) $rowErrors[] = 'Kategori maksimal 100 karakter';
            if ($email !== null && (! filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 255)) $rowErrors[] = 'Email tidak valid';
            if ($phone !== null && mb_strlen($phone) > 50) $rowErrors[] = 'Telepon maksimal 50 karakter';
            if ($npwp !== null && mb_strlen($npwp) > 50) $rowErrors[] = 'NPWP maksimal 50 karakter';

            $isActive = self::parseStatus($status);
            if ($isActive === null) $rowErrors[] = 'Status harus Active / Inactive';

            if ($rowErrors) {
                $errors[] = "Baris {$line}: " . implode(', ', $rowErrors);
                continue;
            }

            $seenNames[self::normalize($name)] = $line;

            $rows[] = [
                'line' => $line,
                'name' => $name,
                'category' => $category,
                'email' => $email,
                'phone' => $phone,
                'npwp' => $npwp,
                'address' => $address,
                'description' => $description,
                'is_active' => $isActive,
            ];
        }

        return ['rows' => $rows, 'errors' => $errors];
    }

    /** Pencocokan nama tidak peka huruf besar/kecil & spasi berlebih. */
    public static function normalize($value): string
    {
        return mb_strtoupper(preg_replace('/\s+/', ' ', trim((string) $value)));
    }

    /** Isi sel -> string ter-trim, atau null kalau kosong / "-". */
    private static function text($value): ?string
    {
        // Angka panjang (mis. telepon/NPWP yang diketik ulang) jangan sampai jadi 8.12E+11
        if (is_float($value) && floor($value) == $value) {
            $value = sprintf('%.0f', $value);
        }

        $value = trim((string) $value);

        return $value === '' || $value === '-' ? null : $value;
    }

    /** Kosong dianggap Active (sama seperti default form tambah supplier). */
    private static function parseStatus(?string $value): ?bool
    {
        return match (self::normalize($value)) {
            '', 'ACTIVE', 'AKTIF', 'YA', '1' => true,
            'INACTIVE', 'NONAKTIF', 'TIDAK AKTIF', 'TIDAK', '0' => false,
            default => null,
        };
    }
}
