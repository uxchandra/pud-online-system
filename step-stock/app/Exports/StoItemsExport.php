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

class StoItemsExport implements FromCollection, WithHeadings, WithMapping, WithStyles, ShouldAutoSize, WithTitle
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
        $query = StoItem::with(['barang', 'scannedByUser', 'stoEvent']);

        // Filter berdasarkan event_id
        if ($this->eventId) {
            $query->where('sto_event_id', $this->eventId);
        } else {
            // Jika tidak ada filter event, ambil hanya dari event dengan status active
            $activeEventIds = StoEvent::where('status', 'active')->pluck('id')->toArray();
            $query->whereIn('sto_event_id', $activeEventIds);
        }

        // Filter tambahan berdasarkan status
        if (isset($this->filters['status']) && $this->filters['status'] !== '') {
            $query->where('status', $this->filters['status']);
        }

        // Filter berdasarkan discrepancy
        if (isset($this->filters['discrepancy']) && $this->filters['discrepancy'] !== '') {
            switch ($this->filters['discrepancy']) {
                case 'sesuai':
                    $query->where('selisih', 0);
                    break;
                case 'kurang':
                    $query->where('selisih', '<', 0);
                    break;
                case 'lebih':
                    $query->where('selisih', '>', 0);
                    break;
            }
        }

        return $query->orderBy('created_at', 'desc')->get();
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
            'Stok Aktual',
            'Stok Sistem',
            'Selisih',
            'Status Selisih',
            'Catatan',
            'Waktu Scan',
            'Scanned By',
            'Status',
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
            $row->stok_aktual,
            $row->stok_sistem,
            $row->selisih,
            $row->discrepancy_status, // Menggunakan accessor dari model
            $row->catatan ?? '-',
            $row->waktu_scan ? $row->waktu_scan->format('Y-m-d H:i:s') : '-',
            $row->scannedByUser->name ?? 'Unknown',
            ucfirst($row->status),
        ];
    }

    /**
     * @param Worksheet $sheet
     * @return array
     */
    public function styles(Worksheet $sheet)
    {
        return [
            // Style untuk header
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
            // Style untuk seluruh tabel
            'A1:L' . ($sheet->getHighestRow()) => [
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => '000000'],
                    ],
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
        
        return 'STO Items - ' . $eventName;
    }
}