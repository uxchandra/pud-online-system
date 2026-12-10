<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Print Barcode</title>
    <style>
        @page {
            size: 60mm 30mm;
            margin: 0;
        }
        
        body {
            margin: 0;
            padding: 0;
            width: 60mm;
            height: 30mm;
            font-family: Arial, sans-serif;
        }
        
        .container {
            width: 60mm;
            height: 30mm;
            padding: 0;
            margin: 0;
            box-sizing: border-box;
        }
        
        .label-container {
            width: 60mm;
            height: 30mm;
            display: flex;
            page-break-after: always;
            padding: 1mm;
            box-sizing: border-box;
            position: relative;
        }
        
        .left-column {
            width: 40%; 
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: flex-start;
            margin-top: 0mm;
        }
        
        .right-column {
            width: 60%;
            display: flex;
            flex-direction: column;
            justify-content: flex-start;
            padding-left: 2mm;
            padding-right: 2mm;
            margin-top: 1mm;
            position: relative;
        }
        
        .qr-container {
            display: flex;
            flex-direction: column;
            align-items: center;
            margin-bottom: 1mm;
        }
        
        .qr-container svg {
            width: 22mm;
            height: 20mm;
        }
        
        .min-max-container {
            display: flex;
            justify-content: space-around;
            width: 80%;
            margin-top: -2mm;
        }
        
        .min-max-values {
            display: flex;
            flex-direction: column;
            align-items: center;
            width: 40%;
        }
        
        .min-max-values span {
            font-size: 9pt;
            text-align: center;
            margin-bottom: 0.5mm;
        }
        
        .item-details {
            display: flex;
            flex-direction: column;
            justify-content: flex-start;
            height: 100%;
            width: 100%;
            margin-top: -1mm;
            position: relative;
        }
        
        .address {
            font-size: 10pt;
            margin-bottom: -2mm;
            overflow: hidden;
            max-height: 6mm;
            width: 100%;
            font-weight: bold;
        }
        
        .kode-barang {
            font-size: 10pt;
            font-weight: bold;
            margin-bottom: -2mm;
            text-align: left;
            width: 100%;
        }
        
        .nama-barang {
            font-size: 10pt;
            margin-bottom: 1mm;
            overflow: hidden;
            max-height: 13mm;
            width: 100%;
            line-height: 1.2;
        }
        
        .uom-container {
            position: absolute;
            bottom: 0;
            right: 0;
            background: rgba(0, 0, 0, 0.1);
            padding: 1mm 2mm;
            border-radius: 2mm;
        }
        
        .uom-text {
            font-size: 9pt;
            font-weight: bold;
            color: #000;
        }
        
        /* Hide non-print elements when printing */
        @media print {
            .no-print {
                display: none;
            }
            
            html, body {
                width: 60mm;
                height: 30mm;
            }
        }
    </style>          
</head>
<body>
    @yield('content')
    
    <div class="no-print" style="position: fixed; bottom: 10px; left: 0; width: 100%; text-align: center; background: white; padding: 10px;">
        <button onclick="window.print()" style="padding: 5px 10px; background: #007bff; color: white; border: none; border-radius: 3px; margin-right: 5px;">Print</button>
        <button onclick="window.close()" style="padding: 5px 10px; background: #6c757d; color: white; border: none; border-radius: 3px;">Close</button>
    </div>
</body>
</html>