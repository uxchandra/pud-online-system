<div class="section-body pb-detail">
    <div class="row">
        <div class="col-12">
            <div class="card mb-1">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-2">
                            <strong>Nomor PB:</strong> {{ $pbIn->nomor_pb }}
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong>Status:</strong>
                            <span class="badge text-white bg-{{ $pbIn->status === 'pending' ? 'warning' : ($pbIn->status === 'approved' ? 'success' : 'danger') }}">
                                {{ ucfirst($pbIn->status) }}
                            </span>
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong>Tanggal Pengajuan:</strong> {{ \Carbon\Carbon::parse($pbIn->tanggal_pengajuan)->format('d F Y') }} | <span class="text-primary fw-bold">{{ \Carbon\Carbon::parse($pbIn->tanggal_pengajuan)->format('H:i') }}</span>
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong>Diajukan oleh:</strong> {{ $pbIn->createdBy->name ?? 'N/A' }}
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong>Approved by:</strong> {{ $pbIn->approvedBy->name ?? 'N/A' }}
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong>Approved at:</strong> {{ $pbIn->approved_at ? \Carbon\Carbon::parse($pbIn->approved_at)->format('d F Y H:i') : 'N/A' }}
                        </div>
                        @if($pbIn->catatan)
                        <div class="col-md-12 mb-3">
                            <strong>Catatan:</strong> {{ $pbIn->catatan }}
                        </div>
                        @endif
                        <div class="col-md-12 mb-3">
                            <strong>Keterangan:</strong> {{ $pbIn->keterangan }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- Detail Barang Section -->
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-vcenter table-app">
                            <thead>
                                <tr>
                                    <th style="width: 5%">No</th>
                                    <th style="width: 14%">Kode Barang</th>
                                    <th style="width: 31%">Nama Barang</th>
                                    <th class="text-center" style="width: 12%">Jumlah</th>
                                    <th style="width: 24%">Supplier</th>
                                    <th class="text-center" style="width: 14%">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($pbIn->details as $index => $detail)
                                <tr class="{{ 
                                    $detail->status === 'approved' ? 'table-success' : 
                                    ($detail->status === 'rejected' ? 'table-danger' : '') 
                                }}">
                                    <td>{{ $index + 1 }}</td>
                                    <td>{{ $detail->barang->kode }}</td>
                                    <td>{{ $detail->barang->nama_barang }}</td>
                                    <td class="text-center">
                                        {{ $detail->jumlah }}
                                        @if($detail->barang->uom)
                                            <span class="text-dark ms-1">{{ $detail->barang->uom }}</span>
                                        @endif
                                    </td>
                                    <td>{{ $detail->barang->supplier->nama ?? '-' }}</td>
                                    <td class="text-center">
                                        @if($detail->status === 'approved')
                                            <span class="badge bg-success text-white">
                                                <i class="fas fa-check me-1"></i>Disetujui
                                            </span>
                                        @elseif($detail->status === 'rejected')
                                            <span class="badge bg-danger text-white">
                                                <i class="fas fa-times me-1"></i>Ditolak
                                            </span>
                                        @else
                                            <span class="badge bg-warning text-white">
                                                <i class="fas fa-clock me-1"></i>Pending
                                            </span>
                                        @endif
                                        
                                        @if($detail->approved_at && in_array($detail->status, ['approved', 'rejected']))
                                        @endif
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            @if($pbIn->status === 'approved')
                @php
                    $approvedItems = $pbIn->details->where('status', 'approved');
                    $rejectedItems = $pbIn->details->where('status', 'rejected');
                @endphp
                
                @if($approvedItems->count() > 0)
                <!-- Purchase Order Section -->
                <div class="card">
                    <div class="card-body">
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle me-2"></i>
                            {{ $approvedItems->count() }} item telah disetujui dan siap untuk dibuat Purchase Order.
                        </div>
                        
                        <div class="mt-3">
                            <button type="button" class="btn btn-primary" onclick="createPurchaseOrder({{ $pbIn->id }})">
                                <i class="fas fa-file-invoice me-2"></i>
                                Buat Purchase Order
                            </button>
                            <small class="text-muted ms-2">
                                Hanya item yang disetujui yang akan dimasukkan dalam PO
                            </small>
                        </div>
                    </div>
                </div>
                @else
                <!-- All Items Rejected -->
                <div class="card">
                    <div class="card-header">
                        <h4>Status Approval</h4>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            Semua item dalam permintaan ini telah ditolak. Tidak ada Purchase Order yang dapat dibuat.
                        </div>
                    </div>
                </div>
                @endif
            @endif

            @if($pbIn->status === 'rejected')
            <!-- Rejection Info -->
            <div class="card">
                <div class="card-header">
                    <h4>Informasi Penolakan</h4>
                </div>
                <div class="card-body">
                    <div class="alert alert-danger">
                        <i class="fas fa-times-circle me-2"></i>
                        Permintaan barang ini telah ditolak.
                    </div>
                    
                    @if($pbIn->approved_at)
                    <p><strong>Ditolak oleh:</strong> {{ $pbIn->approvedBy->name ?? 'N/A' }}</p>
                    <p><strong>Ditolak pada:</strong> {{ \Carbon\Carbon::parse($pbIn->approved_at)->format('d F Y H:i') }}</p>
                    @endif
                </div>
            </div>
            @endif
        </div>
    </div>
</div>

<style>
.pb-detail .table-success {
    background-color: rgba(40, 167, 69, 0.1) !important;
}

.pb-detail .table-danger {
    background-color: rgba(220, 53, 69, 0.1) !important;
}

.pb-detail .badge {
    font-size: 0.75em;
}

.pb-detail .card-title {
    margin-bottom: 0.5rem;
    font-size: 0.9rem;
}

.pb-detail .bg-light .card-body {
    border-radius: 0.25rem;
}

.pb-detail .header-action .badge {
    font-size: 0.7rem;
}
</style>