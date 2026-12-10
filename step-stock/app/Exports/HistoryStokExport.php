<?php

namespace App\Exports;

use App\Models\StoStockSnapshot;
use App\Models\StoEvent;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

class HistoryStokExport implements FromCollection, WithHeadings, WithMapping, WithStyles, ShouldAutoSize, WithTitle
{
    protected $eventId;
    protected $scanFilter;

    public function __construct($eventId, $scanFilter = 'all')
    {
        $this->eventId = $eventId;
        $this->scanFilter = $scanFilter;
    }

    public function collection()
    {
        $query = StoStockSnapshot::where('sto_event_id', $this->eventId)
            ->orderBy('kode_barang');

        if ($this->scanFilter === 'sto') {
            $query->where('is_scanned', true);
        }
        elseif ($this->scanFilter === 'no_sto') {
            $query->where('is_scanned', false);
        }

        return $query->get();
    }

    public function headings(): array
    {
        return [
            'No',
            'Kode Barang',
            'Nama Barang',
            'Fixed Stock',
            'Reason',
            'Waktu Scan',
            'Status',
        ];
    }

    public function map($row): array
    {
        static $counter = 1;

        $fixedStock = $row->is_scanned ? $row->stok_aktual : $row->stok_sistem;
        $reason = $row->reason ?? '-';
        $waktuScan = $row->waktu_scan ? $row->waktu_scan->format('d/m/Y H:i') : '-';

        return [
            $counter++,
            $row->kode_barang,
            $row->nama_barang,
            $fixedStock,
            $reason,
            $waktuScan,
            'Close',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $lastRow = $sheet->getHighestRow();

        return [
            // Header styling
            1 => [
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => 'FFFFFF'],
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '4472C4'],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ],
            // Border seluruh tabel
            'A1:G' . $lastRow => [
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => '000000'],
                    ],
                ],
            ],
        ];
    }

    public function title(): string
    {
        $event = StoEvent::find($this->eventId);
        $eventName = $event ? $event->nama_event : 'Unknown Event';
        return 'History Stok - ' . $eventName;
    }
}
