<!DOCTYPE html>
<html>
<head>
    <title>Surat Jalan - {{ $pbToSupplier->nomor_transaksi }}</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 20px; }
        .header { text-align: center; margin-bottom: 30px; }
        .title { font-size: 24px; font-weight: bold; margin-bottom: 5px; }
        .subtitle { font-size: 16px; margin-bottom: 20px; }
        .detail-container { display: flex; justify-content: space-between; margin-bottom: 20px; }
        .detail-box { width: 48%; }
        .detail-title { font-weight: bold; margin-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 30px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        .signature-container { display: flex; justify-content: space-between; margin-top: 50px; }
        .signature-box { width: 30%; text-align: center; }
        .signature-line { height: 70px; }
        @media print {
            body { margin: 0; }
            @page { margin: 2cm; }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="title">SURAT JALAN</div>
        <div class="subtitle">{{ $pbToSupplier->nomor_transaksi }}</div>
    </div>
    
    <div class="detail-container">
        <div class="detail-box">
            <div class="detail-title">Detail Pengiriman:</div>
            <p>No. Transaksi: {{ $pbToSupplier->nomor_transaksi }}</p>
            <p>Tanggal Kirim: {{ $datetime->format('d F Y H:i') }}</p>
            <p>Status: {{ ucfirst($pbToSupplier->status) }}</p>
        </div>
        <div class="detail-box">
            <div class="detail-title">Supplier:</div>
            <p>Nama: {{ $pbToSupplier->supplier->nama ?? 'N/A' }}</p>
            <p>Alamat: {{ $pbToSupplier->supplier->alamat ?? 'N/A' }}</p>
            <p>Telepon: {{ $pbToSupplier->supplier->telepon ?? 'N/A' }}</p>
        </div>
    </div>
    
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Kode Barang</th>
                <th>Nama Barang</th>
                <th>Jumlah Dikirim</th>
            </tr>
        </thead>
        <tbody>
            @foreach($deliveryItems as $index => $item)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>{{ $item['barang']->kode }}</td>
                <td>{{ $item['barang']->nama_barang }}</td>
                <td>{{ $item['jumlah_dikirim'] }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    
    <div class="signature-container">
        <div class="signature-box">
            <p>Dikirim oleh:</p>
            <div class="signature-line"></div>
            <p>(_______________)</p>
            <p>Supplier</p>
        </div>
        <div class="signature-box">
            <p>Diterima oleh:</p>
            <div class="signature-line"></div>
            <p>(_______________)</p>
            <p>Admin Gudang</p>
        </div>
        <div class="signature-box">
            <p>Mengetahui:</p>
            <div class="signature-line"></div>
            <p>(_______________)</p>
            <p>Kepala Gudang</p>
        </div>
    </div>
    
    <script>
        window.onload = function() {
            window.print();
        }
    </script>
</body>
</html>