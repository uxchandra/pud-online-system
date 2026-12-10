<?php

namespace App\Imports;

use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\WithCalculatedFormulas;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

/**
 * Membaca file template invoice (lihat TicketInvoicesTemplateExport) menjadi
 * baris siap-isi untuk form Buat Tiket. Kolom dibaca berdasarkan posisi:
 * A No PO, B No Invoice, C Tgl Invoice, D No Faktur, E Tgl Faktur, F Amount, G PPN, H PPH, I Subtotal.
 *
 * Baris yang No PO-nya tidak ada di PO List supplier (atau sudah closed) dilewati dengan
 * keterangan; baris lain tetap diimport. PO yang sama boleh muncul di beberapa baris.
 */
class TicketInvoicesImport implements WithCalculatedFormulas
{
    /**
     * @param  array  $sheetRows  baris mentah sheet pertama (termasuk header)
     * @param  iterable  $purchaseOrders  semua PO milik supplier (id, po_number, status), termasuk yang closed
     * @return array{rows: array, errors: array}
     */
    public static function parse(array $sheetRows, iterable $purchaseOrders): array
    {
        $rows = [];
        $errors = [];

        // Template lama (tanpa kolom No PO) -> kolomnya bergeser, jangan dibaca diam-diam.
        if (self::normalizePo($sheetRows[0][0] ?? '') !== 'NO PO') {
            return ['rows' => [], 'errors' => ['Format file tidak sesuai template terbaru (kolom pertama harus "No PO"). Silakan download ulang template.']];
        }

        $poByNumber = [];
        foreach ($purchaseOrders as $po) {
            $poByNumber[self::normalizePo($po->po_number)] = $po;
        }

        foreach (array_slice($sheetRows, 1) as $i => $cells) {
            $line = $i + 2;
            $cells = array_pad(array_values($cells), 9, null);

            // Baris kosong (kolom I berisi rumus, jadi cukup cek A-H)
            if (collect(array_slice($cells, 0, 8))->every(fn ($v) => trim((string) $v) === '')) {
                continue;
            }

            $poNumbers = self::splitPoNumbers($cells[0]);
            $invoiceNumber = trim((string) $cells[1]);
            $taxInvoiceNumber = trim((string) $cells[3]);
            $invoiceDate = self::parseDate($cells[2]);
            $fakturDate = self::parseDate($cells[4]);
            $amount = self::parseNumber($cells[5]);
            $ppn = self::parseNumber($cells[6]);
            $pph = self::parseNumber($cells[7]);
            $subtotal = self::parseNumber($cells[8]);

            $rowErrors = [];

            // Cek PO: harus ada di PO List supplier dan belum closed.
            $poIds = [];
            if (! $poNumbers) {
                $rowErrors[] = 'No PO wajib diisi';
            }
            foreach ($poNumbers as $poNumber) {
                $po = $poByNumber[self::normalizePo($poNumber)] ?? null;
                if (! $po) {
                    $rowErrors[] = "No PO {$poNumber} belum ada di PO List";
                } elseif ($po->isClosed()) {
                    $rowErrors[] = "No PO {$poNumber} sudah closed";
                } elseif (! $po->bisaDitagih()) {
                    $rowErrors[] = "No PO {$poNumber} belum dirilis atau sudah dibatalkan";
                } else {
                    $poIds[] = $po->id;
                }
            }

            if ($invoiceNumber === '') $rowErrors[] = 'No Invoice wajib diisi';
            if ($invoiceDate === null) $rowErrors[] = 'Tgl Invoice kosong/tidak valid';
            if ($taxInvoiceNumber === '') $rowErrors[] = 'No Faktur wajib diisi';
            if ($fakturDate === null) $rowErrors[] = 'Tgl Faktur kosong/tidak valid';
            if ($amount === null || $amount < 0) $rowErrors[] = 'Amount kosong/tidak valid';
            if ($ppn === null || $ppn < 0) $rowErrors[] = 'PPN kosong/tidak valid';
            if ($pph === null || $pph < 0) $rowErrors[] = 'PPH kosong/tidak valid';

            if (empty($rowErrors) && $subtotal !== null && $subtotal !== $amount + $ppn - $pph) {
                $rowErrors[] = 'Subtotal tidak sama dengan Amount + PPN - PPH';
            }

            if ($rowErrors) {
                $errors[] = "Baris {$line}: " . implode(', ', $rowErrors);
                continue;
            }

            $rows[] = [
                'line' => $line,
                'purchase_order_ids' => array_values(array_unique($poIds)),
                'po_numbers' => $poNumbers,
                'invoice_number' => $invoiceNumber,
                'invoice_date' => $invoiceDate,
                'tax_invoice_number' => $taxInvoiceNumber,
                'faktur_pajak_date' => $fakturDate,
                'amount' => $amount,
                'dpp' => $ppn,
                'pph' => $pph,
            ];
        }

        return ['rows' => $rows, 'errors' => $errors];
    }

    /** "PO-1, PO-2" / "PO-1; PO-2" / baris baru -> ['PO-1', 'PO-2'] (duplikat dibuang). */
    private static function splitPoNumbers($value): array
    {
        $parts = preg_split('/[,;\r\n]+/', (string) $value);

        return collect($parts)
            ->map(fn ($p) => trim($p))
            ->filter(fn ($p) => $p !== '')
            ->unique(fn ($p) => self::normalizePo($p))
            ->values()
            ->all();
    }

    /** Pencocokan No PO tidak peka huruf besar/kecil & spasi berlebih. */
    private static function normalizePo($value): string
    {
        return strtoupper(preg_replace('/\s+/', ' ', trim((string) $value)));
    }

    private static function parseDate($value): ?string
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        if (is_numeric($value)) {
            try {
                return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $value))->format('Y-m-d');
            } catch (\Throwable $e) {
                return null;
            }
        }

        $value = trim((string) $value);
        foreach (['d/m/Y', 'd-m-Y', 'Y-m-d', 'd.m.Y'] as $format) {
            try {
                $date = Carbon::createFromFormat('!' . $format, $value);
                if ($date && $date->format($format) === $value) {
                    return $date->format('Y-m-d');
                }
            } catch (\Throwable $e) {
                // coba format berikutnya
            }
        }

        return null;
    }

    private static function parseNumber($value): ?int
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        if (is_int($value) || is_float($value)) {
            return (int) round($value);
        }

        // Format Indonesia, mis. "Rp 1.000.000,50"
        $clean = str_replace(',', '.', preg_replace('/[^\d,\-]/', '', (string) $value));

        return is_numeric($clean) ? (int) round((float) $clean) : null;
    }
}
