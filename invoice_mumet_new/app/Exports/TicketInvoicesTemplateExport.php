<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * Template Excel untuk import invoice di form Buat Tiket.
 * Sheet 1 berisi kolom data, sheet 2 berisi petunjuk pengisian.
 */
class TicketInvoicesTemplateExport implements WithMultipleSheets
{
    public function sheets(): array
    {
        return [
            new TicketInvoicesTemplateDataSheet(),
            new TicketInvoicesTemplateGuideSheet(),
        ];
    }
}
