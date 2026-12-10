<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Purchase Order - Fixed Table</title>
    <style>
        @page {
            size: A4;
            margin: 11mm;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: Arial, sans-serif;
            font-size: 11px;
            line-height: 1.3;
            color: #000;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        
        .main-content {
            flex-grow: 1;
            display: flex;
            flex-direction: column;
        }
        
        .content-area {
            flex-grow: 1;
            display: flex;
            flex-direction: column;
        }
        
        .header {
            padding: 10px 0;
            margin-bottom: 0px;
        }
        
        .header-divider {
            border-bottom: 3px solid #000;
            margin-bottom: 5px;
        }
        
        .company-info {
            display: flex;
            align-items: flex-start;
            gap: 15px;
        }
        
        .logo-section {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
        }
        
         .logo {
            width: 110px;
            height: 110px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-top: -30px;
            margin-bottom: 10px;
        }
        
        .logo img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }
        
        .office-address {
            font-size: 12px;
            max-width: 250px;
        }
        
        .company-details {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
        }
        
        .company-name {
            font-size: 24px;
            font-weight: bold;
            font-style: italic;
            margin-bottom: 2px;
        }
        
        .company-subtitle {
            font-size: 15px;
            margin-bottom: 0;
        }
        
        .certification {
            margin-top: -50px;
            margin-right: -10px;
            display: flex;
            gap: 5px;
            align-items: center;
        }
        
        .cert-img {
            width: 120px;
            height: 150px;
            object-fit: contain;
        }

        .cert2-img {
            margin-left: -10px;
            width: 70px;
            height: 50px;
            object-fit: contain;
        }
        
        .po-info {
            display: flex;
            justify-content: space-between;
            margin: 5px 0;
        }
        
        .supplier-section {
            width: 48%;
        }
        
        .po-details {
            width: 30%;
        }
        
        .info-row {
            margin-bottom: 3px;
            display: flex;
        }
        
        .info-label {
            font-size: 12px;
            width: 80px;
            flex-shrink: 0;
        }
        
        .info-content {
            font-size: 12px;
            flex: 1;
        }
        
        .supplier-details {
            font-size: 12px;
            margin-left: 0;
            margin-top: 5px;
        }
        
        /* Fixed alignment for supplier contact details */
        .supplier-contact-row {
            display: flex;
            margin-bottom: 2px;
        }
        
        .supplier-contact-label {
            width: 70px;
            flex-shrink: 0;
        }
        
        .supplier-contact-colon {
            width: 10px;
            flex-shrink: 0;
        }
        
        .supplier-contact-content {
            flex: 1;
        }
        
        .po-title {
            text-align: center;
            font-size: 18px;
            font-weight: bold;
            margin: 5px 0;
            text-decoration: underline;
        }
        
        .terms-section {
            margin-top: 15px;
            font-size: 12px;
        }
        
        .terms-list {
            margin-left: 0;
        }
        
        .term-item {
            margin-bottom: 3px;
            display: flex;
        }
        
        .term-label {
            width: 200px;
            flex-shrink: 0;
        }
        
        .term-colon {
            width: 10px;
            flex-shrink: 0;
        }
        
        .term-content {
            flex: 1;
        }
        
        /* FIXED TABLE SECTION - Main Changes Here */
        .table-section {
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            margin: 5px 0 0 0;
            position: relative;
        }
        
        .table-container {
            display: flex;
            flex-direction: column;
            height: 100%;
            position: relative;
        }
        
        .items-table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #000;
            border-bottom: none; /* Hilangkan border bottom */
        }
        
        .table-spacer {
            flex-grow: 1;
            min-height: 20px;
            position: relative;
            border-left: 1px solid #000;
            border-right: 1px solid #000;
            display: table;
            width: 100%;
        }
        
        /* Membuat spacer dengan struktur kolom yang sama seperti tabel */
        .spacer-row {
            display: table-row;
            height: 100%;
        }
        
        .spacer-cell {
            display: table-cell;
            border-right: 1px solid #bebebe;
            height: 100%;
        }
        
        .spacer-cell:first-child {
            width: 8%; /* number-col */
        }
        
        .spacer-cell:nth-child(2) {
            width: 40%; /* description */
        }
        
        .spacer-cell:nth-child(3) {
            width: 10%; /* qty-col */
        }
        
        .spacer-cell:nth-child(4) {
            width: 15%; /* price-col */
        }
        
        .spacer-cell:last-child {
            width: 17%; /* amount-col */
            border-right: none;
        }
        
        /* Header styling dengan border */
        .items-table th {
            border-top: 1px solid #000;
            border-bottom: 1px solid #000;
            border-right: 1px solid #bebebe;
            padding: 8px 6px;
            font-size: 12px;
            text-align: center;
            vertical-align: top;
            font-weight: bold;
        }

        .items-table th:last-child {
            border-right: 1px solid #000;
        }
        
        /* Body cells tanpa border vertikal */
        .items-table td {
            padding: 8px 10px; /* Increased padding for better spacing */
            font-size: 12px;
            text-align: center;
            vertical-align: middle;
            line-height: 1.2; 
            border-right: 1px solid #bebebe;
        }

        
        /* Border untuk kolom pertama dan terakhir saja */
        .items-table td:first-child {
            border-left: 1px solid #000;
        }
        
        .items-table td:last-child {
            border-right: 1px solid #000;
        }
        
        .items-table .description {
            text-align: left;
            width: 40%;
        }
        
        .items-table .number-col {
            width: 8%;
        }
        
        .items-table .qty-col {
            width: 10%;
            text-align: left;
        }
        
        .items-table .price-col {
            width: 15%;
            text-align: left; /* Alignment untuk "Rp" di kiri */
        }
        
        .items-table .amount-col {
            width: 17%;
            text-align: center; /* Amount rata kanan */
        }
        
        /* Styling khusus untuk format currency */
        .currency-format {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .currency-symbol {
            text-align: left;
        }
        
        .currency-amount {
            text-align: right;
        }
        
        /* Fixed totals table with outside border only */
        .totals-table {
            width: 100%;
            border-collapse: collapse;
            margin: 0;
            border-left: 1px solid #000;
            border-right: 1px solid #000;
            border-bottom: 1px solid #000;
            border-top: 1px solid #000; /* Restore border top */
        }
        
        .totals-table td {
            border: none; /* Remove all internal borders */
            padding: 4px 6px;
            font-size: 12px;
        }
        
        .totals-table .total-label {
            text-align: right;
            width: 78%;
        }
        
        .totals-table .total-colon {
            text-align: center;
            width: 5%;
        }
        
        .totals-table .total-amount {
            text-align: right;
            width: 17%;
        }
        
        .grand-total-row {
            font-weight: bold;
        }
        
        .notes-section {
            margin: 20px 0;
            font-size: 12px;
        }
        
        /* Dynamic signatures section */
        .signatures-section {
            margin-top: auto;
            padding-top: 30px;
            display: flex;
            gap: 8px; /* Kembalikan gap untuk space antar grup */
            text-align: center;
            width: 100%;
            font-size: 12px;
            align-items: stretch;
            min-height: 200px;
            page-break-inside: avoid; 
            break-inside: avoid;
        }

        .signature-group {
            display: flex;
        }

        .signature-group-connected {
            width: 71.43%; /* 5 kolom dari 7 total (5/7 = 71.43%) */
            display: flex;
            flex-direction: column;
        }

        .signature-group-title-section {
            display: flex;
            border: 1px solid #000;
            background: #fff;
        }

        .signature-group-title {
            padding: 8px 5px;
            font-size: 10px;
            line-height: 1.2;
            text-align: center;
        }

        .signature-grid {
            display: flex; /* Changed from grid to flex for 5 fixed columns */
            flex: 1;
            border: 1px solid #000;
            border-top: none;
        }

        /* Individual fixed signature boxes */
        .signature-box-grid {
            border-right: 1px solid #000;
            display: flex;
            flex-direction: column;
            position: relative;
            flex: 1; /* Equal width for all 5 columns */
        }

        .signature-box-grid:last-child {
            border-right: none;
        }
        
        .signature-box {
            border: 1px solid #000 !important; 
            height: 160px;
            position: relative;
            padding: 0;
            display: flex;
            flex-direction: column;
        }

        .signature-box-staff {
            border: 1px solid #000;
            border-top: none;
            border-left: none;
            flex: 1;
            min-width: 120px;
            display: flex;
            flex-direction: column;
            position: relative;
        }
        
        .signature-box-single {
            border: 1px solid #000 !important;
            height: 162px;
            position: relative;
            display: flex;
            flex-direction: column;
            width: 14.28%; /* 1 kolom dari 7 total (1/7 = 14.28%) */
        }
        
        .signature-box.connected {
            flex: 1;
            min-width: 100px;
            border-top: none;
            border-bottom: none;
            border-right: none;
            height: 110px;
        }

        .signature-box.connected:last-child {
            border-right: 1px solid #000;
        }
        
        /* Add unified bottom border for connected signature group */
        .signature-group {
            border-bottom: none;
            border-left: none;
            border-right: none;
        }

        .signature-connected-content {
            display: flex;
            height: 120px; /* Fixed height to match other boxes */
        }
        
        .signature-title {
            border-bottom: 1px solid #000 !important;
            font-size: 10px;
            line-height: 1.2;
            padding: 8px 5px;
            margin: 0;
            flex-shrink: 0;
        }

        .dynamic-title {
            flex: 1;
            border-right: 1px solid #000;
            border-top: none;
        }

        .staff-title {
            flex: 1;
            min-width: 119px;
        }
        
        .signature-name {
            border-top: 1px solid #000;
            font-size: 10px;
            line-height: 1.1;
            padding: 8px 0;
            margin-top: auto;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        
        .person-name {
            padding: 0 5px 4px 5px;
            border-bottom: 1px solid #000;
            margin: 0 0 4px 0;
            width: 100%;
            text-align: center;
            box-sizing: border-box;
        }

        .person-title {
            text-align: center;
            padding: 0 5px;
        }
        
        .footer-info {
            margin-top: -5px;
            text-align: right;
            font-size: 10px;
        }

        /* Dynamic approval styling */
        .dynamic-signature-box {
            flex: 1;
            min-width: 80px;
            max-width: 120px;
        }
        
        @media print {
            body {
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
            }
            
            .no-print {
                display: none;
            }
            
            .main-content {
                height: 100vh;
            }
        }
        
        .print-button {
            position: fixed;
            top: 20px;
            right: 20px;
            background: #007bff;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            z-index: 1000;
        }
        
        .print-button:hover {
            background: #0056b3;
        }
    </style>
</head>
<body>
    <button class="print-button no-print" onclick="window.print()">
        <i class="fas fa-print"></i> Print PO
    </button>

    <div class="main-content">
        <div class="content-area">
            <!-- Header Section -->
            <div class="header">
                <div class="company-info">
                    <div class="logo">
                        <!-- Logo placeholder -->
                        <div style="width: 100%; height: 100%; background: #f0f0f0; display: flex; align-items: center; justify-content: center; border: 1px solid #ccc;">LOGO</div>
                    </div> 
                    <div class="company-details">
                        <div class="company-name">PT. SARI TAKAGI ELOK PRODUK</div>
                        <div class="company-subtitle">Stamping Part for Automobile & Geomet Treatment</div>
                    </div>
                    <div class="certification">
                        <!-- Certification placeholder -->
                        <div style="width: 120px; height: 150px; background: #f0f0f0; border: 1px solid #ccc; display: flex; align-items: center; justify-content: center;">ISO 9001</div>
                        <div style="width: 70px; height: 50px; background: #f0f0f0; border: 1px solid #ccc; display: flex; align-items: center; justify-content: center;">ISO 45001</div>
                    </div>
                </div>       
                <div style="margin-top: -30px; font-size: 14px; align-items:flex-start">
                    <strong>Office & Factory :</strong><br>
                    Kawasan Industri Jababeka V Jl. Science Boulevard Blok A 1B Cikarang Industrial Estate<br>
                    Bekasi, Jawa Barat, Indonesia Telp. (021) 8934211-12-14, 8937827, 29568415-16, Fax (021) 8934213
                </div>
            </div>
            <div class="header-divider"></div>

            <!-- PO Information Section -->
            <div class="po-info">
                <div class="supplier-section">
                    <div class="info-row">
                        <span class="info-label">Kepada / To :</span>
                    </div>
                    <div class="supplier-details">
                        <strong>SUPPLIER NAME</strong><br>
                        Jl. Supplier Address<br>
                        Jakarta, Indonesia<br>
                        <div class="supplier-contact-row">
                            <span class="supplier-contact-label">Telp / Fax</span>
                            <span class="supplier-contact-colon">:</span>
                            <span class="supplier-contact-content">021-1234567 / 021-7654321</span>
                        </div>
                        <div class="supplier-contact-row">
                            <span class="supplier-contact-label">Email</span>
                            <span class="supplier-contact-colon">:</span>
                            <span class="supplier-contact-content">supplier@email.com</span>
                        </div>
                        <div class="supplier-contact-row">
                            <span class="supplier-contact-label">Attn</span>
                            <span class="supplier-contact-colon">:</span>
                            <span class="supplier-contact-content">Contact Person (08123456789)</span>
                        </div>
                    </div>
                </div>
                
                <div class="po-details">
                    <div class="info-row">
                        <span class="info-label">PO No</span>
                        <span class="info-content">: PO-2025-001</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">PO Date</span>
                        <span class="info-content">: Aug 18, 2025</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Revision</span>
                        <span class="info-content">: -</span>
                    </div>
                </div>
            </div>

            <!-- Purchase Order Title -->
            <div class="po-title">PURCHASE ORDER</div>

            <!-- Terms Section -->
            <div class="terms-section">
                <div style="margin-bottom: 2px;">
                    <strong>Bersama ini kami berikan informasi dengan persyaratan dan kondisi sebagai berikut:</strong><br>
                    <em>(We confirm the following information on the term and condition :)</em>
                </div>
                
                <div class="terms-list">
                    <div class="term-item">
                        <span class="term-label">- Pembayaran (Payment Term)</span>
                        <span class="term-colon">:</span>
                        <span class="term-content">1 Bulan setelah tagihan diterima (1 Month after Invoice received)</span>
                    </div>
                    <div class="term-item">
                        <span class="term-label">- Tgl Pengiriman (Delivery Date)</span>
                        <span class="term-colon">:</span>
                        <span class="term-content">Aug 25, 2025</span>
                    </div>
                    <div class="term-item">
                        <span class="term-label">- Tujuan (Delivery Place)</span>
                        <span class="term-colon">:</span>
                        <span class="term-content">PT. Sari Takagi Elok Produk ( PT. STEP )</span>
                    </div>
                    <div style="margin-left: 210px;">
                        Jl. Science Boulevard Blok A 1B,<br>
                        Kawasan Industri Jababeka V Cikarang Pusat, Bekasi Jawa Barat
                    </div>
                </div>
            </div>

            <!-- FIXED Items Table Section -->
            <div class="table-section">
                <div class="table-container">
                    <table class="items-table">
                        <thead>
                            <tr>
                                <th class="number-col">No.</th>
                                <th class="description">Detail</th>
                                <th class="qty-col">Quantity</th>
                                <th class="price-col">Unit Price</th>
                                <th class="amount-col">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($purchaseOrder->details as $index => $detail)
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td class="description">
                                    {{ $detail->barang->nama_barang }}
                                </td>
                                <td>{{ number_format($detail->jumlah) }} {{ $detail->barang->uom }}</td>
                                <td class="price-col">
                                    <div class="currency-format">
                                        <span class="currency-symbol">Rp</span>
                                        <span class="currency-amount">{{ number_format($detail->barang->price, 0, ',', '.') }}</span>
                                    </div>
                                </td>
                                <td class="amount-col">
                                    <div class="currency-format">
                                        <span class="currency-symbol">Rp</span>
                                        <span class="currency-amount">{{ number_format($detail->amount, 0, ',', '.') }}</span>
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                    
                    <!-- Spacer untuk ruang kosong dengan struktur kolom yang sama -->
                    <div class="table-spacer">
                        <div class="spacer-row">
                            <div class="spacer-cell"></div> <!-- No. -->
                            <div class="spacer-cell"></div> <!-- Detail -->
                            <div class="spacer-cell"></div> <!-- Quantity -->
                            <div class="spacer-cell"></div> <!-- Unit Price -->
                            <div class="spacer-cell"></div> <!-- Amount -->
                        </div>
                    </div>
                </div>
            </div>

            <!-- Totals Table -->
            <table class="totals-table">
                <tr>
                    <td class="total-label">Total</td>
                    <td class="total-colon">:</td>
                    <td class="total-amount">Rp 14.380.000</td>
                </tr>
                <tr>
                    <td class="total-label">Discount 0%</td>
                    <td class="total-colon">:</td>
                    <td class="total-amount">Rp 0</td>
                </tr>
                <tr>
                    <td class="total-label">Sub. Total</td>
                    <td class="total-colon">:</td>
                    <td class="total-amount">Rp 14.380.000</td>
                </tr>
                <tr>
                    <td class="total-label">VAT 11%</td>
                    <td class="total-colon">:</td>
                    <td class="total-amount">Rp 1.581.800</td>
                </tr>
                <tr class="grand-total-row">
                    <td class="total-label">Grand Total</td>
                    <td class="total-colon">:</td>
                    <td class="total-amount">Rp 15.961.800</td>
                </tr>
            </table>
        </div>

        <!-- REVISED Dynamic Signatures Section -->
        <div class="signatures-section">
            <!-- Group 1: President Director (1 kolom = 14.28%) -->
            <div class="signature-box-single">
                <div class="signature-title">Disetujui oleh:<br>(Approved by)</div>
                <div class="signature-name">
                    <div class="person-name">Tominaga Atsushi</div>
                    <div class="person-title">President Director</div>
                </div>
            </div>
            
            <!-- Group 2: Middle Section (5 kolom tetap = 71.43%) -->
            <div class="signature-group-connected">
                <div class="signature-group-title-section">
                    <div class="signature-group-title dynamic-title" style="flex: 4; color:#fff;">Disetujui oleh:<br>(Approved by)</div>
                    <div class="signature-group-title staff-title" style="flex: 1;">Dibuat oleh:<br>(Prepared by)</div>
                </div>
                <div class="signature-connected-content">
                    <div class="signature-grid" style="flex: 4;">
                        <!-- Kolom 1: Sigit W. H (Director paling kiri) -->
                        <div class="signature-box-grid">
                            <div class="signature-name">
                                <div class="person-name">Sigit W. H</div>
                                <div class="person-title">Director</div>
                            </div>
                        </div>
                        
                        <!-- Kolom 2: Dynamic Director -->
                        <div class="signature-box-grid">
                            <div class="signature-name">
                                <div class="person-name">&nbsp;</div>
                                <div class="person-title">General Manager</div>
                            </div>
                        </div>
                        
                        <!-- Kolom 3: Yamada Y. -->
                        <div class="signature-box-grid">
                            <div class="signature-name">
                                <div class="person-name">Yamada Y.</div>
                                <div class="person-title">General Manager</div>
                            </div>
                        </div>
                        
                        <!-- Kolom 4: Sugito -->
                        <div class="signature-box-grid">
                            <div class="signature-name">
                                <div class="person-name">Sugito</div>
                                <div class="person-title">Ast.Manager</div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Kolom 5: Staff dengan title terpisah -->
                    <div class="signature-box-staff" style="flex: 1;">
                        <div class="signature-name">
                            <div class="person-name">Staff Name</div>
                            <div class="person-title">Staff</div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Group 3: Supplier (1 kolom = 14.28%) -->
            <div class="signature-box-single">
                <div class="signature-title">Konfirmasi oleh:<br>(Confirmed by)</div>
                <div class="signature-name">
                    <div class="person-name">&nbsp;</div>
                    <div class="person-title">Supplier</div>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="footer-info">
            PUD/PUR/6 Rev: 02 21/03/16
        </div>
    </div>
</body>
</html>