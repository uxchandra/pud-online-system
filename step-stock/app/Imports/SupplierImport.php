<?php

namespace App\Imports;

use App\Models\Supplier;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\Concerns\Importable;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Illuminate\Support\Carbon;

class SupplierImport implements ToModel, WithHeadingRow, WithValidation, SkipsEmptyRows
{
    use Importable;

    public function model(array $row)
    {
        // Process the tahun_bergabung field
        $tahunBergabung = $row['tahun_bergabung'] ?? null;
        
        // Proses nilai tahun_bergabung
        if ($tahunBergabung !== null) {
            // Kasus khusus: jika nilai adalah tahun 4 digit saja (1900-2099)
            if (is_string($tahunBergabung) && preg_match('/^(19|20)\d{2}$/', $tahunBergabung)) {
                // Biarkan nilai tahun apa adanya
                // Misalnya "2025" tetap "2025"
            }
            // Kasus khusus: jika nilai numeric kecil (kemungkinan tahun)
            else if (is_numeric($tahunBergabung) && $tahunBergabung >= 1900 && $tahunBergabung <= 2099) {
                // Anggap ini adalah tahun, bukan tanggal Excel
                $tahunBergabung = (string)intval($tahunBergabung);
            }
            // Kasus untuk tanggal Excel numeric
            else if (is_numeric($tahunBergabung)) {
                try {
                    // Jika nilai numerik > 2099, kemungkinan besar ini adalah tanggal Excel
                    $date = Carbon::instance(\PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($tahunBergabung));
                    $tahunBergabung = $date->format('j M Y'); // Format: "1 Des 2022"
                    
                    // Terjemahkan bulan ke bahasa Indonesia
                    $bulanInggris = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
                    $bulanIndonesia = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Ags', 'Sep', 'Okt', 'Nov', 'Des'];
                    $tahunBergabung = str_replace($bulanInggris, $bulanIndonesia, $tahunBergabung);
                } catch (\Exception $e) {
                    // Jika gagal konversi, gunakan nilai asli
                }
            }
            // Kasus untuk string yang bisa dikonversi ke tanggal (seperti "01/12/2022")
            else if (is_string($tahunBergabung) && strtotime($tahunBergabung) !== false) {
                try {
                    $date = Carbon::parse($tahunBergabung);
                    $tahunBergabung = $date->format('j M Y');
                    
                    // Terjemahkan bulan ke bahasa Indonesia
                    $bulanInggris = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
                    $bulanIndonesia = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Ags', 'Sep', 'Okt', 'Nov', 'Des'];
                    $tahunBergabung = str_replace($bulanInggris, $bulanIndonesia, $tahunBergabung);
                } catch (\Exception $e) {
                    // Jika gagal konversi, gunakan nilai asli
                }
            }
            // Untuk kasus lainnya, gunakan nilai asli
        }

        // Coba cari supplier berdasarkan kode_supplier
        $existingSupplier = Supplier::where('kode_supplier', $row['kode_supplier'])
                                  ->first();

        // Data yang akan disimpan/diupdate
        $supplierData = [
            'kode_supplier'   => $row['kode_supplier'],
            'badan_usaha'     => $row['badan_usaha'],
            'nama'            => $row['nama'],
            'alamat'          => $row['alamat'] ?? null,
            'email'           => $row['email'] ?? null,
            'telp'            => $row['telp'] ?? null,
            'fax'             => $row['fax'] ?? null,
            'nama_kontak'     => $row['nama_kontak'] ?? null,
            'no_kontak'       => $row['no_kontak'] ?? null,
            'tahun_bergabung' => $tahunBergabung,
            'status'          => $row['status'] ?? null,
            'klasifikasi'     => $row['klasifikasi'] ?? null,
        ];

        if ($existingSupplier) {
            // Update supplier yang sudah ada
            $existingSupplier->update($supplierData);
            return $existingSupplier;
        } else {
            // Create supplier baru
            return Supplier::create($supplierData);
        }
    }
    
    public function rules(): array
    {
        return [
            'kode_supplier' => 'required',
            'badan_usaha'   => 'required',
            'nama'          => 'required',
            'alamat'        => 'nullable',       
            'email'         => 'nullable',
            'telp'          => 'nullable',
            'fax'           => 'nullable',       
            'nama_kontak'   => 'nullable',
            'no_kontak'     => 'nullable',
            'tahun_bergabung' => 'nullable',
            'status'        => 'nullable',
            'klasifikasi'   => 'nullable',
        ];
    }

    public function customValidationMessages(): array
    {
        return [
            'kode_supplier.required' => 'Kode supplier wajib diisi',
            'badan_usaha.required'   => 'Badan usaha wajib diisi',
            'nama.required'          => 'Nama supplier wajib diisi',
        ];
    }
}