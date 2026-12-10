<?php

namespace App\Services;

use App\Models\Invoice;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

/**
 * Import pembayaran invoice dari Excel (menu Invoice). Template berisi invoice yang belum dibayar;
 * finance mengisi tanggal & jumlah bayar, baris yang tanggal & jumlahnya kosong diabaikan.
 */
class ImportPembayaran
{
    // Judul kolom template (pencocokan saat baca tidak peka huruf besar/kecil)
    public const KOLOM = [
        'invoice' => 'Invoice Number',
        'supplier' => 'Supplier',
        'po' => 'PO Number',
        'total' => 'Invoice Total',
        'tanggal' => 'Payment Date (DD/MM/YYYY)',
        'jumlah' => 'Paid Amount',
        'id' => 'System ID (do not edit)',
    ];

    public function template(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Payment');
        $sheet->fromArray(array_values(self::KOLOM), null, 'A1');

        $invoices = Invoice::belumDibayar()->with('ticket.company', 'purchaseOrders:id,po_number')->orderBy('id')->get();
        $baris = 2;
        foreach ($invoices as $invoice) {
            $sheet->setCellValueExplicit("A{$baris}", $invoice->invoice_number, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValue("B{$baris}", $invoice->ticket->company?->name ?? '');
            $sheet->setCellValue("C{$baris}", $invoice->purchaseOrders->pluck('po_number')->join(', '));
            $sheet->setCellValue("D{$baris}", (float) $invoice->grand_total);
            $sheet->setCellValue("G{$baris}", $invoice->id);
            $baris++;
        }

        $akhir = max($baris - 1, 2);
        $sheet->getStyle('A1:G1')->getFont()->setBold(true);
        $sheet->getStyle('A1:G1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E2E8F0');
        $sheet->getStyle('E1:F1')->getFill()->getStartColor()->setRGB('FEF3C7');
        $sheet->getStyle("G2:G{$akhir}")->getFont()->getColor()->setRGB('94A3B8');
        $sheet->getStyle("D2:D{$akhir}")->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle("F2:F{$akhir}")->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle("E2:E{$akhir}")->getNumberFormat()->setFormatCode('dd/mm/yyyy');
        $sheet->getStyle("A2:A{$akhir}")->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        foreach (['A' => 22, 'B' => 32, 'C' => 22, 'D' => 16, 'E' => 26, 'F' => 16, 'G' => 22] as $kolom => $lebar) {
            $sheet->getColumnDimension($kolom)->setWidth($lebar);
        }
        $sheet->freezePane('A2');

        return $spreadsheet;
    }

    /**
     * Baca file & cocokkan setiap baris dengan invoice.
     *
     * @return array{error: ?string, baris: array<int, array<string, mixed>>}
     */
    public function baca(string $path, string $ekstensi = 'xlsx'): array
    {
        // Nama file upload sementara Livewire (berisi "=", "--hash=") tidak bisa dibuka reader xlsx (zip://),
        // jadi disalin dulu ke file sementara bernama sederhana. Reader dipilih dari ekstensi asli.
        $salinan = tempnam(sys_get_temp_dir(), 'imp');
        try {
            copy($path, $salinan);
            $reader = IOFactory::createReader(match (strtolower($ekstensi)) {
                'xls' => 'Xls',
                'csv', 'txt' => 'Csv',
                default => 'Xlsx',
            });
            $rows = $reader->load($salinan)->getActiveSheet()->toArray(null, true, false, false);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Import pembayaran: file tidak terbaca - ' . $e->getMessage());

            return ['error' => 'File tidak bisa dibaca. Pastikan formatnya Excel (.xlsx/.xls) atau CSV.', 'baris' => []];
        } finally {
            @unlink($salinan);
        }

        $kolom = $this->petaKolom($rows[0] ?? []);
        foreach (['invoice', 'tanggal', 'jumlah'] as $wajib) {
            if (! isset($kolom[$wajib])) {
                return ['error' => 'Kolom "' . self::KOLOM[$wajib] . '" tidak ditemukan di baris pertama. Gunakan template dari tombol Download Template.', 'baris' => []];
            }
        }

        $data = collect($rows)->slice(1)
            ->map(fn ($row, $i) => [
                'baris' => $i + 1,
                'invoice_number' => trim((string) ($row[$kolom['invoice']] ?? '')),
                'supplier' => isset($kolom['supplier']) ? trim((string) ($row[$kolom['supplier']] ?? '')) : '',
                'id' => isset($kolom['id']) ? (int) ($row[$kolom['id']] ?? 0) : 0,
                'tanggal_mentah' => $row[$kolom['tanggal']] ?? null,
                'jumlah_mentah' => $row[$kolom['jumlah']] ?? null,
            ])
            // Baris tanpa tanggal & jumlah = belum dibayar, diabaikan
            ->reject(fn ($r) => $this->kosong($r['tanggal_mentah']) && $this->kosong($r['jumlah_mentah']))
            ->values();

        if ($data->isEmpty()) {
            return ['error' => 'Tidak ada baris yang diisi tanggal & jumlah bayar.', 'baris' => []];
        }

        $invoices = Invoice::with('ticket.company')
            ->where(fn ($q) => $q->whereIn('invoice_number', $data->pluck('invoice_number')->filter()->unique())
                ->orWhereIn('id', $data->pluck('id')->filter()->unique()))
            ->get();
        $perId = $invoices->keyBy('id');
        $kandidat = $invoices->groupBy(fn (Invoice $i) => Str::upper(trim($i->invoice_number)));

        $dipakai = [];
        $hasil = $data->map(function ($r) use ($kandidat, $perId, &$dipakai) {
            $hasil = $this->cocokkan($r, $kandidat, $perId);
            // Invoice yang sama muncul dua kali di file
            if ($hasil['invoice_id'] && isset($dipakai[$hasil['invoice_id']])) {
                $hasil = [...$hasil, 'status' => 'error', 'pesan' => 'Duplikat dengan baris ' . $dipakai[$hasil['invoice_id']] . '.'];
            } elseif ($hasil['invoice_id']) {
                $dipakai[$hasil['invoice_id']] = $r['baris'];
            }

            return $hasil;
        });

        return ['error' => null, 'baris' => $hasil->all()];
    }

    private function cocokkan(array $r, Collection $kandidat, Collection $perId): array
    {
        $tanggal = $this->tanggal($r['tanggal_mentah']);
        $jumlah = $this->angka($r['jumlah_mentah']);
        $hasil = [
            'baris' => $r['baris'],
            'invoice_number' => $r['invoice_number'],
            'supplier' => $r['supplier'],
            'tanggal' => $tanggal?->toDateString(),
            'jumlah' => $jumlah,
            'invoice_id' => null,
            'total' => null,
            'status' => 'error',
            'pesan' => '',
        ];

        if ($r['invoice_number'] === '') {
            return [...$hasil, 'pesan' => 'Invoice Number kosong.'];
        }

        // System ID dari template = kunci pasti; nomor invoice tetap dicek supaya baris yang tergeser ketahuan
        if ($r['id'] && ($invoice = $perId->get($r['id']))) {
            if (Str::upper(trim($invoice->invoice_number)) !== Str::upper($r['invoice_number'])) {
                return [...$hasil, 'pesan' => 'System ID tidak sesuai dengan Invoice Number. Jangan ubah/geser kolom System ID.'];
            }
            $cocok = collect([$invoice]);
        } else {
            $cocok = $kandidat->get(Str::upper($r['invoice_number']), collect());
        }
        if ($cocok->count() > 1 && $r['supplier'] !== '') {
            $nama = Str::lower($r['supplier']);
            $cocok = $cocok->filter(fn (Invoice $i) => Str::contains(Str::lower((string) $i->ticket->company?->name), $nama))->values();
        }
        if ($cocok->isEmpty()) {
            return [...$hasil, 'pesan' => 'Invoice tidak ditemukan.'];
        }
        if ($cocok->count() > 1) {
            return [...$hasil, 'pesan' => 'Nomor invoice dipakai lebih dari satu invoice. Gunakan template terbaru (kolom System ID).'];
        }

        $invoice = $cocok->first();
        $hasil = [...$hasil, 'invoice_id' => $invoice->id, 'total' => (float) $invoice->grand_total, 'supplier' => $invoice->ticket->company?->name ?? $r['supplier']];

        if ($invoice->status === Invoice::STATUS_PAID) {
            return [...$hasil, 'pesan' => 'Sudah dibayar (' . $invoice->paid_at?->format('d/m/Y') . ').'];
        }
        if (! $invoice->bisaDibayar()) {
            return [...$hasil, 'pesan' => 'Invoice berstatus Rejected, menunggu diperbaiki supplier.'];
        }
        if (! $tanggal) {
            return [...$hasil, 'pesan' => 'Payment Date kosong / format salah (DD/MM/YYYY).'];
        }
        if ($tanggal->isFuture()) {
            return [...$hasil, 'pesan' => 'Payment Date tidak boleh lebih dari hari ini.'];
        }
        if ($jumlah === null || $jumlah <= 0) {
            return [...$hasil, 'pesan' => 'Paid Amount kosong / bukan angka.'];
        }
        if (abs($jumlah - (float) $invoice->grand_total) >= 1) {
            return [...$hasil, 'status' => 'warning', 'pesan' => 'Jumlah bayar berbeda dengan total invoice.'];
        }

        return [...$hasil, 'status' => 'ok'];
    }

    private function petaKolom(array $header): array
    {
        $normal = fn ($teks) => Str::of((string) $teks)->lower()->replaceMatches('/\(.*?\)/', '')->squish()->toString();
        $cari = collect(self::KOLOM)->map($normal)->flip();

        $peta = [];
        foreach ($header as $i => $teks) {
            if ($kunci = $cari[$normal($teks)] ?? null) {
                $peta[$kunci] ??= $i;
            }
        }

        return $peta;
    }

    private function kosong($nilai): bool
    {
        return $nilai === null || trim((string) $nilai) === '';
    }

    private function tanggal($nilai): ?Carbon
    {
        if ($this->kosong($nilai)) {
            return null;
        }
        if (is_numeric($nilai)) {
            return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $nilai))->startOfDay();
        }

        foreach (['d/m/Y', 'd-m-Y', 'd.m.Y', 'Y-m-d', 'd/m/y'] as $format) {
            try {
                $tanggal = Carbon::createFromFormat('!' . $format, trim((string) $nilai));
                if ($tanggal && $tanggal->format($format) === trim((string) $nilai)) {
                    return $tanggal;
                }
            } catch (\Throwable) {
            }
        }

        return null;
    }

    // Angka dari sel Excel, atau teks gaya Indonesia (1.250.000,50 / Rp 1.250.000)
    private function angka($nilai): ?float
    {
        if ($this->kosong($nilai)) {
            return null;
        }
        if (is_int($nilai) || is_float($nilai)) {
            return (float) $nilai;
        }

        $teks = preg_replace('/[^0-9,.\-]/', '', (string) $nilai);
        if (str_contains($teks, ',') && str_contains($teks, '.')) {
            $teks = strrpos($teks, ',') > strrpos($teks, '.')
                ? str_replace(['.', ','], ['', '.'], $teks)   // 1.250.000,50
                : str_replace(',', '', $teks);                // 1,250,000.50
        } elseif (preg_match('/^-?\d{1,3}([.,]\d{3})+$/', $teks)) {
            $teks = str_replace(['.', ','], '', $teks);       // 1.250.000 / 1,250,000
        } else {
            $teks = str_replace(',', '.', $teks);
        }

        return is_numeric($teks) ? (float) $teks : null;
    }
}
