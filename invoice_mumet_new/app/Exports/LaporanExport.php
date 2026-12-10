<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\{
    FromCollection,
    WithHeadings,
    WithMapping,
    WithColumnFormatting,
    WithColumnWidths,
    WithStyles,
    WithStrictNullComparison
};
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Export menu Laporan. Kolom PPn diambil dari invoices.dpp (kolom itu berisi PPn),
 * Amount = nilai sebelum pajak (Invoice::base_amount).
 */
class LaporanExport implements FromCollection, WithHeadings, WithMapping, WithColumnFormatting, WithColumnWidths, WithStyles, WithStrictNullComparison
{
    private const RUPIAH = '_([$Rp-id-ID]* #,##0_);_([$Rp-id-ID]* (#,##0);_([$Rp-id-ID]* "-"_);_(@_)';

    private int $no = 0;

    public function __construct(protected Collection $invoices)
    {
    }

    public function collection(): Collection
    {
        return $this->invoices;
    }

    public function headings(): array
    {
        return [
            'No',
            'Supplier',
            'No PO',
            'Tanggal Invoice',
            'Tanggal Terima',
            'No Invoice',
            'Tanggal Faktur Pajak',
            'No Faktur Pajak',
            'Amount',
            'PPn',
            'PPh',
            'Total',
        ];
    }

    public function map($invoice): array
    {
        return [
            ++$this->no,
            $invoice->ticket->company->name ?? 'N/A',
            $invoice->purchaseOrders->pluck('po_number')->implode(', ') ?: '-',
            $invoice->invoice_date?->format('d-m-Y') ?? '-',
            $invoice->ticket?->received_at?->format('d-m-Y') ?? '-',
            $invoice->invoice_number ?? '-',
            $invoice->faktur_pajak_date?->format('d-m-Y') ?? '-',
            $invoice->tax_invoice_number ?? '-',
            $invoice->base_amount,
            (float) $invoice->dpp,
            (float) $invoice->pph,
            (float) $invoice->grand_total,
        ];
    }

    public function columnFormats(): array
    {
        return [
            'I' => self::RUPIAH,
            'J' => self::RUPIAH,
            'K' => self::RUPIAH,
            'L' => self::RUPIAH,
        ];
    }

    /**
     * Lebar tetap (bukan auto size) supaya kolom tidak melebar; teks panjang di Supplier & No PO dibungkus.
     */
    public function columnWidths(): array
    {
        return [
            'A' => 5,
            'B' => 28,
            'C' => 20,
            'D' => 12,
            'E' => 12,
            'F' => 18,
            'G' => 12,
            'H' => 20,
            'I' => 16,
            'J' => 15,
            'K' => 15,
            'L' => 16,
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        // No Invoice / No Faktur Pajak bisa berupa angka panjang: paksa teks supaya tidak jadi 8.88E+6 dsb.
        foreach ($this->invoices->values() as $i => $invoice) {
            $row = $i + 2;
            $sheet->setCellValueExplicit("F{$row}", $invoice->invoice_number ?? '-', DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("H{$row}", $invoice->tax_invoice_number ?? '-', DataType::TYPE_STRING);
        }

        $lastRow = $this->invoices->count() + 1;
        $sheet->getStyle("A1:L{$lastRow}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle("B2:C{$lastRow}")->getAlignment()->setWrapText(true);
        $sheet->getStyle("A2:A{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("D2:E{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("G2:G{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        return [
            1 => [
                'font' => ['bold' => true],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'wrapText' => true],
            ],
        ];
    }
}
