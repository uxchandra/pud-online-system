<?php

namespace App\Mail;

use App\Models\PurchaseOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Pemberitahuan ke supplier bahwa ada PO baru (PO bertanda tangan sudah diupload).
 * Isinya hanya pemberitahuan + link; PO dilihat lewat sistem, tidak dilampirkan.
 */
class PoTerkirimMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public PurchaseOrder $purchaseOrder)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'PO No. ' . $this->purchaseOrder->nomor_po . ' - PT. Sari Takagi Elok Produk',
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.po-terkirim',
            with: [
                'po' => $this->purchaseOrder,
                'link' => route('purchase-order.index', ['search' => $this->purchaseOrder->nomor_po]),
            ],
        );
    }
}
