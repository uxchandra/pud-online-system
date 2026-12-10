<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PO - {{ $purchaseOrder->nomor_po }}</title>
    <style>
        @page {
            size: A4;
            margin: 6mm 11mm; /* atas-bawah 6mm, kiri-kanan 11mm */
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
            /* Selebar area cetak A4 (210mm - margin 2x11mm) juga di layar, supaya tampilan & ukuran teks sama dengan hasil print */
            width: 100%;
            max-width: 188mm;
            margin: 0 auto;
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
            font-size: 25px;
            font-weight: bold;
            font-style: italic;
            margin-bottom: 2px;
            white-space: nowrap; /* nama PT selalu 1 baris */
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
            flex-grow: 1; /* isi sisa tinggi halaman; ruang tambahan masuk ke .baris-kosong */
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #000;
            border-bottom: none; /* Hilangkan border bottom */
        }
        
        /* Baris item setinggi isinya saja; seluruh sisa tinggi tabel diambil baris kosong */
        .items-table tbody tr:not(.baris-kosong) td {
            height: 1px;
        }

        .items-table tr.baris-kosong td {
            height: auto;
            padding: 0;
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
            padding: 3px 10px; /* Increased padding for better spacing */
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
            font-size: 12px;
            margin-top: 15px;
        }
        
        /* Tanda tangan: 3 kotak (Approved by | 5 kolom tersambung | Confirmed by), garis rata via tabel */
        .ttd {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin-top: 6px;
            font-size: 11px;
            text-align: center;
            page-break-inside: avoid;
        }

        .ttd td {
            border: 1px solid #000;
            padding: 2px 3px;
            vertical-align: middle;
        }

        /* Celah antar kotak */
        .ttd col.celah {
            width: 14px;
        }

        .ttd td.ttd-celah {
            border: none;
            width: 14px;
            padding: 0;
        }

        .ttd .ttd-judul {
            height: 34px;
            line-height: 1.25;
        }

        .ttd .ttd-judul em {
            font-style: italic;
        }

        .ttd .ttd-ruang {
            height: 100px;
        }

        .ttd .ttd-nama,
        .ttd .ttd-jabatan {
            height: 16px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .footer-info {
            text-align: right;
            font-size: 10px;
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
                        <img src="{{ asset('images/logo.png') }}" alt="STEP Logo">
                    </div> 
                    <div class="company-details">
                        <div class="company-name">PT. SARI TAKAGI ELOK PRODUK</div>
                        <div class="company-subtitle">Stamping Part for Automobile & Geomet Treatment</div>
                    </div>
                    <div class="certification">
                        <img src="{{ asset('images/iso.png') }}" alt="ISO 9001" class="cert-img">
                        <img src="{{ asset('images/iso2.png') }}" alt="ISO 45001" class="cert2-img">
                    </div>
                </div>       
                <div style="margin-top: -30px; font-size: 12px; align-items:flex-start">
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
                        <strong>{{ $purchaseOrder->supplier?->nama_lengkap ?? 'N/A' }}</strong><br>
                        @if($purchaseOrder->supplier)
                            @if($purchaseOrder->supplier->alamat)
                                {{ $purchaseOrder->supplier->alamat }}<br>
                            @endif
                            @if($purchaseOrder->supplier->telp || $purchaseOrder->supplier->fax)
                                <div class="supplier-contact-row">
                                    <span class="supplier-contact-label">Telp / Fax</span>
                                    <span class="supplier-contact-colon">:</span>
                                    <span class="supplier-contact-content">{{ $purchaseOrder->supplier->telp ?? '' }}@if($purchaseOrder->supplier->telp && $purchaseOrder->supplier->fax) / @endif{{ $purchaseOrder->supplier->fax ?? '' }}</span>
                                </div>
                            @endif
                            <div class="supplier-contact-row">
                                <span class="supplier-contact-label">Email</span>
                                <span class="supplier-contact-colon">:</span>
                                <span class="supplier-contact-content">{{ $purchaseOrder->supplier->email ?? '-' }}</span>
                            </div>
                            @if($purchaseOrder->supplier->nama_kontak || $purchaseOrder->supplier->no_kontak)
                                <div class="supplier-contact-row">
                                    <span class="supplier-contact-label">Attn</span>
                                    <span class="supplier-contact-colon">:</span>
                                    <span class="supplier-contact-content">{{ $purchaseOrder->supplier->nama_kontak }} ({{ $purchaseOrder->supplier->no_kontak }})</span>
                                </div>
                            @endif
                        @endif
                    </div>
                </div>
                
                <div class="po-details">
                    <div class="info-row">
                        <span class="info-label">PO No</span>
                        <span class="info-content">: {{ $purchaseOrder->nomor_po }}</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">PO Date</span>
                        <span class="info-content">: {{ \Carbon\Carbon::parse($purchaseOrder->tanggal_po)->format('M j, Y') }}</span>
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
                        <span class="term-content">{{ $deliveryDate }}</span>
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
                                        {{-- Harga yang disimpan di PO, bukan harga master barang saat ini --}}
                                        <span class="currency-amount">{{ number_format($detail->unit_price, 0, ',', '.') }}</span>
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
                            {{-- Baris kosong pengisi sisa halaman: bagian dari tabel yang sama,
                                 jadi garis kolomnya pasti menyambung lurus dengan baris item --}}
                            <tr class="baris-kosong">
                                <td></td><td></td><td></td><td></td><td></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Totals Table -->
            <table class="totals-table">
                <tr>
                    <td class="total-label">Total</td>
                    <td class="total-colon">:</td>
                    <td class="total-amount">Rp {{ number_format($purchaseOrder->total_amount, 0, ',', '.') }}</td>
                </tr>
                <tr>
                    <td class="total-label">Discount {{ rtrim(rtrim(number_format($purchaseOrder->discount_percent, 2), '0'), '.') }}%</td>
                    <td class="total-colon">:</td>
                    <td class="total-amount">Rp {{ number_format($purchaseOrder->discount_amount, 0, ',', '.') }}</td>
                </tr>
                <tr>
                    <td class="total-label">Sub. Total</td>
                    <td class="total-colon">:</td>
                    <td class="total-amount">Rp {{ number_format($purchaseOrder->subtotal_amount, 0, ',', '.') }}</td>
                </tr>
                <tr>
                    <td class="total-label">VAT {{ rtrim(rtrim(number_format($purchaseOrder->vat_percent, 2), '0'), '.') }}%</td>
                    <td class="total-colon">:</td>
                    <td class="total-amount">Rp {{ number_format($purchaseOrder->vat_amount, 0, ',', '.') }}</td>
                </tr>
                <tr class="grand-total-row">
                    <td class="total-label">Grand Total</td>
                    <td class="total-colon">:</td>
                    <td class="total-amount">Rp {{ number_format($purchaseOrder->grand_total, 0, ',', '.') }}</td>
                </tr>
            </table>
        </div>

        <!-- Notes Section -->
        <div class="notes-section">
            <div>
                - Keterangan <i>(Note)</i>
                @if($purchaseOrder->catatan)
                    : {{ $purchaseOrder->catatan }}
                @else
                    : <i>u/STOK GUDANG:PUD:KG:2201</i><br>
                @endif
            </div>
        </div>

        <!-- Tanda tangan: format tetap, hanya kolom ke-2 (pejabat department pemohon) yang berubah -->
        @php
            // Department pemohon = department pertama yang dipilih di bagian Approval saat Create PO
            $deptPemohon = collect($purchaseOrder->approval_data ?? [])
                ->sortBy('order')
                ->pluck('department_id')
                ->filter()
                ->map(fn ($id) => \App\Models\Department::find($id))
                ->filter()
                ->first();

            // Pejabatnya Yamada Y. (sudah ada di kolom General Manager tetap) -> nama dikosongkan
            $normalisasi = fn ($nama) => preg_replace('/[^a-z]/', '', strtolower((string) $nama));
            $samaDenganYamada = $deptPemohon && $normalisasi($deptPemohon->name) === $normalisasi('Yamada Y.');

            $pemohonNama = $deptPemohon && !$samaDenganYamada ? $deptPemohon->name : '';
            $pemohonJabatan = $deptPemohon?->jabatan ?: 'General Manager';

            $preparedBy = $purchaseOrder->createdBy->name ?? '';
            $supplierNama = $purchaseOrder->supplier?->nama_lengkap ?? '';
        @endphp

        <table class="ttd">
            <colgroup>
                {{-- Kotak supplier lebih lebar: nama supplier biasanya panjang dan harus muat 1 baris --}}
                <col><col class="celah"><col><col><col><col><col><col class="celah"><col>
            </colgroup>
            <tr>
                <td class="ttd-judul">Disetujui oleh:<br><em>(Approved by)</em></td>
                <td class="ttd-celah" rowspan="4"></td>
                <td class="ttd-judul" colspan="4">Diperiksa oleh:<br><em>(Checked by)</em></td>
                <td class="ttd-judul">Dibuat oleh :<br><em>(Prepared by)</em></td>
                <td class="ttd-celah" rowspan="4"></td>
                <td class="ttd-judul">Konfirmasi oleh:<br><em>(Confirmed by)</em></td>
            </tr>
            <tr>
                <td class="ttd-ruang"></td>
                <td class="ttd-ruang"></td>
                <td class="ttd-ruang"></td>
                <td class="ttd-ruang"></td>
                <td class="ttd-ruang"></td>
                <td class="ttd-ruang"></td>
                <td class="ttd-ruang"></td>
            </tr>
            <tr>
                <td class="ttd-nama">Yoshida. S</td>
                <td class="ttd-nama">Sigit W. H</td>
                <td class="ttd-nama">{{ $pemohonNama }}</td>
                <td class="ttd-nama">Yamada Y.</td>
                <td class="ttd-nama">Sugito</td>
                <td class="ttd-nama">{{ $preparedBy }}</td>
                <td class="ttd-nama"></td>
            </tr>
            <tr>
                <td class="ttd-jabatan">President Director</td>
                <td class="ttd-jabatan">Director</td>
                <td class="ttd-jabatan">{{ $pemohonJabatan }}</td>
                <td class="ttd-jabatan">General Manager</td>
                <td class="ttd-jabatan">Ast. Manager</td>
                <td class="ttd-jabatan">Staff</td>
                <td class="ttd-jabatan">{{ $supplierNama }}</td>
            </tr>
        </table>

        <!-- Footer -->
        <div class="footer-info">
            PUD/PUR/6 Rev: 02 21/03/16
        </div>
    </div>
    <script>
        // Optional auto print when page loads
        window.onload = function() { window.print(); }
    </script>
</body>
</html>