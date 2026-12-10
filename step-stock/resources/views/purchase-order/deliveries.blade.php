@extends('layouts.tabler')

@section('title', 'Riwayat Pengiriman PO')

@section('content')
    <div class="page-header d-print-none mb-3">
        <div class="row g-2 align-items-center">
            <div class="col">
                <ol class="breadcrumb breadcrumb-arrows mb-1">
                    <li class="breadcrumb-item"><a href="{{ route('purchase-order.index') }}">Purchase Order</a></li>
                    <li class="breadcrumb-item active">{{ $purchaseOrder->nomor_po }}</li>
                </ol>
                <h2 class="page-title">Riwayat Pengiriman</h2>
            </div>
            <div class="col-auto ms-auto">
                <div class="btn-list">
                    @if (auth()->user()->role->role === 'supplier' && in_array($purchaseOrder->status, ['sent', 'open', 'partial']))
                        <a href="{{ route('purchase-order.delivery-form', $purchaseOrder->id) }}" class="btn btn-primary"><i class="fas fa-truck me-2"></i> Input Pengiriman</a>
                    @endif
                    <a href="{{ route('purchase-order.index') }}" class="btn"><i class="fas fa-arrow-left me-2"></i> Kembali</a>
                </div>
            </div>
        </div>
    </div>

    <div class="row row-cards mb-3">
        <div class="col-sm-6 col-lg-3"><x-ui.stat judul="Supplier" :nilai="$purchaseOrder->supplier->nama ?? '-'" ikon="fas fa-building" warna="azure" /></div>
        <div class="col-sm-6 col-lg-3"><x-ui.stat judul="Status PO" :nilai="ucfirst($purchaseOrder->status)" ikon="fas fa-file-invoice" warna="primary" /></div>
        <div class="col-sm-6 col-lg-3"><x-ui.stat judul="Pengiriman" :nilai="$deliveryGroups->count()" ikon="fas fa-truck" warna="orange">surat jalan</x-ui.stat></div>
        <div class="col-sm-6 col-lg-3">
            <x-ui.stat judul="Qty Terkirim" :nilai="$deliveryGroups->sum('total_qty')" ikon="fas fa-boxes" warna="green">dari {{ number_format($purchaseOrder->details->sum('jumlah'), 0, ',', '.') }} qty order</x-ui.stat>
        </div>
    </div>

    @forelse ($deliveryGroups as $group)
        <div class="card mb-3">
            <div class="card-header">
                <div>
                    <h3 class="card-title"><i class="fas fa-file-alt me-2 text-secondary"></i>{{ $group['nomor_surat_jalan'] }}</h3>
                    <div class="small text-secondary">
                        {{ \Carbon\Carbon::parse($group['tanggal_pengiriman'])->translatedFormat('d F Y') }} · {{ $group['total_items'] }} item · {{ number_format($group['total_qty'], 0, ',', '.') }} qty
                    </div>
                </div>
                <div class="card-actions btn-list">
                    <span class="badge bg-green-lt">{{ ucfirst($group['status']) }}</span>
                    <a href="{{ route('purchase-order.delivery-note.print', [$purchaseOrder->id, base64_encode($group['nomor_surat_jalan'])]) }}" target="_blank" class="btn btn-sm">
                        <i class="fas fa-print me-1"></i> Print Surat Jalan
                    </a>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table card-table table-vcenter table-app">
                    <thead>
                        <tr>
                            <th class="w-1">No</th>
                            <th>Barang</th>
                            <th class="text-end">Qty Order</th>
                            <th class="text-end">Qty Kirim</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($group['deliveries'] as $delivery)
                            <tr>
                                <td class="text-secondary">{{ $loop->iteration }}</td>
                                <td>
                                    <div class="fw-medium">{{ $delivery->poDetail->barang->nama_barang ?? '-' }}</div>
                                    <div class="small text-secondary">{{ $delivery->poDetail->barang->kode ?? '-' }}</div>
                                </td>
                                <td class="col-angka">{{ number_format($delivery->poDetail->jumlah, 0, ',', '.') }}</td>
                                <td class="col-angka fw-bold">{{ number_format($delivery->jumlah_dikirim, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @empty
        <div class="card">
            <div class="empty">
                <div class="empty-icon"><i class="fas fa-truck fa-2x text-secondary"></i></div>
                <p class="empty-title">Belum ada pengiriman</p>
                <p class="empty-subtitle text-secondary">Pengiriman dari supplier untuk PO ini akan tampil di sini.</p>
            </div>
        </div>
    @endforelse
@endsection
