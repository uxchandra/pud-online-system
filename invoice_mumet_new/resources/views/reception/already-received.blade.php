<!DOCTYPE html>
<html>
<head>
    <title>Bukti Terima (Reprint) - {{ $ticket->ticket_number }}</title>
    <meta charset="utf-8">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');

        @page {
            size: 80mm auto;
            margin: 0;
        }

        @media print {
            body { margin: 0; padding: 0; }
            .no-print { display: none !important; }
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        body {
            font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
            width: 80mm;
            margin: 0 auto;
            font-size: 11px;
            line-height: 1.5;
            color: #111;
            background: #fff;
        }

        /* ── Wrapper ── */
        .receipt {
            padding: 6mm 5mm 4mm;
        }

        /* ── Header ── */
        .header {
            text-align: center;
            padding-bottom: 10px;
            border-bottom: 2px solid #111;
            margin-bottom: 10px;
        }

        .company-name {
            font-size: 22px;
            font-weight: 800;
            letter-spacing: 1.5px;
            color: #111;
            line-height: 1.1;
        }

        .company-tagline {
            font-size: 9.5px;
            color: #555;
            margin-top: 2px;
            letter-spacing: .3px;
        }

        .doc-title {
            font-size: 12px;
            font-weight: 700;
            margin-top: 8px;
            letter-spacing: .8px;
            text-transform: uppercase;
            background: #111;
            color: #fff;
            padding: 4px 0;
        }

        /* ── Reprint badge ── */
        .reprint-badge {
            font-size: 9px;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
            color: #555;
            border: 1px solid #999;
            display: inline-block;
            padding: 2px 8px;
            margin-top: 6px;
        }

        /* ── Receipt number ── */
        .receipt-num {
            text-align: center;
            margin: 10px 0;
            font-size: 12.5px;
            font-weight: 700;
            letter-spacing: 1px;
            border: 1.5px dashed #888;
            padding: 5px;
        }
        .receipt-num span {
            font-size: 9px;
            font-weight: 500;
            display: block;
            color: #666;
            letter-spacing: .5px;
            margin-bottom: 2px;
            text-transform: uppercase;
        }

        /* ── Dividers ── */
        .divider { border: none; border-top: 1px dashed #aaa; margin: 8px 0; }
        .divider-solid { border: none; border-top: 1.5px solid #111; margin: 10px 0; }

        /* ── Info rows ── */
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin: 6px 0;
        }
        .info-table td {
            padding: 2.5px 0;
            vertical-align: top;
            line-height: 1.4;
            font-size: 11px;
        }
        .info-table td:first-child {
            width: 42%;
            font-weight: 600;
            color: #444;
        }
        .info-table td:last-child {
            font-weight: 500;
            color: #111;
            text-align: right;
        }

        /* ── Section label ── */
        .section-label {
            font-size: 9px;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
            color: #666;
            text-align: center;
            margin: 8px 0 4px;
        }

        /* ── Invoice list ── */
        .inv-row {
            padding: 5px 0;
            border-bottom: 1px dashed #ccc;
        }
        .inv-row:last-child { border-bottom: none; }

        .inv-num {
            font-size: 11px;
            font-weight: 700;
            color: #111;
        }
        .inv-num .idx {
            font-weight: 500;
            color: #666;
            margin-right: 3px;
        }
        .inv-detail {
            font-size: 9.5px;
            color: #555;
            margin-top: 1px;
        }

        /* ── Note box ── */
        .note-box {
            border: 1px solid #ccc;
            border-left: 3px solid #555;
            padding: 7px 8px;
            font-size: 9.5px;
            line-height: 1.6;
            color: #333;
            margin: 8px 0;
            background: #fafafa;
        }
        .note-box .note-title {
            font-weight: 700;
            font-size: 10px;
            margin-bottom: 4px;
            color: #111;
            text-transform: uppercase;
            letter-spacing: .5px;
        }
        .note-box ul {
            padding-left: 12px;
            margin: 0;
        }
        .note-box li { margin-bottom: 2px; }

        /* ── Status badge ── */
        .status-badge {
            display: inline-block;
            background: #f0fdf4;
            border: 1.5px solid #4ade80;
            color: #15803d;
            font-size: 10px;
            font-weight: 700;
            padding: 3px 10px;
            letter-spacing: .5px;
            border-radius: 2px;
        }

        /* ── Footer ── */
        .footer {
            text-align: center;
            padding-top: 8px;
            border-top: 2px solid #111;
            margin-top: 10px;
            font-size: 9.5px;
            color: #555;
            line-height: 1.7;
        }
        .footer .thank-you {
            font-size: 13px;
            font-weight: 800;
            color: #111;
            letter-spacing: 1px;
            display: block;
            margin-bottom: 3px;
        }

        /* ── Cut mark ── */
        .cut-mark {
            height: 18mm;
        }

        /* ── Redirect overlay ── */
        .redirect-overlay {
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,.75);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 9999;
        }
        .redirect-card {
            background: #fff;
            padding: 32px 28px;
            border-radius: 12px;
            text-align: center;
            max-width: 380px;
            width: 90%;
            box-shadow: 0 8px 32px rgba(0,0,0,.2);
        }
        .redirect-card h2 {
            font-size: 20px;
            font-weight: 700;
            margin: 14px 0 8px;
        }
        .redirect-card p { color: #666; font-size: 14px; margin-bottom: 18px; }
        .progress-track {
            width: 100%; height: 4px;
            background: #e5e7eb;
            border-radius: 4px;
            overflow: hidden;
        }
        .progress-fill {
            height: 100%;
            background: #16a34a;
            width: 0%;
            transition: width .1s linear;
        }
        @media print {
            .redirect-overlay { display: none !important; }
        }
    </style>
</head>
<body>
<div class="receipt">

    <!-- Header -->
    <div class="header">
        <div class="company-name">PT. STEP</div>
        <div class="company-tagline">STEP Invoice Management System</div>
        <div class="doc-title">Bukti Terima Invoice</div>
        <div><span class="reprint-badge">&#8635; Cetak Ulang / Reprint</span></div>
    </div>

    <!-- Receipt Number -->
    <div class="receipt-num">
        <span>Nomor Bukti Terima</span>
        {{ $ticket->ticket_number }}
    </div>

    <!-- Status -->
    <div style="text-align:center; margin: 6px 0;">
        <span class="status-badge">&#10003; DITERIMA</span>
    </div>

    <div class="divider"></div>

    <!-- Tanggal & Perusahaan -->
    <table class="info-table">
        <tr>
            <td>Tanggal</td>
            <td>{{ $ticket->received_at->format('d/m/Y') }}</td>
        </tr>
        <tr>
            <td>Jam</td>
            <td>{{ $ticket->received_at->format('H:i:s') }}</td>
        </tr>
        <tr>
            <td>Perusahaan</td>
            <td>{{ $ticket->company->name }}</td>
        </tr>
    </table>

    <div class="divider-solid"></div>

    <!-- Daftar Invoice -->
    <div class="section-label">Daftar Invoice</div>

    @foreach($ticket->invoices as $index => $invoice)
    <div class="inv-row">
        <div class="inv-num">
            <span class="idx">{{ $index + 1 }}.</span>{{ $invoice->invoice_number }}
        </div>
        <div class="inv-detail">
            FP: {{ $invoice->tax_invoice_number ?? '-' }}
            &nbsp;&middot;&nbsp;
            {{ $invoice->invoice_date->format('d/m/Y') }}
            &nbsp;&middot;&nbsp;
            {{ $invoice->currency }}
        </div>
    </div>
    @endforeach

    <!-- Catatan -->
    <div class="note-box">
        <div class="note-title">Catatan Penting</div>
        <ul>
            <li>Pastikan kelengkapan dokumen sesuai checklist</li>
            <li>Dokumen tidak lengkap berpotensi menunda pembayaran</li>
            <li>Ketidaklengkapan dokumen menjadi tanggung jawab Supplier</li>
        </ul>
    </div>

    <!-- Footer -->
    <div class="footer">
        <span class="thank-you">TERIMA KASIH</span>
        Dicetak Ulang: {{ now()->format('d/m/Y H:i:s') }}<br>
        Dokumen sah tanpa tanda tangan basah<br>
        <em>Purchasing PT STEP</em>
    </div>

</div>

<!-- Cut space -->
<div class="cut-mark"></div>

<!-- Redirect Overlay -->
<div class="redirect-overlay no-print" id="redirectOverlay" style="display:none;">
    <div class="redirect-card">
        <svg width="52" height="52" fill="none" stroke="#16a34a" viewBox="0 0 24 24" style="margin: 0 auto;">
            <circle cx="12" cy="12" r="10" stroke-width="1.5" opacity=".3"/>
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4"/>
        </svg>
        <h2>Print Selesai!</h2>
        <p>Mengalihkan ke menu reception&hellip;</p>
        <div class="progress-track">
            <div class="progress-fill" id="progressBar"></div>
        </div>
    </div>
</div>

<script>
    let printExecuted = false;

    window.onbeforeprint = function() { printExecuted = true; };

    window.onafterprint = function() {
        if (!printExecuted) return;
        document.getElementById('redirectOverlay').style.display = 'flex';
        let pct = 0;
        const bar = document.getElementById('progressBar');
        const t = setInterval(function() {
            pct += 2;
            bar.style.width = pct + '%';
            if (pct >= 100) clearInterval(t);
        }, 60);
        setTimeout(function() {
            window.location.href = "{{ route('reception.index') }}";
        }, 3000);
    };

    window.onload = function() {
        setTimeout(function() {
            window.print();
            setTimeout(function() {
                if (!document.getElementById('redirectOverlay').style.display ||
                    document.getElementById('redirectOverlay').style.display === 'none') {
                    window.location.href = "{{ route('reception.index') }}";
                }
            }, 5000);
        }, 300);
    };
</script>
</body>
</html>
