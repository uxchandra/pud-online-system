{{-- Purchase Order Detail Content --}}
<div class="row po-detail">
    {{-- Header Information --}}
    <div class="col-md-12 mb-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-bold text-white">
                    <i class="fas fa-file-invoice me-2"></i>
                    Informasi Purchase Order
                </h6>
                <div class="d-flex align-items-center">
                    @if($purchaseOrder->status == 'draft')
                        <span class="badge bg-white text-primary">Draft</span>
                    @elseif($purchaseOrder->status == 'sent')
                        <span class="badge bg-white text-primary">Sent</span>
                    @elseif($purchaseOrder->status == 'open')
                        <span class="badge bg-warning text-white">Open</span>
                    @elseif($purchaseOrder->status == 'partial')
                        <span class="badge bg-warning text-white">Partial</span>
                    @elseif($purchaseOrder->status == 'completed')
                        <span class="badge bg-success text-white">Completed</span>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-borderless table-sm">
                            <tr>
                                <td class="fw-semibold text-muted" style="width: 40%;">Nomor PO:</td>
                                <td class="fw-bold text-primary">{{ $purchaseOrder->nomor_po }}</td>
                            </tr>
                            <tr>
                                <td class="fw-semibold text-muted">Tanggal PO:</td>
                                <td>{{ \Carbon\Carbon::parse($purchaseOrder->tanggal_po)->translatedFormat('d F Y') }}</td>
                            </tr>
                            <tr>
                                <td class="fw-semibold text-muted">Jam PO:</td>
                                <td>{{ \Carbon\Carbon::parse($purchaseOrder->tanggal_po)->translatedFormat('H:i') }} WIB</td>
                            </tr>
                            <tr>
                                <td class="fw-semibold text-muted">Supplier:</td>
                                <td class="fw-semibold">{{ $purchaseOrder->supplier->nama ?? 'N/A' }}</td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-borderless table-sm">
                            <tr>
                                <td class="fw-semibold text-muted" style="width: 40%;">Status:</td>
                                <td>
                                    @if($purchaseOrder->status == 'draft')
                                        <span class="badge bg-secondary text-white px-2 py-1">Draft</span>
                                    @elseif($purchaseOrder->status == 'sent')
                                        <span class="badge bg-primary text-white px-2 py-1">Sent</span>
                                    @elseif($purchaseOrder->status == 'open')
                                        <span class="badge bg-warning text-white px-2 py-1">Open</span>
                                    @elseif($purchaseOrder->status == 'partial')
                                        <span class="badge bg-warning text-white px-2 py-1">Partial</span>
                                    @elseif($purchaseOrder->status == 'completed')
                                        <span class="badge bg-success text-white px-2 py-1">Completed</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td class="fw-semibold text-muted">Dibuat oleh:</td>
                                <td>{{ $purchaseOrder->createdBy->name ?? 'N/A' }}</td>
                            </tr>
                            <tr>
                                <td class="fw-semibold text-muted">Tanggal Dibuat:</td>
                                <td>{{ \Carbon\Carbon::parse($purchaseOrder->created_at)->translatedFormat('d F Y H:i') }} WIB</td>
                            </tr>
                            <tr>
                                <td class="fw-semibold text-muted">Total Item:</td>
                                <td>
                                    <span class="badge bg-info text-white">{{ $purchaseOrder->details->count() }} item</span>
                                    <span class="badge bg-secondary text-white ms-1">{{ $purchaseOrder->details->sum('jumlah') }} qty</span>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>
                
                {{-- PO Signed Document Section --}}
                @if($purchaseOrder->file_po_signed && in_array($purchaseOrder->status, ['sent', 'open', 'partial', 'completed']))
                    <div class="row mt-3">
                        <div class="col-12">
                                <div class="d-flex align-items-center justify-content-end">
                                    <div class="d-flex flex-column flex-md-row gap-2">
                                        <a href="{{ route('purchase-order.view-signed', $purchaseOrder->id) }}" 
                                           class="btn btn-outline-success btn-sm" 
                                           target="_blank">
                                            <i class="fas fa-eye me-1"></i>
                                            Lihat Dokumen PO
                                        </a>
                                    </div>
                                </div>
                        </div>
                    </div>
                @endif
                
                @if($purchaseOrder->catatan)
                    <div class="row mt-3">
                        <div class="col-12">
                            <div class="alert alert-info mb-0">
                                <h6 class="alert-heading">
                                    <i class="fas fa-sticky-note me-2"></i>Catatan:
                                </h6>
                                <p class="mb-0">{{ $purchaseOrder->catatan }}</p>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Detail Items --}}
    <div class="col-md-12">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-primary text-white">
                <h6 class="mb-0 fw-bold text-white">
                    <i class="fas fa-list me-2"></i>
                    Detail Barang
                </h6>
            </div>
            <div class="card-body p-0">
                @if($purchaseOrder->details && $purchaseOrder->details->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="px-3 py-3 text-center" style="width: 5%;">No</th>
                                    <th class="px-3 py-3" style="width: 15%;">Kode Barang</th>
                                    <th class="px-3 py-3" style="width: 30%;">Nama Barang</th>
                                    <th class="px-3 py-3 text-center" style="width: 10%;">Jumlah</th>
                                    <th class="px-3 py-3 text-center" style="width: 10%;">Dikirim</th>
                                    <th class="px-3 py-3 text-center" style="width: 10%;">Sisa</th>
                                    <th class="px-3 py-3 text-center" style="width: 10%;">Progress</th>
                                    <th class="px-3 py-3 text-center" style="width: 10%;">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($purchaseOrder->details as $index => $detail)
                                    @php
                                        $sisa = $detail->jumlah - $detail->jumlah_dikirim;
                                        $progress = $detail->jumlah > 0 ? ($detail->jumlah_dikirim / $detail->jumlah) * 100 : 0;
                                    @endphp
                                    <tr>
                                        <td class="px-3 py-3 text-center">{{ $index + 1 }}</td>
                                        <td class="px-3 py-3">
                                            <span class="fw-semibold text-primary">{{ $detail->barang->kode ?? 'N/A' }}</span>
                                        </td>
                                        <td class="px-3 py-3">
                                            <div>
                                                <span class="fw-semibold">{{ $detail->barang->nama_barang ?? 'N/A' }}</span>
                                                @if(isset($detail->barang->merk) && $detail->barang->merk)
                                                    <br><small class="text-muted">Merk: {{ $detail->barang->merk }}</small>
                                                @endif
                                                @if(isset($detail->barang->spek) && $detail->barang->spek)
                                                    <br><small class="text-muted">Spek: {{ $detail->barang->spek }}</small>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="px-3 py-3 text-center">
                                            <span class="badge bg-info text-white">{{ number_format($detail->jumlah) }}</span>
                                        </td>
                                        <td class="px-3 py-3 text-center">
                                            <span class="badge bg-success text-white">{{ number_format($detail->jumlah_dikirim) }}</span>
                                        </td>
                                        <td class="px-3 py-3 text-center">
                                            <span class="badge text-white {{ $sisa > 0 ? 'bg-warning' : 'bg-secondary' }}">
                                                {{ number_format($sisa) }}
                                            </span>
                                        </td>
                                        <td class="px-3 py-3 text-center">
                                            {{-- Label persen di atas batang (bukan di dalamnya) supaya tetap terbaca saat 0% --}}
                                            <div class="po-progress">
                                                <div class="progress" style="height: 20px;">
                                                    <div class="progress-bar {{ $progress == 100 ? 'bg-success' : 'bg-warning' }}"
                                                         role="progressbar"
                                                         style="width: {{ $progress }}%;"
                                                         aria-valuenow="{{ $progress }}"
                                                         aria-valuemin="0"
                                                         aria-valuemax="100"></div>
                                                </div>
                                                <span class="po-progress-label">{{ number_format($progress, 0) }}%</span>
                                            </div>
                                        </td>
                                        <td class="px-3 py-3 text-center">
                                            @if($detail->status == 'open')
                                                <span class="badge bg-warning text-white">Open</span>
                                            @elseif($detail->status == 'partial')
                                                <span class="badge bg-info text-white">Partial</span>
                                            @elseif($detail->status == 'completed')
                                                <span class="badge bg-success text-white">Completed</span>
                                            @else
                                                <span class="badge bg-secondary text-white">{{ ucfirst($detail->status) }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    
                    {{-- Summary Footer --}}
                    <div class="card-footer bg-light">
                        <div class="row">
                            <div class="col-md-4">
                                <small class="text-muted">Total Barang:</small>
                                <span class="fw-bold">{{ $purchaseOrder->details->count() }} item</span>
                            </div>
                            <div class="col-md-4">
                                <small class="text-muted">Total Quantity:</small>
                                <span class="fw-bold">{{ number_format($purchaseOrder->details->sum('jumlah')) }} qty</span>
                            </div>
                            <div class="col-md-4">
                                <small class="text-muted">Total Dikirim:</small>
                                <span class="fw-bold">{{ number_format($purchaseOrder->details->sum('jumlah_dikirim')) }} qty</span>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="text-center py-5">
                        <i class="fas fa-box-open fa-3x text-muted mb-3"></i>
                        <p class="text-muted mb-0">Tidak ada detail barang</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

{{-- Additional Styles --}}
<style>
    /* Hanya berlaku di dalam detail PO (dulu global dan ikut mengubah badge/tabel di halaman) */
    .po-detail .table-borderless td {
        border: none !important;
        padding: 0.25rem 0.75rem;
    }

    .po-detail .fw-semibold {
        font-weight: 600;
    }

    .po-detail .badge {
        font-size: 0.7rem;
        padding: 0.25rem 0.5rem;
    }

    .po-detail .card-header h6 {
        font-size: 0.95rem;
    }

    .po-detail .alert-heading {
        font-size: 0.9rem;
        margin-bottom: 0.5rem;
    }

    .po-detail .table td {
        vertical-align: middle;
        font-size: 0.85rem;
    }

    .po-detail .po-progress {
        position: relative;
    }

    .po-detail .po-progress .progress {
        background-color: var(--tblr-bg-surface-secondary, #e9ecef);
    }

    .po-detail .po-progress .progress-bar {
        transition: width 0.3s ease;
    }

    .po-detail .po-progress-label {
        position: absolute;
        inset: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.7rem;
        font-weight: 700;
        color: var(--tblr-body-color);
    }
</style>

<script>
    // Function untuk print PO yang sudah ditandatangani
    function printSignedPO(id) {
        // Buka dokumen di window baru dan trigger print
        const printWindow = window.open('/purchase-order/' + id + '/view-signed', '_blank');
        
        // Tunggu dokumen load, lalu trigger print
        printWindow.onload = function() {
            setTimeout(function() {
                printWindow.print();
            }, 1000); // Delay 1 detik untuk memastikan dokumen fully loaded
        };
    }
</script>