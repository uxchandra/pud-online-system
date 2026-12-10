<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Print - Formulir Permintaan ATK</title>
    <style>
        /* Reset default margins */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Courier New', monospace;
            font-size: 12px;
            line-height: 1.2;
            color: #000;
            background: #fff;
        }

        /* Print styles */
        @media print {
            @page {
                margin: 5mm; /* Set printer margin to 0 */
            }
            body {
                width: 80mm; /* Thermal printer width 8cm */
                margin: 0;
                padding: 0mm; /* Dikurangi dari 3mm ke 1mm */
            }
            
            .no-print {
                display: none !important;
            }
            
            .print-content {
                width: 100%;
                padding: 0;
            }

             .item-keterangan {
                background-color: transparent;
            }
        }

        /* Screen styles */
        @media screen {
            body {
                padding: 1px;
                background: #f5f5f5;
            }
            
            .print-content {
                background: white;
                width: 80mm; /* Sesuaikan dengan lebar kertas 8cm */
                margin: 0 auto;
                padding: 0; /* Dikurangi dari 8px ke 3px */
                box-shadow: 0 0 10px rgba(0,0,0,0.1);
            }
        }

        .header {
            text-align: center;
            font-weight: bold;
            font-size: 18px; /* Diperbesar dari 16px ke 18px */
            margin-bottom: 30px;
            text-transform: uppercase;
        }

        .info-section {
            margin-bottom: 20px;
        }

        .info-line {
            margin-bottom: 4px;
            font-size: 14px; /* Diperbesar dari 12px ke 14px */
            font-weight: bold;
        }

        .separator {
            border-top: 1px dashed #000;
            margin: 10px 0;
        }

        .table-header {
            font-weight: bold;
            font-size: 16px; /* Diperbesar dari 11px ke 13px */
            margin-bottom: 8px;
            margin-top: 20px;
            text-align: center;
        }

        .item-container {
            border-bottom: 1px dotted #ccc;
            margin-bottom: 10px;
            padding-bottom: 6px;
        }

        .item-container:last-of-type {
            border-bottom: none;
        }

        .item-header {
            display: flex;
            justify-content: space-between;
            font-weight: bold;
            font-size: 16px; /* Diperbesar dari 11px ke 13px */
            margin-bottom: 3px;
            align-items: center;
        }

        .item-details {
            font-size: 16px; /* Diperbesar dari 10px ke 12px */
            margin-left: 15px;
        }

        .quantity-with-uom {
            font-weight: bold;
            font-size: 14px;
        }

        .item-detail-line {
            margin-bottom: 2px;
        }

        .item-code {
            color: #000;
            font-weight: bold;
        }

        .item-address {
            color: #000;
            font-weight: bold;
        }

        .footer {
            margin-top: 12px;
            font-size: 12px; /* Diperbesar dari 10px ke 12px */
        }

        .print-button {
            position: fixed;
            top: 20px;
            right: 20px;
            background: #007bff;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
        }

        .print-button:hover {
            background: #0056b3;
        }

        /* Status indicator styles - removed as no longer needed */
        .item-status-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            width: 100%;
        }

        .item-name-qty {
            flex: 1;
        }

        .status-section {
            display: flex;
            align-items: center;
        }
        .item-keterangan {
            color: #333;
            font-style: italic;
            background-color: #f9f9f9;
            border-radius: 2px;
        }
        
        .item-keterangan strong {
            color: #000;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <!-- Print Button (hidden when printing) -->
    <button class="print-button no-print" onclick="window.print()">
        <i class="fas fa-print"></i> Print
    </button>

    <div class="print-content">
        <!-- Header -->
        <div class="header">
            FORMULIR PERMINTAAN ATK
        </div>

        <!-- Info Section -->
        <div class="info-section">
            <div class="info-line">DEPT    : {{ $order->department->kode ?? 'N/A' }}</div>
            <div class="info-line">TANGGAL : {{ $order->created_at->translatedFormat('d F Y') }}</div>
            <div class="info-line">WAKTU   : {{ $order->created_at->format('H:i') }} WIB</div>
            <div class="info-line">PEMOHON : {{ strtoupper($order->requester->name ?? 'N/A') }}</div>
        </div>

        <!-- Separator -->
        <div class="separator"></div>

        <!-- Table Header -->
        <div class="table-header">
            DAFTAR BARANG YANG DIMINTA
        </div>

        <div class="separator"></div>

        <!-- Items List - Only show approved items -->
        @php
            $approvedItems = $order->orderItems->filter(function($item) {
                return $item->is_approved === 1 || $item->is_approved === null;
            });
            $itemNumber = 1;
        @endphp
        
        @foreach($approvedItems as $item)
        <div class="item-container">
            <div class="item-header">
                <span>{{ $itemNumber }}. {{ $item->barang->nama_barang }}</span>
                <span class="quantity-with-uom">
                    {{ $item->quantity }}
                    @if($item->barang->uom)
                        {{ $item->barang->uom }}
                    @endif
                </span>
            </div>
            <div class="item-details">
                <div class="item-detail-line item-code">Kode: {{ $item->barang->kode ?? 'N/A' }}</div>
                <div class="item-detail-line item-address">Address: {{ $item->barang->address ?? 'N/A' }}</div>
                {{-- Tampilkan keterangan hanya untuk barang jenis APD --}}
                @if($item->barang->jenis && strtoupper($item->barang->jenis->jenis_barang) === 'APD' && $item->keterangan)
                    <div class="item-detail-line item-keterangan">
                        <strong>{{ $item->keterangan }}</strong>
                    </div>
                @endif
            </div>
        </div>
        @php $itemNumber++; @endphp
        @endforeach

        @if($approvedItems->count() == 0)
        <div class="item-container">
            <div class="item-header">
                <span style="color: #999; font-style: italic;">Tidak ada barang yang disetujui</span>
            </div>
        </div>
        @endif

        <div class="separator"></div>

        <!-- Footer -->
        <div class="footer">
            <div>* Untuk pemakaian 1 hari</div>
            <div>HRD-FMR-63/Rev:006/04/17</div>
        </div>
    </div>

    <script>
        // Auto print when page loads (optional)
        window.onload = function() {
            window.print();
        }

        // Close window after printing (optional)
        // window.onafterprint = function() {
        //      window.close(); // Uncomment if you want to close after print
        // }
    </script>
</body>
</html>