<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Surat Jalan - {{ $delivery->nomor_sj }}</title>
    {{-- Format sama dengan surat jalan step-stock (purchase-order/delivery-note-print) --}}
    <style>
        @page { size: A4; margin: 4mm 9mm; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; font-size: 9px; line-height: 1.2; color: #000; }

        .delivery-note { width: 100%; border: 1px solid #000; padding: 6px 8px; page-break-inside: avoid; }
        .header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 4px; border-bottom: 1px solid #000; padding-bottom: 4px; gap: 10px; }
        .left-section { display: flex; align-items: flex-start; flex: 1; }
        .logo-section { width: 60px; margin-right: 10px; }
        .logo-section img { margin-top: 10px; max-width: 100%; object-fit: contain; }
        .company-name { font-size: 12px; margin-bottom: 2px; }
        .company-details { font-size: 10px; line-height: 1.3; }
        .qrcode-container { text-align: center; }
        .qrcode-container svg { display: block; margin: 0 auto; }
        .qrcode-number { font-size: 8px; font-weight: bold; margin-top: 3px; }
        .right-section { text-align: right; font-size: 10px; min-width: 170px; }
        .from-info { margin-top: 10px; }

        .title-section { text-align: center; margin: 4px 0; }
        .title { font-size: 16px; font-weight: bold; letter-spacing: 2px; }
        .doc-number { font-size: 12px; margin-top: 2px; }

        .meta { display: flex; gap: 24px; font-size: 10px; margin: 4px 0; }

        .items-table { width: 100%; border-collapse: collapse; margin: 4px 0; table-layout: fixed; }
        .items-table th, .items-table td { border: 1px solid #000; padding: 3px 2px; text-align: center; font-size: 10px; word-wrap: break-word; }
        .items-table th { background-color: #f0f0f0; font-weight: 400; }
        .items-table td.text-left { text-align: left; padding-left: 4px; }
        .total-row { font-weight: bold; }

        .notes { font-size: 10px; margin-top: 4px; }

        .signature-boxes { display: flex; justify-content: space-between; margin-top: 6px; border-top: 1px solid #000; gap: 10px; }
        .signature-section { padding: 5px; }
        .signature-section.receiver { width: 42%; }
        .signature-section.supplier { width: 56%; }
        .signature-section-title { font-size: 10px; text-align: center; margin-bottom: 5px; padding-bottom: 3px; }
        .signature-items { display: flex; justify-content: space-between; gap: 5px; }
        .signature-box { text-align: center; border: 1px solid #000; padding: 5px 2px; flex: 1; height: 115px; }
        .signature-title { font-size: 9px; font-weight: bold; border-bottom: 1px solid #000; margin-bottom: 10px; line-height: 1.1; }
        .signature-area { height: 60px; border-bottom: 1px solid #000; margin: 5px 0; }

        .cancelled { color: #b91c1c; font-size: 14px; font-weight: bold; text-align: center; border: 2px solid #b91c1c; padding: 4px; margin-bottom: 8px; }

        @media print {
            .no-print { display: none; }
            /* Sisa ruang halaman dibagi rata ke atas, tengah & bawah; min-height hampir setinggi area cetak (289mm) tanpa memunculkan halaman kosong */
            body { display: flex; flex-direction: column; justify-content: space-evenly; gap: 4mm; min-height: 288.5mm; }
            body { -webkit-print-color-adjust: exact; }
            .items-table tr { page-break-inside: avoid; }
        }
    </style>
</head>
<body>
    <div class="no-print" style="text-align: center; margin-bottom: 20px;">
        <button onclick="window.print()" style="padding: 10px 20px; background: #364e4c; color: white; border: none; border-radius: 5px; cursor: pointer;">
            Print Surat Jalan
        </button>
        <button onclick="window.close()" style="padding: 10px 20px; background: #6c757d; color: white; border: none; border-radius: 5px; cursor: pointer; margin-left: 10px;">
            Tutup
        </button>
    </div>

    {{-- Dua salinan surat jalan dalam satu halaman A4 --}}
    @for($salinan = 0; $salinan < 2; $salinan++)
    <div class="delivery-note">
        @if($delivery->status === \App\Models\Delivery::STATUS_CANCELLED)
            <div class="cancelled">DIBATALKAN (CANCELLED)</div>
        @endif

        <div class="header">
            <div class="left-section">
                <div class="logo-section">
                    <img src="{{ asset('images/logo.png') }}" alt="STEP Logo">
                </div>
                <div>
                    <div class="company-name">PT. SARI TAKAGI ELOK PRODUK</div>
                    <div class="company-details">
                        Kawasan Industri Jababeka V<br>
                        Jl. Science Boulevard Blok A 1B<br>
                        Cikarang Industri Estate<br>
                        Bekasi Jawa Barat Indonesia<br>
                        Telp. (021) 8934211-12-14, 8937827, 29569415-16<br>
                        Fax. (021) 8934213
                    </div>
                </div>
            </div>

            <div class="qrcode-container">
                @if($qrSvg)
                    {!! $qrSvg !!}
                @endif
                <div class="qrcode-number">{{ $delivery->nomor_sj }}</div>
            </div>

            <div class="right-section">
                <div>Cikarang, {{ $delivery->tanggal_kirim->translatedFormat('d F Y') }}</div>
                <div class="from-info">
                    From:<br>
                    {{ $delivery->namaSupplier() }}
                </div>
            </div>
        </div>

        <div class="title-section">
            <div class="title">DELIVERY NOTE</div>
            <div class="doc-number">
                Delivery Note No.: {{ $delivery->nomor_sj }} &nbsp; PO No.: {{ $nomorPo ?? $delivery->po->nomor_po }}
            </div>
        </div>

        @if($delivery->driver || $delivery->no_kendaraan)
            <div class="meta">
                @if($delivery->driver)<div>Driver: {{ $delivery->driver }}</div>@endif
                @if($delivery->no_kendaraan)<div>No. Kendaraan: {{ strtoupper($delivery->no_kendaraan) }}</div>@endif
            </div>
        @endif

        <table class="items-table">
            <thead>
                <tr>
                    <th style="width: 6%;">No</th>
                    <th style="width: 44%;">Nama Barang<br>(Part Name)</th>
                    <th style="width: 22%;">Kode Part<br>(Part No.)</th>
                    <th style="width: 14%;">Satuan<br>(Unit)</th>
                    <th style="width: 14%;">Qty</th>
                </tr>
            </thead>
            <tbody>
                @foreach($delivery->items as $index => $item)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td class="text-left">{{ $item->nama_barang }}</td>
                        <td>{{ $item->kode_barang }}</td>
                        <td>{{ $item->satuan }}</td>
                        <td>{{ number_format($item->qty_kirim, fmod((float) $item->qty_kirim, 1) ? 2 : 0) }}</td>
                    </tr>
                @endforeach
                @for($i = $delivery->items->count(); $i < 7; $i++)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td class="text-left">&nbsp;</td>
                        <td></td>
                        <td></td>
                        <td></td>
                    </tr>
                @endfor
                <tr class="total-row">
                    <td colspan="4">TOTAL</td>
                    <td>{{ number_format($delivery->items->sum('qty_kirim'), fmod((float) $delivery->items->sum('qty_kirim'), 1) ? 2 : 0) }}</td>
                </tr>
            </tbody>
        </table>

        @if($delivery->catatan)
            <div class="notes">Catatan: {{ $delivery->catatan }}</div>
        @endif

        <div class="signature-boxes">
            <div class="signature-section receiver">
                <div class="signature-section-title">Penerima (Receiver)</div>
                <div class="signature-items">
                    <div class="signature-box">
                        <div class="signature-title">Diterima<br>(Received)</div>
                        <div class="signature-area"></div>
                    </div>
                    <div class="signature-box">
                        <div class="signature-title">Disetujui<br>(Approved)</div>
                        <div class="signature-area"></div>
                    </div>
                </div>
            </div>

            <div class="signature-section supplier">
                <div class="signature-section-title">{{ $delivery->namaSupplier() }}</div>
                <div class="signature-items">
                    <div class="signature-box">
                        <div class="signature-title">Disiapkan<br>(Prepared)</div>
                        <div class="signature-area"></div>
                    </div>
                    <div class="signature-box">
                        <div class="signature-title">Diperiksa<br>(Checked)</div>
                        <div class="signature-area"></div>
                    </div>
                    <div class="signature-box">
                        <div class="signature-title">Disetujui<br>(Approved)</div>
                        <div class="signature-area"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endfor

    @if($delivery->status !== \App\Models\Delivery::STATUS_CANCELLED)
        <script>
            window.onload = function () { window.print(); };
        </script>
    @endif
</body>
</html>
