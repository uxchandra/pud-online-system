<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Barang;

class FixGambarBarang extends Command
{
    protected $signature = 'barang:fix-gambar {--dry-run : Hanya tampilkan preview, tidak update DB}';
    protected $description = 'Fix gambar path barang berdasarkan kode';

    public function handle()
    {
        $imagePath = public_path('images/barang');
        $extensions = ['jpeg', 'jpg', 'png', 'jfif', 'webp'];
        $dryRun = $this->option('dry-run');

        $barangs = Barang::select('id', 'kode', 'gambar')->get();

        $canFix = 0;
        $alreadyOk = 0;
        $noFile = 0;

        foreach ($barangs as $barang) {
            $found = null;
            foreach ($extensions as $ext) {
                $filePath = $imagePath . DIRECTORY_SEPARATOR . $barang->kode . '.' . $ext;
                if (file_exists($filePath)) {
                    $found = 'images/barang/' . $barang->kode . '.' . $ext;
                    break;
                }
            }

            if ($found) {
                if ($barang->gambar === $found) {
                    $alreadyOk++;
                } else {
                    $canFix++;
                    if (!$dryRun) {
                        $barang->update(['gambar' => $found]);
                    }
                }
            } else {
                $noFile++;
            }
        }

        $this->info("Total barang       : {$barangs->count()}");
        $this->info("Sudah benar        : {$alreadyOk}");
        $this->info("Di-fix" . ($dryRun ? ' (preview)' : '') . "         : {$canFix}");
        $this->warn("File tidak ada     : {$noFile}");

        if ($dryRun) {
            $this->line('');
            $this->comment('Jalankan tanpa --dry-run untuk apply perubahan.');
        }
    }
}
