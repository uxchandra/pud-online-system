<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Purchase Order Dirilis</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #333;
            margin: 0;
            padding: 0;
            background-color: #f4f4f4;
        }
        .email-wrapper {
            max-width: 600px;
            margin: 20px auto;
            background-color: #ffffff;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .email-header {
            background: linear-gradient(135deg, #364e4c 0%, #2f4240 100%);
            color: #ffffff;
            padding: 30px;
            text-align: center;
        }
        .email-header h1 {
            margin: 0;
            font-size: 24px;
            font-weight: 700;
        }
        .email-header p {
            margin: 10px 0 0;
            font-size: 14px;
            opacity: 0.9;
        }
        .email-body {
            padding: 30px;
        }
        .greeting {
            font-size: 18px;
            font-weight: 600;
            color: #364e4c;
            margin-bottom: 20px;
        }
        .message {
            font-size: 15px;
            color: #555;
            margin-bottom: 20px;
            line-height: 1.8;
        }
        .po-list {
            background-color: #f8f9fa;
            border-left: 4px solid #364e4c;
            padding: 20px;
            margin: 25px 0;
            border-radius: 8px;
        }
        .po-list h3 {
            margin: 0 0 15px;
            font-size: 16px;
            color: #364e4c;
            font-weight: 700;
        }
        .po-item {
            background-color: #ffffff;
            padding: 15px;
            margin-bottom: 12px;
            border-radius: 6px;
            border: 1px solid #e0e0e0;
        }
        .po-item:last-child {
            margin-bottom: 0;
        }
        .po-number {
            font-weight: 700;
            font-size: 16px;
            color: #364e4c;
            margin-bottom: 5px;
        }
        .po-details {
            font-size: 13px;
            color: #666;
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }
        .po-details span {
            display: inline-flex;
            align-items: center;
        }
        .button-container {
            text-align: center;
            margin: 30px 0;
        }
        .button {
            display: inline-block;
            padding: 14px 40px;
            background: linear-gradient(135deg, #364e4c 0%, #2f4240 100%);
            color: #ffffff;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            font-size: 16px;
            box-shadow: 0 4px 6px rgba(54, 78, 76, 0.3);
            transition: all 0.3s ease;
        }
        .button:hover {
            box-shadow: 0 6px 12px rgba(54, 78, 76, 0.4);
            transform: translateY(-2px);
        }
        .info-box {
            background-color: #e8f4f8;
            border-left: 4px solid #3498db;
            padding: 15px;
            margin: 20px 0;
            border-radius: 6px;
        }
        .info-box p {
            margin: 0;
            font-size: 14px;
            color: #2c5aa0;
        }
        .email-footer {
            background-color: #f8f9fa;
            padding: 25px 30px;
            text-align: center;
            border-top: 1px solid #e0e0e0;
        }
        .email-footer p {
            margin: 5px 0;
            font-size: 13px;
            color: #666;
        }
        .divider {
            height: 1px;
            background-color: #e0e0e0;
            margin: 25px 0;
        }
    </style>
</head>
<body>
    <div class="email-wrapper">
        <!-- Header -->
        <div class="email-header">
            <h1>🎉 Purchase Order Telah Dirilis</h1>
            <p>STEP Invoice System</p>
        </div>

        <!-- Body -->
        <div class="email-body">
            <div class="greeting">
                Halo {{ $supplierName }},
            </div>

            <div class="message">
                Kami dengan senang hati menginformasikan bahwa <strong>Purchase Order</strong> telah dirilis dan siap untuk diproses. 
                Anda sekarang dapat melakukan <strong>penagihan invoice</strong> melalui sistem kami.
            </div>

            <!-- PO List -->
            <div class="po-list">
                <h3>📋 Detail Purchase Order:</h3>
                @foreach($purchaseOrders as $po)
                <div class="po-item">
                    <div class="po-number">{{ $po->po_number }}</div>
                    <div class="po-details">
                        <span>📅 Tanggal: {{ $po->po_date->format('d M Y') }}</span>
                    </div>
                </div>
                @endforeach
            </div>

            <!-- Info Box -->
            <div class="info-box">
                <p>💡 <strong>Langkah Selanjutnya:</strong> Silakan login ke sistem untuk melihat detail PO dan membuat invoice penagihan.</p>
            </div>

            <!-- CTA Button -->
            <div class="button-container">
                <a href="{{ url('/') }}" class="button">
                    🔗 Akses Sistem Invoice
                </a>
            </div>

            <div class="divider"></div>

            <div class="message" style="font-size: 13px; color: #888;">
                Jika Anda memiliki pertanyaan atau memerlukan bantuan, jangan ragu untuk menghubungi tim kami.
            </div>
        </div>

        <!-- Footer -->
        <div class="email-footer">
            <p><strong>STEP Invoice System</strong></p>
            <p>Email ini dikirim secara otomatis, mohon tidak membalas email ini.</p>
            <p style="margin-top: 15px; color: #999; font-size: 12px;">
                © {{ date('Y') }} STEP. All rights reserved.
            </p>
        </div>
    </div>
</body>
</html>
