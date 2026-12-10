<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Tiket {{ $ticket->ticket_number }}</title>
    <style>
        /* dompdf fails to apply @page margin when a `* { margin: 0 }` rule
           is present anywhere in the stylesheet, so the reset is scoped to
           actual tags instead of the universal selector. */
        * { box-sizing: border-box; }
        body, div, hr, ol, li, table, thead, tbody, tfoot, tr, th, td, span, a, button, strong, img {
            margin: 0; padding: 0;
        }

        @page { margin: 1.2cm 1.4cm; size: A4; }

        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            font-size: 12px;
            color: #1a1a1a;
            background: #f5f5f5;
            padding: 24px;
        }

        /* ── Screen wrapper ── */
        .page {
            background: #fff;
            max-width: 820px;
            margin: 0 auto;
            padding: 32px 36px 28px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
        }

        /* ── Print toolbar (hidden when printing) ── */
        .toolbar {
            max-width: 820px;
            margin: 0 auto 16px;
        }
        .btn-print {
            display: inline-block;
            padding: 9px 20px;
            background: #1a1a1a; color: #fff;
            border: none; border-radius: 6px;
            font-family: inherit; font-size: 13px; font-weight: 600;
            cursor: pointer;
        }
        .btn-print:hover { background: #000; }
        .btn-back {
            display: inline-block;
            padding: 9px 20px;
            margin-left: 10px;
            background: #fff; color: #374151;
            border: 1.5px solid #d1d5db; border-radius: 6px;
            font-family: inherit; font-size: 13px; font-weight: 500;
            text-decoration: none;
        }
        .btn-back:hover { background: #f9fafb; }

        /* ── Header ── */
        .doc-header {
            padding-bottom: 16px;
            border-bottom: 2.5px solid #000;
            margin-bottom: 18px;
        }
        .doc-header-table { width: 100%; border-collapse: collapse; }
        .doc-header-table td { vertical-align: bottom; }
        .doc-title {
            font-size: 18px;
            font-weight: 700;
            color: #000;
            letter-spacing: .3px;
            text-transform: uppercase;
        }
        .doc-subtitle {
            font-size: 11px;
            color: #6b7280;
            margin-top: 3px;
        }
        .doc-ticket-num {
            display: inline-block;
            margin-top: 8px;
            padding: 4px 12px;
            background: #fff;
            color: #000;
            border: 1.5px solid #000;
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 1px;
            border-radius: 4px;
        }
        .doc-header-logo { text-align: right; width: 150px; }
        .doc-header-logo img {
            height: 40px;
            width: auto;
        }
        .doc-header-logo .company-name {
            font-size: 11px;
            color: #6b7280;
            text-align: right;
            margin-top: 4px;
        }

        /* ── Two-column body (info + QR) ── */
        .body-cols-table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        .body-cols-table td { vertical-align: top; }
        .body-left { padding-right: 24px; }
        .body-right { width: 150px; text-align: center; }

        /* ── Info rows ── */
        .section-title {
            font-size: 10px;
            font-weight: 700;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: .8px;
            margin-bottom: 8px;
        }
        .info-table { width: 100%; border-collapse: collapse; }
        .info-table td { padding: 4px 0; vertical-align: top; line-height: 1.5; }
        .info-table td:first-child {
            width: 130px;
            font-weight: 600;
            color: #374151;
            padding-right: 8px;
        }
        .info-table td:last-child { color: #1a1a1a; }

        /* ── QR block ── */
        .qr-wrap {
            padding: 10px;
            border: 1.5px solid #e5e7eb;
            border-radius: 6px;
            display: inline-block;
        }
        .qr-wrap img { display: block; }
        .qr-label {
            font-size: 9px;
            font-weight: 700;
            letter-spacing: 1px;
            color: #1a1a1a;
            margin-top: 8px;
            word-break: break-all;
        }
        .qr-hint { font-size: 9px; color: #9ca3af; margin-top: 4px; line-height: 1.4; }

        /* ── Divider ── */
        .divider { border: none; border-top: 1px solid #e5e7eb; margin: 14px 0; }

        /* ── Checklist ── */
        .checklist-table { width: 100%; border-collapse: collapse; }
        .checklist-table td { width: 25%; padding: 0 4px; }
        .checklist-table td:first-child { padding-left: 0; }
        .checklist-table td:last-child { padding-right: 0; }
        .checklist-item {
            padding: 7px 10px;
            border-radius: 5px;
            font-size: 11px;
            font-weight: 500;
        }
        .checklist-item.ok  { background: #fff; border: 1.5px solid #1a1a1a; color: #1a1a1a; }
        .checklist-item.nok { background: #f9fafb; border: 1.5px dashed #9ca3af; color: #9ca3af; }
        .checklist-icon { font-weight: 700; margin-right: 4px; }

        .doc-notes {
            margin-top: 8px;
            padding: 7px 10px;
            background: #f9fafb;
            border-left: 3px solid #1a1a1a;
            font-size: 11px;
            border-radius: 0 4px 4px 0;
            color: #374151;
        }

        /* ── Invoice table ── */
        .inv-table { width: 100%; border-collapse: collapse; margin-top: 4px; }
        .inv-table thead tr th {
            background: #fff;
            color: #000;
            border-bottom: 2px solid #000;
            padding: 8px 10px;
            text-align: left;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .5px;
        }
        .inv-table tbody tr td {
            padding: 7px 10px;
            font-size: 11.5px;
            border-bottom: 1px solid #f3f4f6;
            color: #1a1a1a;
        }
        .inv-table tbody tr:nth-child(even) td { background: #f9fafb; }
        .inv-table tbody tr:last-child td { border-bottom: none; }
        .inv-table tfoot tr td {
            padding: 8px 10px;
            font-size: 11px;
            font-weight: 700;
            background: #f3f4f6;
            border-top: 1.5px solid #d1d5db;
            color: #374151;
            text-align: center;
        }
        .text-center { text-align: center; }

        /* ── Petunjuk + footer ── */
        .footer-row-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 16px;
            padding-top: 14px;
            border-top: 1px dashed #d1d5db;
        }
        .petunjuk { vertical-align: top; padding-right: 24px; }
        .petunjuk .section-title { margin-bottom: 6px; }
        .petunjuk ol {
            padding-left: 16px;
            color: #374151;
            line-height: 1.8;
            font-size: 11px;
        }
        .print-meta {
            width: 180px;
            vertical-align: bottom;
            text-align: right;
            font-size: 10px;
            color: #9ca3af;
            line-height: 1.7;
        }
        .print-meta strong { color: #374151; }

        @if($forPdf ?? false)
            /* ── PDF overrides (dompdf can't parse @page correctly when an
               @media block is present anywhere in the stylesheet, so these
               are applied unconditionally instead of via @media print) ── */
            body  { background: #fff; padding: 0; font-size: 11px; }
            .page { border: none; border-radius: 0; padding: 0; max-width: 100%; }
            .footer-row-table { margin-top: 12px; padding-top: 12px; }
        @else
            /* ── Print overrides (real browser Ctrl+P) ── */
            @media print {
                body  { background: #fff !important; padding: 0; font-size: 11px; }
                .page { border: none !important; border-radius: 0; padding: 0; max-width: 100%; }
                .toolbar { display: none !important; }
                .footer-row-table { margin-top: 12px; padding-top: 12px; }
            }
        @endif
    </style>
</head>
<body>

    @unless($forPdf ?? false)
    <!-- Print toolbar -->
    <div class="toolbar no-print">
        <button class="btn-print" onclick="window.print()">Print Tiket</button>
        <a href="{{ route('tickets.index') }}" class="btn-back">Kembali</a>
    </div>
    @endunless

    <div class="page">

        <!-- ── Header ── -->
        <div class="doc-header">
            <table class="doc-header-table">
                <tr>
                    <td>
                        <div class="doc-title">Tiket Pengiriman Invoice</div>
                        <div class="doc-subtitle">Dokumen resmi pengiriman invoice kepada PT STEP</div>
                        <div class="doc-ticket-num">{{ $ticket->ticket_number }}</div>
                    </td>
                    <td class="doc-header-logo">
                        @php
                            $logoSrc = ($forPdf ?? false) ? public_path('images/logo.png') : asset('images/logo.png');
                        @endphp
                        <img src="{{ $logoSrc }}" alt="STEP">
                        <div class="company-name">STEP Invoice System</div>
                    </td>
                </tr>
            </table>
        </div>

        <!-- ── Info + QR ── -->
        <table class="body-cols-table">
            <tr>
                <td class="body-left">
                    <div class="section-title">Informasi Tiket</div>
                    <table class="info-table">
                        <tr>
                            <td>Perusahaan</td>
                            <td><strong>{{ $ticket->company->name }}</strong></td>
                        </tr>
                        @if($ticket->company->description)
                        <tr>
                            <td>Jenis Usaha</td>
                            <td>{{ $ticket->company->description }}</td>
                        </tr>
                        @endif
                        <tr>
                            <td>Tanggal Dibuat</td>
                            <td>{{ $ticket->created_at->format('d/m/Y H:i') }}</td>
                        </tr>
                        <tr>
                            <td>Rencana Kirim</td>
                            <td><strong>{{ $ticket->planned_delivery_date->format('d/m/Y') }}</strong></td>
                        </tr>
                    </table>
                </td>

                <td class="body-right">
                    <div class="section-title" style="text-align:center;">Scan QR</div>
                    <div class="qr-wrap">
                        @php
                            $qrSvg = class_exists('SimpleSoftwareIO\QrCode\Facades\QrCode')
                                ? \QrCode::size(240)->generate($ticket->ticket_number)
                                : null;
                        @endphp
                        @if($qrSvg)
                            <img src="data:image/svg+xml;base64,{{ base64_encode($qrSvg) }}" width="120" height="120" alt="QR Code">
                        @else
                            <div style="width:120px;height:120px;background:#f3f4f6;text-align:center;padding-top:45px;border-radius:4px;">
                                <span style="font-size:11px;color:#9ca3af;">QR Code<br>{{ $ticket->ticket_number }}</span>
                            </div>
                        @endif
                    </div>
                    <div class="qr-label">{{ $ticket->ticket_number }}</div>
                    <div class="qr-hint">Scan saat menyerahkan dokumen</div>
                </td>
            </tr>
        </table>

        <hr class="divider">

        <!-- ── Checklist Dokumen ── -->
        <div class="section-title">Kelengkapan Dokumen</div>
        <table class="checklist-table">
            <tr>
                <td>
                    <div class="checklist-item {{ $ticket->has_invoice ? 'ok' : 'nok' }}">
                        <span class="checklist-icon">{{ $ticket->has_invoice ? 'v' : 'x' }}</span>Invoice
                    </div>
                </td>
                <td>
                    <div class="checklist-item {{ $ticket->has_faktur_pajak ? 'ok' : 'nok' }}">
                        <span class="checklist-icon">{{ $ticket->has_faktur_pajak ? 'v' : 'x' }}</span>Faktur Pajak
                    </div>
                </td>
                <td>
                    <div class="checklist-item {{ $ticket->has_surat_jalan ? 'ok' : 'nok' }}">
                        <span class="checklist-icon">{{ $ticket->has_surat_jalan ? 'v' : 'x' }}</span>Surat Jalan
                    </div>
                </td>
                <td>
                    <div class="checklist-item {{ $ticket->has_po ? 'ok' : 'nok' }}">
                        <span class="checklist-icon">{{ $ticket->has_po ? 'v' : 'x' }}</span>PO
                    </div>
                </td>
            </tr>
        </table>

        @if($ticket->document_notes)
        <div class="doc-notes">
            <strong>Catatan Dokumen:</strong> {{ $ticket->document_notes }}
        </div>
        @endif

        <hr class="divider">

        <!-- ── Daftar Invoice ── -->
        <div class="section-title">Daftar Invoice</div>
        <table class="inv-table">
            <thead>
                <tr>
                    <th class="text-center" style="width:36px;">No</th>
                    <th>No Invoice</th>
                    <th>No Seri Faktur Pajak</th>
                    <th>Amount</th>
                </tr>
            </thead>
            <tbody>
                @foreach($ticket->invoices as $i => $invoice)
                <tr>
                    <td class="text-center">{{ $i + 1 }}</td>
                    <td><strong>{{ $invoice->invoice_number }}</strong></td>
                    <td>{{ $invoice->tax_invoice_number ?? '-' }}</td>
                    <td>Rp {{ number_format($invoice->grand_total, 0, ',', '.') }}</td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="4">Total: {{ $ticket->invoice_count }} Invoice</td>
                </tr>
            </tfoot>
        </table>

        <!-- ── Footer row: Petunjuk + Meta ── -->
        <table class="footer-row-table">
            <tr>
                <td class="petunjuk">
                    <div class="section-title">Petunjuk Penggunaan</div>
                    <ol>
                        <li>Bawa tiket ini saat mengirim invoice ke PT STEP</li>
                        <li>Scan QR Code atau masukkan nomor tiket di sistem penerimaan</li>
                        <li>Tunggu bukti terima invoice dicetak secara otomatis</li>
                        <li>Masukkan invoice pada meja yang disediakan</li>
                        <li>Simpan bukti terima sebagai arsip</li>
                    </ol>
                </td>
                <td class="print-meta">
                    <div>Dicetak pada</div>
                    <div><strong>{{ now()->format('d/m/Y H:i:s') }}</strong></div>
                    <div style="margin-top:6px;">Dokumen ini sah</div>
                    <div>tanpa tanda tangan</div>
                </td>
            </tr>
        </table>

    </div>

    @unless($forPdf ?? false)
    <script>
        // Buka langsung dialog cetak tanpa perlu klik tombol dulu.
        window.addEventListener('load', function () {
            window.print();
        });
    </script>
    @endunless
</body>
</html>
