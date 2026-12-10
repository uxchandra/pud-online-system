<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Surat Jalan - {{ $deliveryInfo->nomor_surat_jalan }}</title>
    <style>
        @page {
            size: A4;
            margin: 9mm;
            padding: 5px;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: Arial, sans-serif;
            font-size: 9px;
            line-height: 1.2;
            color: #000;
            overflow-x: hidden;
        }

        .logo-box img {
            margin-top: 10px;
            max-width: 110%;
            max-height: 120%;
            object-fit: contain;
        }
        
        .delivery-note {
            width: 100%;
            min-height: 48vh;
            border: 1px solid #000;
            padding: 8px;
            margin-bottom: 10px;
            page-break-inside: avoid;
            overflow: visible;
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 10px;
            border-bottom: 1px solid #000;
            padding-bottom: 5px;
        }
        
        .left-section {
            display: flex;
            align-items: flex-start;
            flex: 1;
        }
        
        .logo-section {
            width: 60px;
            text-align: center;
            margin-right: 10px;
        }
        
        .company-info {
            flex: 1;
        }
        
        .company-name {
            font-size: 12px;
            margin-bottom: 2px;
        }
        
        .company-details {
            font-size: 10px;
            line-height: 1.3;
        }
        
        .qrcode-container {
            text-align: center;
            margin-bottom: 3px;
            margin-right: 100px;
        }
        
        .qrcode-number {
            font-size: 7px;
            font-weight: bold;
            margin-bottom: 2px;
            color: #333;
        }
        
        .right-section {
            text-align: right;
            font-size: 10px;
        }
        
        .date-info {
            margin-bottom: 5px;
        }
        
        .from-info {
            margin-top: 20px;
        }
        
        .title-section {
            text-align: center;
            margin: 8px 0;
        }
        
        .title {
            font-size: 16px;
            font-weight: bold;
            letter-spacing: 2px;
        }
        
        .doc-number {
            font-size: 12px;
            margin-top: 2px;
        }
        
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin: 8px 0;
            font-size: 10px;
            table-layout: fixed;
        }
        
        .items-table th,
        .items-table td {
            border: 1px solid #000;
            padding: 3px 2px;
            text-align: center;
            font-size: 10px;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        
        .items-table th {
            background-color: #f0f0f0;
            font-size: 10px;
            font-weight: none;
        }
        
        .items-table td.text-left {
            text-align: left;
        }
        
        .receiver-section {
            display: flex;
            justify-content: space-between;
            margin-top: 8px;
            border-top: 1px solid #000;
            padding-top: 5px;
        }
        
        .receiver-info {
            flex: 1;
            text-align: center;
        }
        
        .receiver-title {
            font-size: 8px;
            font-weight: bold;
            margin-bottom: 2px;
        }
        
        .receiver-name {
            font-size: 9px;
            font-weight: bold;
        }
        
        .signature-boxes {
            display: flex;
            justify-content: space-between;
            margin-top: 20px;
            border-top: #000 1px solid;
            gap: 10px;
        }
        
        .signature-section {
            padding: 5px;
        }
        
        .signature-section.receiver {
            width: 42%;
        }
        
        .signature-section.supplier {
            width: 56%;
        }
        
        .signature-section-title {
            font-size: 10px;
            font-weight: 400;
            text-align: center;
            margin-bottom: 5px;
            padding-bottom: 3px;
        }
        
        .signature-items {
            display: flex;
        }
        
        .signature-items.receiver {
            justify-content: space-between;
            gap: 5px;
        }
        
        .signature-items.supplier {
            justify-content: space-between;
            gap: 3px;
        }
        
        .signature-box {
            text-align: center;
            border: 1px solid #000;
            padding: 5px 2px;
            flex: 1;
            height: 115px;
        }
        
        .signature-box.supplier {
            flex: 1;
        }
        
        .signature-title {
            font-size: 9px;
            font-weight: bold;
            border-bottom: 1px solid #000;
            margin-bottom: 10px;
            line-height: 1.1;
        }
        
        .signature-area {
            height:60px;
            border-bottom: 1px solid #000;
            margin: 5px 0;
        }
        
        .signature-name {
            font-size: 7px;
        }
        
        .distribution {
            font-size: 7px;
            margin-top: 8px;
            display: flex;
            justify-content: space-between;
        }
        
        .total-row {
            font-weight: bold;
        }
        
        /* Ensure content stays within borders */
        .delivery-note * {
            max-width: 100%;
        }
        
        /* Responsive table adjustments */
        @media screen and (max-width: 768px) {
            .items-table {
                font-size: 7px;
            }
            
            .items-table th,
            .items-table td {
                padding: 2px 1px;
                font-size: 7px;
            }
        }
        
        @media print {
            .no-print {
                display: none;
            }
            
            body {
                -webkit-print-color-adjust: exact;
            }
            
            .delivery-note {
                min-height: auto;
                height: auto;
                page-break-inside: avoid;
            }
            
            .items-table {
                page-break-inside: auto;
            }
            
            .items-table tr {
                page-break-inside: avoid;
                page-break-after: auto;
            }
        }
    </style>

</head>
<body>
    <div class="no-print" style="text-align: center; margin-bottom: 20px;">
        <button onclick="window.print()" style="padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 5px; cursor: pointer;">
            <i class="fas fa-print"></i> Print Surat Jalan
        </button>
        <button onclick="window.close()" style="padding: 10px 20px; background: #6c757d; color: white; border: none; border-radius: 5px; cursor: pointer; margin-left: 10px;">
            <i class="fas fa-times"></i> Tutup
        </button>
    </div>

    <!-- Delivery Note 1 -->
    <div class="delivery-note">
        <!-- Header -->
        <div class="header">
            <div class="left-section">
                <div class="logo-section">
                    <div class="logo-box">
                        <img src="{{ asset('images/logo.png') }}" alt="STEP Logo">
                    </div>
                </div>
                
                <div class="company-info">
                    <div class="company-name">PT. SARI TAKAGI ELOK PRODUK</div>
                    <div class="company-details">
                        Kawasan Industri Jababeka V<br>
                        Jl. Science Boulevard Blok A 1B<br>
                        Cikarang Industri Estate<br>
                        Bekasi Jawa Barat Indonesia<br>
                        Telp. (021) 8934211-12-14,  8937827, 29569415-16 <br>
                        Fax. (021) 8934213
                    </div>
                </div>
            </div>
            
            <div class="qrcode-container">
                <div class="qrcode-svg">{!! $qrCodeHtml !!}</div>
            </div>
                        
            <div class="right-section">
                <div class="date-info">
                    Cikarang, {{ \Carbon\Carbon::parse($deliveryInfo->tanggal_pengiriman)->translatedFormat('d F Y') }}
                </div>
                <div class="from-info">
                    From:<br>
                    {{ $purchaseOrder->supplier->nama }}
                </div>
            </div>
        </div>

        <!-- Title -->
        <div class="title-section">
            <div class="title">DELIVERY NOTE</div>
            <div class="doc-number">
                Delivery Note No.: {{ $deliveryInfo->nomor_surat_jalan ?? '-' }} PO No.: {{ $purchaseOrder->nomor_po ?? '-' }}
            </div>
        </div>

        <!-- Items Table -->
        <table class="items-table">
            <thead>
                <tr>
                    <th style="width: 5%; font-weight:400;">No</th>
                    <th style="width: 10%; font-weight:400;">Address</th>
                    <th style="width: 35%; font-weight:400;">Nama Barang<br>(Part Name)</th>
                    <th style="width: 20%; font-weight:400;">Kode Part<br>(Part No.)</th>
                    <th style="width: 10%; font-weight:400;">Qty</th> 
                </tr>
            </thead>
            <tbody>
                @foreach($deliveries as $index => $delivery)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $delivery->poDetail->barang->address }}</td>
                    <td class="text-left">{{ $delivery->poDetail->barang->nama_barang }}</td>
                    <td>{{ $delivery->poDetail->barang->kode }}</td>
                    <td>{{ number_format($delivery->jumlah_dikirim) }}</td>
                </tr>
                @endforeach
                
                <!-- Fill empty rows if needed (only if less than 10 items) -->
                @if(count($deliveries) < 8)
                    @for($i = count($deliveries); $i < 8; $i++)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td class="text-left">...........................</td>
                        <td></td>
                        <td></td>
                        <td></td>
                    </tr>
                    @endfor
                @endif
                
                <!-- Total Row -->
                <tr class="total-row">
                    <td colspan="4">TOTAL</td>
                    {{-- <td>{{ number_format($deliveries->sum('jumlah_dikirim')) }}</td> --}}
                    <td>{{ number_format($deliveries->sum(function($d) { return $d->jumlah_dikirim * ($d->poDetail->barang->qty_per_box ?? 1); })) }}</td>
                </tr>
            </tbody>
        </table>

        <!-- Signature Boxes -->
        <div class="signature-boxes">
            <div class="signature-section receiver">
                <div class="signature-section-title" style="">Penerima (Receiver)</div>
                <div class="signature-items receiver">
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
                <div class="signature-section-title">{{ $purchaseOrder->supplier->nama }}</div>
                <div class="signature-items supplier">
                    <div class="signature-box supplier">
                        <div class="signature-title">Disiapkan<br>(Prepared)</div>
                        <div class="signature-area"></div>
                    </div>
                    
                    <div class="signature-box supplier">
                        <div class="signature-title">Diperiksa<br>(Checked)</div>
                        <div class="signature-area"></div>
                    </div>
                    
                    <div class="signature-box supplier">
                        <div class="signature-title">Disetujui<br>(Approved)</div>
                        <div class="signature-area"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Auto print when page loads (optional)
        window.onload = function() {
            window.print();
        }
    </script>
</body>
</html>