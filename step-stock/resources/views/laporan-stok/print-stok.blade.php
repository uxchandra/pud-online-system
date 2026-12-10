<!DOCTYPE html>
<html>
<head>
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
            margin-bottom: 10px;
            font-size: 18px;
        }
        .description {
            text-align: center;
            color: #7f8c8d;
            margin-bottom: 20px;
            font-size: 14px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        th, td {
            padding: 10px;
            text-align: center;
            border-bottom: 1px solid #ecf0f1;
        }
        th {
            background-color: #3498db;
            color: white;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 11px;
        }
        th:nth-child(2), td:nth-child(2) { /* Kolom Kode Barang */
            width: 20%;
        }
        th:nth-child(5), td:nth-child(5) { /* Kolom Nama Supplier */
            width: 25%;
        }
        tbody td {
            font-size: 11px;
        }
        tr:nth-child(even) {
            background-color: #f8f9fa;
        }
        tr:hover {
            background-color: #e8ecef;
        }
        .footer {
            position: fixed;
            bottom: 20px;
            right: 20px;
            font-size: 12px;
            color: #7f8c8d;
        }
    </style>
</head>
<body>
    <div class="header">
        <?php
            $imagePath = public_path('images/logo.png');
            $imageData = base64_encode(file_get_contents($imagePath));
            $imageMime = mime_content_type($imagePath);
        ?>
        <img src="data:{{ $imageMime }};base64,{{ $imageData }}" alt="Logo Perusahaan">
        <div class="company-info">
            <h1>PT. Sari Takagi Elok Produk</h1>
            <p>Jl. Science Boulevard Blok A1B Kawasan Industri Jababeka V, Cikarang Pusat, Bekasi</p>
        </div>
    </div>

    <div class="content">
        <h2>Laporan Stok</h2>
        <p class="description">
            Keterangan: {{ $selectedOption === 'minimum' ? 'Mencapai Batas ' . ucfirst($selectedOption) : ucfirst($selectedOption) }}
            @if($selectedSupplier !== 'semua')
                | Supplier: {{ \App\Models\Supplier::find($selectedSupplier)->nama ?? 'Tidak diketahui' }}
            @endif
            @if(isset($selectedJenis) && $selectedJenis !== 'semua')
                | Jenis: {{ \App\Models\Jenis::find($selectedJenis)->jenis_barang ?? 'Tidak diketahui' }}
            @endif
        </p>
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Kode Barang</th>
                    <th>Nama Barang</th>
                    <th>Stok</th>
                    {{-- <th>Nama Supplier</th> --}}
                    <th>Address</th>
                    <th>Actual</th>
                </tr>
            </thead>
            <tbody>
                @foreach($barangs as $index => $barang)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $barang->kode }}</td>
                    <td>{{ $barang->nama_barang }}</td>
                    <td>{{ $barang->stok }}</td>
                    {{-- <td>{{ $barang->supplier ? $barang->supplier->nama : 'Tidak ada supplier' }}</td> --}}
                    <td>{{ $barang->address }}</td>
                    <td></td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="footer">
        Dicetak pada: {{ date('d M Y') }}
    </div>
</body>
</html>