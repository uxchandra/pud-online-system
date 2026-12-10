<!DOCTYPE html>
<html>
<head>
    <title>Laporan Permintaan Barang</title>
    <style>
        body {
            font-family: 'Arial', sans-serif;
            margin: 0;
            padding: 20px;
            color: #333;
        }
        .header {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
            border-bottom: 2px solid #2c3e50;
            padding-bottom: 10px;
        }
        .header img {
            max-width: 100px;
            margin-right: 20px;
        }
        .header .company-info {
            flex-grow: 1;
        }
        .header h1 {
            margin: 0;
            color: #2c3e50;
            font-size: 20px;
        }
        .header p {
            margin: 2px 0;
            font-size: 12px;
            color: #7f8c8d;
        }
        .content {
            margin: 0 auto;
            max-width: 1000px;
        }
        h2 {
            text-align: center;
            color: #2c3e50;
            margin-bottom: 20px;
            font-size: 18px;
        }
        .description {
            text-align: center;
            color: #7f8c8d;
            margin-bottom: 20px;
            font-size: 14px;
        }
        .periode {
            text-align: center;
            margin-bottom: 20px;
            font-size: 14px;
            color: #7f8c8d;
        }
        .department-info {
            text-align: center;
            margin-bottom: 20px;
            font-size: 12px;
            color: #2c3e50;
            background-color: #ecf0f1;
            padding: 10px;
            border-radius: 5px;
        }
        .data-section {
            margin-bottom: 20px;
            page-break-inside: avoid;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            border: 1px solid #bdc3c7;
        }
        th, td {
            padding: 8px 12px;
            text-align: left;
            border: 1px solid #bdc3c7;
        }
        th {
            background-color: #f8f9fa;
            color: #2c3e50;
            font-weight: bold;
            font-size: 11px;
            text-transform: uppercase;
        }
        tbody td {
            font-size: 11px;
        }
        tr:nth-child(even) {
            background-color: #f8f9fa;
        }
        .footer {
            position: fixed;
            bottom: 20px;
            right: 20px;
            font-size: 12px;
            color: #7f8c8d;
        }
        .no-data {
            text-align: center;
            color: #7f8c8d;
            font-style: italic;
            padding: 20px;
        }
    </style>
</head>
<body>
    <div class="header">
        <?php
            $imagePath = public_path('images/logo.png');
            if (file_exists($imagePath)) {
                $imageData = base64_encode(file_get_contents($imagePath));
                $imageMime = mime_content_type($imagePath);
            }
        ?>
        @if(isset($imageData))
            <img src="data:{{ $imageMime }};base64,{{ $imageData }}" alt="Logo Perusahaan">
        @endif
        <div class="company-info">
            <h1>PT. Sari Takagi Elok Produk</h1>
            <p>Jl. Science Boulevard Blok A1B Kawasan Industri Jababeka V, Cikarang Pusat, Bekasi</p>
        </div>
    </div>

    <div class="content">
        <h2>Laporan Permintaan Barang</h2>
        
        @if($tanggalMulai && $tanggalSelesai)
            <p class="periode">
                Periode: {{ \Carbon\Carbon::parse($tanggalMulai)->format('d F Y') }} - 
                        {{ \Carbon\Carbon::parse($tanggalSelesai)->format('d F Y') }}
            </p>
        @endif

        @if($selectedDepartment)
            <div class="department-info">
                <strong>Department:</strong> {{ $selectedDepartment->kode }}
            </div>
        @endif

        @if(count($groupedData) > 0)
            @foreach($groupedData as $tanggal => $departments)
                @foreach($departments as $departmentName => $items)
                    <div class="data-section">
                        <table>
                            <thead>
                                <tr>
                                    <th width="15%">Tanggal</th>
                                    <th width="15%">Department</th>
                                    <th width="55%">Nama Barang</th>
                                    <th width="15%">Jumlah</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($items as $index => $item)
                                    <tr>
                                        @if($index === 0)
                                            <td rowspan="{{ count($items) }}">{{ $tanggal }}</td>
                                            <td rowspan="{{ count($items) }}">{{ $departmentName }}</td>
                                        @endif
                                        <td>{{ $item['nama_barang'] }}</td>
                                        <td style="text-align: center;">{{ $item['quantity'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endforeach
            @endforeach
        @else
            <div class="no-data">
                <h3>Tidak ada data permintaan barang</h3>
                <p>Tidak ditemukan data permintaan barang untuk kriteria yang dipilih.</p>
                @if($tanggalMulai && $tanggalSelesai)
                    <p>Periode: {{ \Carbon\Carbon::parse($tanggalMulai)->format('d F Y') }} - {{ \Carbon\Carbon::parse($tanggalSelesai)->format('d F Y') }}</p>
                @endif
                @if($selectedDepartment)
                    <p>Department: {{ $selectedDepartment->kode }} - {{ $selectedDepartment->nama_departemen }}</p>
                @endif
            </div>
        @endif
    </div>

    <div class="footer">
        Dicetak pada: {{ \Carbon\Carbon::now()->format('d F Y, H:i') }} WIB
    </div>
</body>
</html>