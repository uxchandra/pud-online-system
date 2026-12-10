<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\{FromArray, WithTitle, WithStyles, WithColumnWidths};
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class TicketInvoicesTemplateGuideSheet implements FromArray, WithTitle, WithStyles, WithColumnWidths
{
    public function array(): array
    {
        return [
            ['Petunjuk Pengisian'],
            [],
            ['Kolom', 'Keterangan', 'Contoh'],
            ['No PO', 'Wajib. Harus sudah ada di PO List. Lebih dari satu PO pisahkan dengan koma. PO yang sama boleh dipakai di beberapa baris', 'PO-001, PO-002'],
            ['No Invoice', 'Wajib. Nomor invoice', 'INV-001'],
            ['Tgl Invoice', 'Wajib. Format dd/mm/yyyy', '14/10/2026'],
            ['No Faktur', 'Wajib. Nomor faktur pajak', '010.000-26.00000001'],
            ['Tgl Faktur', 'Wajib. Format dd/mm/yyyy', '14/10/2026'],
            ['Amount (Sebelum Pajak)', 'Wajib. Angka saja tanpa Rp', '1000000'],
            ['PPN', 'Wajib. Isi 0 jika tidak ada', '110000'],
            ['PPH', 'Wajib. Isi 0 jika tidak ada', '20000'],
            ['Subtotal', 'Otomatis: Amount + PPN - PPH', '1090000'],
            [],
            ['Catatan:'],
            ['- Isi data mulai baris ke-2 pada sheet "Data Invoice", satu baris = satu invoice.'],
            ['- Jangan ubah urutan kolom maupun baris judul.'],
            ['- Baris dengan No PO yang belum ada di PO List (atau sudah closed) akan dilewati, baris lain tetap diimport.'],
            ['- Setelah import, periksa PO yang terpilih lalu upload file invoice & faktur pajak di setiap kartu invoice.'],
        ];
    }

    public function title(): string
    {
        return 'Petunjuk';
    }

    public function columnWidths(): array
    {
        return ['A' => 26, 'B' => 70, 'C' => 24];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true, 'size' => 14]],
            3 => ['font' => ['bold' => true]],
            14 => ['font' => ['bold' => true]],
        ];
    }
}
