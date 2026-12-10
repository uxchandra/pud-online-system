<?php

namespace App\Mail;

use App\Models\PoWarehouse;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

/**
 * Pemberitahuan ke supplier bahwa ada PO baru (PO warehouse bertanda tangan sudah diupload),
 * dengan dokumen PO bertanda tangan sebagai lampiran.
 */
class PoWarehouseTerkirimMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public PoWarehouse $po)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'PO No. ' . $this->po->nomor_po . ' - PT. Sari Takagi Elok Produk',
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.po-warehouse-terkirim',
            with: [
                'po'   => $this->po,
                'link' => route('po-release.index'),
            ],
        );
    }

    public function attachments(): array
    {
        if (! $this->po->file_signed || ! Storage::disk('local')->exists($this->po->file_signed)) {
            return [];
        }

        $ekstensi = pathinfo($this->po->file_signed, PATHINFO_EXTENSION);

        return [
            Attachment::fromStorageDisk('local', $this->po->file_signed)
                ->as('PO ' . str_replace('/', '-', $this->po->nomor_po) . '.' . $ekstensi),
        ];
    }
}
