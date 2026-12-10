<?php

namespace App\Imports;

use App\Models\Barang;
use App\Models\Jenis;
use App\Models\Supplier;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Spatie\Activitylog\Facades\LogBatch;

class BarangImport implements ToModel, WithHeadingRow, WithValidation
{
    private $supplierLogs = [];

    public function model(array $row)
    {
        DB::beginTransaction();
        try {
            // Auto-create jenis if not exists
            $jenis = Jenis::firstOrCreate(
                ['jenis_barang' => $row['jenis']]
            );

            // Handle supplier with new logic (update or create based on name)
            $supplierId = $this->handleSupplierByName($row);

            // Process image if exists
            $gambarPath = null;
            if (isset($row['gambar']) && !empty($row['gambar'])) {
                $imagePath = trim($row['gambar']); // Hapus spasi di awal dan akhir
                
                // Bersihkan path dari karakter yang tidak perlu
                $imagePath = str_replace('\\', '/', $imagePath); 
                $imagePath = ltrim($imagePath, '/'); 
                
                // Cek beberapa kemungkinan lokasi file
                $possiblePaths = [
                    public_path($imagePath),
                    public_path('images/' . $imagePath),
                    public_path('images/barang/' . $imagePath), // Tambah path langsung ke folder barang
                    storage_path('app/public/' . $imagePath),
                    storage_path('app/public/images/' . $imagePath),
                    storage_path('app/public/images/barang/' . $imagePath)
                ];

                // Cari file di semua kemungkinan lokasi
                $existingPath = null;
                foreach ($possiblePaths as $path) {
                    if (file_exists($path)) {
                        $existingPath = $path;
                        break;
                    }
                }

                // Jika file ditemukan, langsung gunakan path yang sudah ada
                if ($existingPath) {
                    // Jika file sudah ada di folder yang benar, langsung gunakan path relatifnya
                    if (strpos($existingPath, 'public/images/barang/') !== false) {
                        $gambarPath = 'images/barang/' . basename($imagePath);
                    } else {
                        // Jika file belum di folder yang benar, copy ke folder yang benar
                        $extension = pathinfo($imagePath, PATHINFO_EXTENSION);
                        $fileName = 'barang-' . Str::random(10) . '.' . $extension;
                        
                        // Simpan file ke storage
                        Storage::disk('public')->put(
                            'images/barang/' . $fileName, 
                            file_get_contents($existingPath)
                        );
                        
                        $gambarPath = 'images/barang/' . $fileName;
                    }
                }
            }

            // Prepare data for upsert
            $data = [
                'nama_barang'      => $row['nama_barang'],
                'nama_barang_apb'  => $row['nama_barang_apb'] ?? null,
                'subkategori'      => $row['subkategori'] ?? null,
                'jenis_id'         => $jenis->id,
                'size'             => $row['size'] ?? null,
                'stok_minimum'     => $row['stok_minimum'] ?? 0,
                'stok_maximum'     => $row['stok_maximum'] ?? 0,
                'uom'              => $row['uom'] ?? null,
                'supplier_id'      => $supplierId,
                'price'            => $row['harga'] ?? 0,
                'address'          => $row['address'] ?? null,
                'updated_at'       => now(),
            ];

            // Hanya tambahkan gambar ke data jika ada gambar baru
            if ($gambarPath !== null) {
                $data['gambar'] = $gambarPath;
            }

            // Cek apakah barang sudah ada
            $existingBarang = Barang::where('kode', $row['kode'])->first();
            
            if ($existingBarang) {
                // Jika barang sudah ada, update tanpa mengubah stok
                $existingBarang->update($data);
                $barang = $existingBarang;
            } else {
                // Jika barang baru, tambahkan stok dari Excel (jika ada)
                $data['stok'] = $row['stok'] ?? 0;
                $barang = Barang::create(array_merge(['kode' => $row['kode']], $data));
            }

            DB::commit();
            return $barang;

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Handle supplier by name - update existing or create new
     * 
     * @param array $row
     * @return int|null
     */
    private function handleSupplierByName($row)
    {
        $supplierName = trim($row['supplier'] ?? '');
        
        // Jika nama supplier kosong, return null
        if (empty($supplierName)) {
            return null;
        }
        
        // Cari supplier berdasarkan nama (case insensitive)
        $existingSupplier = Supplier::whereRaw('LOWER(nama) = LOWER(?)', [$supplierName])->first();
        
        if ($existingSupplier) {
            // Update supplier yang sudah ada dengan data dari Excel
            $updateData = [];
            
            // Update kode supplier jika ada di Excel
            if (!empty($row['kode_supplier'])) {
                $updateData['kode_supplier'] = $row['kode_supplier'];
            }
            
            // Update alamat jika ada di Excel
            if (!empty($row['alamat'])) {
                $updateData['alamat'] = $row['alamat'];
            }
            
            // Update telp jika ada di Excel
            if (!empty($row['telp'])) {
                $updateData['telp'] = $row['telp'];
            }
            
            // Update email jika ada di Excel
            if (!empty($row['email'])) {
                $updateData['email'] = $row['email'];
            }
            
            // Update nama_kontak (sales) jika ada di Excel
            if (!empty($row['sales'])) {
                $updateData['nama_kontak'] = $row['sales'];
            }
            
            // Update tahun_bergabung jika ada di Excel
            if (!empty($row['tahun_bergabung'])) {
                $updateData['tahun_bergabung'] = $row['tahun_bergabung'];
            }
            
            // Update status jika ada di Excel
            if (!empty($row['status'])) {
                $updateData['status'] = $row['status'];
            }
            
            // Update jika ada data yang perlu diupdate
            if (!empty($updateData)) {
                $updateData['updated_at'] = now();
                $existingSupplier->update($updateData);
                
                $this->logSupplierAction('updated_existing', $supplierName, $existingSupplier->nama, $updateData);
            } else {
                $this->logSupplierAction('found_existing_no_update', $supplierName, $existingSupplier->nama);
            }
            
            return $existingSupplier->id;
        } else {
            // Buat supplier baru jika tidak ditemukan
            $supplier = $this->createNewSupplierFromExcel($row);
            $this->logSupplierAction('created_new', $supplierName, $supplier->nama);
            
            return $supplier->id;
        }
    }

    /**
     * Create new supplier from Excel data
     * 
     * @param array $row
     * @return Supplier
     */
    private function createNewSupplierFromExcel($row)
    {
        $supplierName = trim($row['supplier']);
        
        // Generate kode supplier jika tidak ada di Excel
        $kodeSupplier = !empty($row['kode_supplier']) 
            ? $row['kode_supplier'] 
            : $this->generateSupplierCode($supplierName);
        
        $supplier = Supplier::create([
            'kode_supplier' => $kodeSupplier,
            'nama' => $supplierName,
            'alamat' => $row['alamat'] ?? null,
            'telp' => $row['telp'] ?? null,
            'email' => $row['email'] ?? null,
            'nama_kontak' => $row['sales'] ?? null,
            'tahun_bergabung' => $row['tahun_bergabung'] ?? date('Y'),
            'status' => $row['status'] ?? null,
            // Field default
            'badan_usaha' => 'PT', // Default value
            'fax' => null,
            'no_kontak' => null,
            'klasifikasi' => 'imported_from_excel',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        
        return $supplier;
    }

    /**
     * Generate unique supplier code based on name
     * 
     * @param string $supplierName
     * @return string
     */
    private function generateSupplierCode($supplierName)
    {
        // Get first 3 characters of supplier name
        $prefix = strtoupper(substr(preg_replace('/[^a-zA-Z]/', '', $supplierName), 0, 3));
        
        // If prefix is less than 3 chars, pad with 'SUP'
        if (strlen($prefix) < 3) {
            $prefix = $prefix . substr('SUP', 0, 3 - strlen($prefix));
        }
        
        // Find the next number for this prefix
        $lastSupplier = Supplier::where('kode_supplier', 'LIKE', $prefix . '%')
                                ->orderBy('kode_supplier', 'desc')
                                ->first();
        
        if ($lastSupplier) {
            // Extract number from last code
            $lastNumber = (int) substr($lastSupplier->kode_supplier, 3);
            $nextNumber = $lastNumber + 1;
        } else {
            $nextNumber = 1;
        }
        
        return $prefix . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Log supplier actions for audit trail
     * 
     * @param string $action
     * @param string $searchTerm
     * @param string $foundName
     * @param array $updateData
     */
    private function logSupplierAction($action, $searchTerm, $foundName, $updateData = [])
    {
        $logEntry = [
            'action' => $action,
            'search_term' => $searchTerm,
            'found_name' => $foundName,
            'update_data' => $updateData,
            'timestamp' => now()
        ];
        
        $this->supplierLogs[] = $logEntry;
        
        // Log to Laravel log file
        $updateInfo = !empty($updateData) ? ' with updates: ' . json_encode($updateData) : '';
        Log::info("Supplier {$action}: '{$searchTerm}' -> '{$foundName}'{$updateInfo}");
    }

    /**
     * Get supplier logs for reporting
     * 
     * @return array
     */
    public function getSupplierLogs()
    {
        return $this->supplierLogs;
    }

    public function rules(): array
    {
        return [
            'jenis'           => 'nullable|string',
            'kode'            => 'required|string|max:255',
            'nama_barang'     => 'required|string|max:255',
            'nama_barang_apb' => 'nullable|string|max:255',
            'subkategori'     => 'nullable|string|max:255',
            'size'            => 'nullable|string|max:255',       
            'stok_minimum'    => 'nullable|numeric',
            'stok_maximum'    => 'nullable|numeric',
            'stok'            => 'nullable|numeric',       
            'supplier'        => 'nullable|max:255',
            'harga'           => 'nullable|numeric',
            'gambar'          => 'nullable|string',
            'address'         => 'nullable|string|max:255',
            'uom'             => 'nullable|string|max:50',
            // Tambahan validasi untuk kolom supplier
            'kode_supplier'   => 'nullable|string|max:255',
            'alamat'          => 'nullable|max:500',
            'telp'            => 'nullable|max:50',
            'email'           => 'nullable|max:255',
            'sales'           => 'nullable|max:255',
            'tahun_bergabung' => 'nullable|max:50',
            'status'          => 'nullable|max:50',
        ];
    }

    public function customValidationMessages()
    {
        return [
            'jenis.string'                => 'Kolom jenis harus berupa teks',
            'kode.required'               => 'Kolom kode wajib diisi',
            'nama_barang.required'        => 'Kolom nama barang wajib diisi',
            'nama_barang.string'          => 'Nama barang harus berupa teks',
            'nama_barang.max'             => 'Nama barang maksimal 255 karakter',
            'nama_barang_apb.string'      => 'Nama barang APB harus berupa teks',
            'nama_barang_apb.max'         => 'Nama barang APB maksimal 255 karakter',
            'subkategori.string'          => 'Subkategori harus berupa teks',
            'subkategori.max'             => 'Subkategori maksimal 255 karakter',
            'size.string'                 => 'Size harus berupa teks',
            'size.max'                    => 'Size maksimal 255 karakter',
            'stok_minimum.numeric'        => 'Stok minimum harus berupa angka',
            'stok_maximum.numeric'        => 'Stok maximum harus berupa angka',
            'stok.numeric'                => 'Stok harus berupa angka',
            'supplier.max'                => 'Supplier maksimal 255 karakter',
            'harga.numeric'               => 'Harga harus berupa angka',
            'gambar.string'               => 'Format path gambar tidak valid',
            'address.string'              => 'Kolom alamat harus berupa teks',
            'address.max'                 => 'Kolom alamat maksimal 255 karakter',
            'uom.string'                  => 'Kolom uom harus berupa teks',
            'uom.max'                     => 'Kolom uom maksimal 50 karakter',
            // Tambahan pesan validasi untuk kolom supplier
            'kode_supplier.string'        => 'Kode supplier harus berupa teks',
            'kode_supplier.max'           => 'Kode supplier maksimal 255 karakter',
            'alamat.max'                  => 'Alamat supplier maksimal 500 karakter',
            'telp.max'                    => 'Telepon maksimal 50 karakter',
            'email.max'                   => 'Email maksimal 255 karakter',
            'sales.max'                   => 'Nama sales maksimal 255 karakter',
            'tahun_bergabung.max'         => 'Tahun bergabung maksimal 50 karakter',
            'status.max'                  => 'Status maksimal 50 karakter',
        ];
    }
}