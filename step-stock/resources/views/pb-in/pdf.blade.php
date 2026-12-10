<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Permintaan Barang - {{ $pbIn->nomor_pb }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 15mm 8mm 15mm 8mm;
        }
        
        body {
            font-family: 'Calibri Light', 'Calibri', Arial, sans-serif;
            margin: 0;
            padding: 5px 10px 15px 10px;
            color: #000;
            background: white;
            font-size: 10px;
            line-height: 1.2;
        }
        
        .header {
            margin-bottom: 15px;
            padding-bottom: 8px;
            overflow: hidden;
        }
        
        .header .logo {
            float: left;
            margin-right: 0px;
        }
        
        .header img {
            max-width: 100%;
            height: 70px;
        }
        
        .header .company-info {
            overflow: hidden;
            margin-left: 30px;
        }
        
        .header .company-info h1 {
            margin: 0 0 3px 0;
            color: #000;
            font-size: 14px;
            font-weight: bold;
            text-transform: uppercase;
        }
        
        .header .company-info p {
            margin: 1px 0;
            font-size: 11px;
            color: #000;
            line-height: 1.3;
        }
        
        .document-info {
            margin-bottom: 15px;
            font-size: 9px;
            margin-top: 10px;
            overflow: hidden;
        }
        
        .document-info .left-info {
            float: left;
            width: 35%;
            font-size: 11px;
        }
        
        .document-info .right-info {
            float: right;
            width: 35%;
            text-align: left;
            font-size: 11px;
        }
        
        .document-info .info-item {
            margin-bottom: 2px;
        }
        
        .document-info .info-label {
            font-weight: normal;
            display: inline-block;
            width: 80px;
        }
        
        .document-info .right-info .info-item {
            display: flex;
            align-items: baseline;
        }
        
        .document-info .right-info .info-label {
            width: 120px;
            flex-shrink: 0;
        }
        
        .clearfix::after {
            content: "";
            display: table;
            clear: both;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #000;
            margin-bottom: 15px;
        }
        
        th, td {
            padding: 4px 3px;
            text-align: center;
            border: 1px solid #000;
            font-size: 10px;
            vertical-align: middle;
        }
        
        th {
            background-color: #fff;
            color: #000;
            border: 1px solid #000;
            font-size: 10px;
            line-height: 1.1;
            font-weight: 500;
            font-family: 'Calibri Light', 'Calibri', Arial, sans-serif;
        }
        
        .text-left {
            text-align: left !important;
        }
        
        .text-center {
            text-align: center !important;
        }
        
        .text-right {
            text-align: right !important;
        }
        
        .signatures {
            margin-top: 30px;
            width: 100%;
        }
        
        .signatures table {
            border: none;
            margin: 0;
        }
        
        .signatures td {
            border: none;
            text-align: center;
            padding: 20px 0;
            font-size: 9px;
            vertical-align: top;
        }
        
        .signature-name {
            font-weight: bold;
            border-bottom: 1px solid #000;
            padding-bottom: 2px;
            display: inline-block;
            min-width: 120px;
            margin-top: 40px;
        }
        
        .footer {
            position: fixed;
            bottom: 10px;
            right: 15px;
            font-size: 8px;
            color: #000;
        }
        
        /* Responsive column widths based on the image */
        .col-no { width: 4%; }
        .col-kode { width: 6%; }
        .col-nama { width: 22%; }
        .col-kode-barang { width: 10%; }
        .col-jumlah { width: 6%; }
        .col-unit { width: 5%; }
        .col-tanggal { width: 9%; }
        .col-keterangan { width: 24%; }
        
        @media print {
            body {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            
            @page {
                size: A4 portrait;
                margin: 5mm 8mm 15mm 8mm;
            }
        }
    </style>
</head>
<body>
    <!-- Header Perusahaan -->
<div class="header clearfix">
    <div class="logo">
        <?php
            $imagePath = public_path('images/logo_step.png');
            if (file_exists($imagePath)) {
                $imageData = base64_encode(file_get_contents($imagePath));
                $imageMime = mime_content_type($imagePath);
                echo '<img src="data:' . $imageMime . ';base64,' . $imageData . '" alt="Logo Perusahaan">';
            }
        ?>
    </div>
    <div class="company-info">
        <h1>PT. SARI TAKAGI ELOK PRODUK</h1>
        <p>Kawasan Industri Jababeka V Jln. Science Boulevard Blok A-1B Cikarang Industrial Estate</p>
        <p>Bekasi Jawa Barat Indonesia 17530</p>
        <p>Telp. (021) 8934211-12-14, 8937827, 29569815-16, Fax (021) 8934213</p>
    </div>
</div>

<!-- Document Information -->
<div class="document-info clearfix">
    <div class="left-info">
        <div class="info-item">
            <span class="info-label">No.</span>: {{ $pbIn->nomor_pb ?? 'PB/XX' }}
        </div>
        <div class="info-item">
            <span class="info-label">Tanggal</span>: {{ isset($pbIn->tanggal_pengajuan) ? \Carbon\Carbon::parse($pbIn->tanggal_pengajuan)->format('d-M-y') : date('d-M-y') }}
        </div>
    </div>
    <div class="right-info">
        <div class="info-item">
            <span class="info-label">Dept./Group</span>: Purchasing
        </div>
        <div class="info-item">
            <span class="info-label">No. Kode Dept./Group</span>: 2201
        </div>
        <div class="info-item">
            <span class="info-label">No. Tehai hyou</span>: _______________
        </div>
    </div>
</div>

    
    <!-- Tabel Items -->
    <table>
        <thead>
            <tr>
                <th class="col-no">NO</th>
                <th class="col-kode">Kode<br>Mesin/<br>Unit</th>
                <th class="col-kode">Kode<br>Account</th>
                <th class="col-nama">Nama Barang</th>
                <th class="col-kode-barang">Kode Barang</th>
                <th class="col-jumlah">Jumlah</th>
                <th class="col-unit">Unit</th>
                <th class="col-tanggal">Tanggal<br>Pemakaian</th>
                <th class="col-keterangan">Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @php
                $totalJumlah = 0;
                $totalItems = 0;
            @endphp
            @forelse($pbIn->details as $index => $detail)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td class="text-center">{{ $detail->kode_mesin ?? '' }}</td>
                    <td class="text-center">{{ $detail->kode_account ?? '9111.1' }}</td>
                    <td class="text-left">{{ $detail->barang->nama_barang ?? 'N/A' }}</td>
                    <td class="text-center">{{ $detail->barang->kode ?? 'N/A' }}</td>
                    <td class="text-center">{{ number_format($detail->jumlah, 0, ',', '.') }}</td>
                    <td class="text-center">{{ $detail->barang->uom ?? 'N/A' }}</td>
                    <td class="text-center">
                        {{ isset($detail->tanggal_pemakaian) ? 
                        \Carbon\Carbon::parse($detail->tanggal_pemakaian)->format('d/m/Y') : 
                        \Carbon\Carbon::parse($pbIn->tanggal_pengajuan)->addWeekdays(7)->format('d/m/Y') 
                        }}
                    </td>
                    <td class="text-left">{{ $detail->keterangan ?? 'Untuk landfill Stock Gudang PUD' }}</td>
                </tr>
                @php
                    $totalJumlah += $detail->jumlah;
                    $totalItems++;
                @endphp
            @empty
                @for($i = 1; $i <= 15; $i++)
                    <tr>
                        <td class="text-center">{{ $i }}</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                    </tr>
                @endfor
            @endforelse
            
            {{-- Add empty rows if needed to fill the page --}}
            @if(count($pbIn->details ?? []) < 15)
                @for($i = count($pbIn->details ?? []) + 1; $i <= 15; $i++)
                    <tr>
                        <td class="text-center">{{ $i }}</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                    </tr>
                @endfor
            @endif
            
            <!-- Baris Register per Group -->
            <tr>
                <td colspan="9" class="text-left" style=" font-size: 11px; border-top: 1px solid #000; border-left: 1px solid #000; border-right: none; border-bottom: none;">
                    No. Register per Group : '{{ $pbIn->nomor_pb }}/GD/PUD/{{ $pbIn->getRomanMonth($pbIn->tanggal_pengajuan) }}/{{ \Carbon\Carbon::parse($pbIn->tanggal_pengajuan)->format('y') }}
                </td>
            </tr>
        </tbody>
    </table>
    

    <!-- Tanda Tangan -->
    <table style="margin-top: 20px; width: 35%; margin-left: auto; border-collapse: collapse;">
        <tbody>
            <tr>
                <td style="border: 1px solid #000; padding: 0px; text-align: center; font-size: 10px; width: 33.33%;">
                    Disetujui
                </td>
                <td style="border: 1px solid #000; padding: 0px; text-align: center; font-size: 10px; width: 33.33%;">
                    Diperiksa
                </td>
                <td style="border: 1px solid #000; padding: 0px; text-align: center; font-size: 10px; width: 33.33%;">
                    Dibuat
                </td>
            </tr>
            <tr>
                <td style="border: 1px solid #000; height: 50px; vertical-align: middle;"></td>
                <td style="border: 1px solid #000; height: 50px; vertical-align: middle;"></td>
                <td style="border: 1px solid #000; height: 50px; vertical-align: middle;"></td>
            </tr>
            <tr>
                <td style="border: 1px solid #000; padding: 0px; text-align: center; font-size: 10px;">
                    MR.YAMADA
                </td>
                <td style="border: 1px solid #000; padding: 0px; text-align: center; font-size: 10px;">
                    SUGITO
                </td>
                <td style="border: 1px solid #000; padding: 0px; text-align: center; font-size: 10px;">
                    DESRI
                </td>
            </tr>
        </tbody>
    </table>
    
    {{-- <!-- Footer -->
    <div class="footer">
        Dicetak pada: {{ \Carbon\Carbon::now()->format('d M Y H:i') }}
    </div> --}}
</body>
</html>