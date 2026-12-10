<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\{
    FromArray,
    WithHeadings,
    WithTitle,
    WithStyles,
    WithColumnWidths,
    WithEvents
};
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class TicketInvoicesTemplateDataSheet implements FromArray, WithHeadings, WithTitle, WithStyles, WithColumnWidths, WithEvents
{
    /** Jumlah baris yang disiapkan format & rumus subtotalnya. */
    private const PREPARED_ROWS = 100;

    public function array(): array
    {
        return [];
    }

    public function headings(): array
    {
        return [
            'No PO',
            'No Invoice',
            'Tgl Invoice',
            'No Faktur',
            'Tgl Faktur',
            'Amount (Sebelum Pajak)',
            'PPN',
            'PPH',
            'Subtotal',
        ];
    }

    public function title(): string
    {
        return 'Data Invoice';
    }

    public function columnWidths(): array
    {
        return ['A' => 26, 'B' => 22, 'C' => 14, 'D' => 24, 'E' => 14, 'F' => 24, 'G' => 16, 'H' => 16, 'I' => 18];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '364E4C']],
            ],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $last = self::PREPARED_ROWS + 1;

                // No PO, no invoice & no faktur sebagai teks supaya angka nol di depan tidak hilang
                foreach (['A', 'B', 'D'] as $col) {
                    $sheet->getStyle("{$col}2:{$col}{$last}")->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
                }
                $sheet->getStyle("C2:C{$last}")->getNumberFormat()->setFormatCode('dd/mm/yyyy');
                $sheet->getStyle("E2:E{$last}")->getNumberFormat()->setFormatCode('dd/mm/yyyy');
                $sheet->getStyle("F2:I{$last}")->getNumberFormat()->setFormatCode('#,##0');

                // Subtotal = Amount + PPN - PPH (kosong selama barisnya belum diisi)
                for ($row = 2; $row <= $last; $row++) {
                    $sheet->setCellValue("I{$row}", "=IF(COUNTA(A{$row}:H{$row})=0,\"\",F{$row}+G{$row}-H{$row})");
                }
                $sheet->getStyle("I2:I{$last}")->getFill()
                    ->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F3F4F6');

                $sheet->freezePane('A2');
            },
        ];
    }
}
