<?php

namespace App\Exports;

use App\Models\StoItem;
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

class StoItemsSummaryExport implements FromCollection, WithHeadings, WithMapping, WithStyles, ShouldAutoSize, WithTitle
{
    protected $eventId;
    protected $filters;

    public function __construct($eventId = null, $filters = [])
    {
        $this->eventId = $eventId;
        $this->filters = $filters;
    }

    /**
     * @return \Illuminate\Support\Collection
     */
    public function collection()
    {
        $query = StoItem::with(['barang', 'scannedByUser', 'stoEvent'])
            ->hasDiscrepancy(); // Hanya yang ada selisih

        // Filter berdasarkan event_id
        if ($this->eventId) {
            $query->where('sto_event_id', $this->eventId);
        } else {
            $activeEventIds = StoEvent::where('status', 'active')->pluck('id')->toArray();
            $query->whereIn('sto_event_id', $activeEventIds);
        }

        // Filter tambahan berdasarkan status
        if (isset($this->filters['status']) && $this->filters['status'] !== '') {
            $query->where('status', $this->filters['status']);
        }

        return $query->orderBy('selisih', 'desc')->get();
    }

    /**
     * @return array
     */
    public function headings(): array
    {
        return [
            'No',
            'Event',
            'Kode Barang',
            'Nama Barang',
            'Stok Sistem',
            'Stok Aktual',
            'Selisih',
            'Status Discrepancy',
            'Catatan',
            'Scanned By',
            'Waktu Scan',
        ];
    }

    /**
     * @param mixed $row
     * @return array
     */
    public function map($row): array
    {
        static $counter = 1;
        
        return [
            $counter++,
            $row->stoEvent->nama_event ?? '-',
            $row->barang->kode ?? '-',
            $row->barang->nama_barang ?? '-',
            $row->stok_sistem,
            $row->stok_aktual,
            $row->selisih,
            $row->discrepancy_status,
            $row->catatan ?? '-',
            $row->scannedByUser->name ?? 'Unknown',
            $row->waktu_scan ? $row->waktu_scan->format('Y-m-d H:i:s') : '-',
        ];
    }

    /**
     * @param Worksheet $sheet
     * @return array
     */
    public function styles(Worksheet $sheet)
    {
        $highestRow = $sheet->getHighestRow();
        
        return [
            // Style untuk header
            1 => [
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => 'FFFFFF'],
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'DC3545'], // Red untuk summary
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ],
            // Style untuk seluruh tabel
            'A1:K' . $highestRow => [
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => '000000'],
                    ],
                ],
            ],
            // Highlight untuk selisih negatif (lebih) - hijau
            'G2:G' . $highestRow => [
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'D4EDDA'],
                ],
            ],
        ];
    }

    /**
     * @return string
     */
    public function title(): string
    {
        $eventName = 'All Events';
        if ($this->eventId) {
            $event = StoEvent::find($this->eventId);
            $eventName = $event ? $event->nama_event : 'Unknown Event';
        }
        
        return 'STO Summary - ' . $eventName;
    }
}