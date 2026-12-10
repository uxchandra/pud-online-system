@php use App\Helpers\RoleHelper; @endphp
{{-- Isi detail satu permintaan (dipakai modal detail di komponen Livewire OrderTable) --}}
<div>
<!-- Informasi Detail Permintan - Tampilan Desktop dan Mobile -->
<div class="row">
    <div class="col-md-6">
        <p><strong>Requester :</strong> {{ $order->requester->name ?? $order->requester_name ?? 'External Request' }}</p>
        <p><strong>Department :</strong> {{ $order->department->kode }}</p>
        <p><strong>Status :</strong> 
            @if($order->status === 'Pending')
                <span class="text-warning fw-bold">{{ $order->status }}</span>
            @elseif($order->status === 'Approved by Kadiv')
                <span class="text-info fw-bold">{{ $order->status }}</span>
            @elseif($order->status === 'Approved by Kagud')
                <span class="text-success fw-bold">{{ $order->status }}</span>
            @elseif($order->status === 'Rejected')
                <span class="text-danger fw-bold">{{ $order->status }}</span>
            @elseif($order->status === 'Ready')
                <span class="text-primary fw-bold">{{ $order->status }}</span>
            @elseif($order->status === 'Completed')
                <span class="text-dark fw-bold">{{ $order->status }}</span>
            @else
                {{ $order->status }}
            @endif
        </p>
    </div>
    <div class="col-md-6">
        <p><strong>Tanggal Request :</strong> 
            {{ $order->created_at->translatedFormat('d F Y') }} | 
            <span class="text-primary fw-bold">{{ $order->created_at->translatedFormat('H:i') }}</span>
        </p>
        <p><strong>Approved by :</strong> 
            @if($order->tanggal_approve_kadiv && $order->approvedByKadiv)
                {{ $order->approvedByKadiv?->name ?? 'N/A' }} | 
                {{ \Carbon\Carbon::parse($order->tanggal_approve_kadiv)->translatedFormat('d F Y') }} | 
                <span class="text-primary fw-bold">
                    {{ \Carbon\Carbon::parse($order->tanggal_approve_kadiv)->translatedFormat('H:i') }}
                </span>
            @else
                -
            @endif
        </p>
        <p><strong>
            @if($order->status === 'Rejected')
                Rejected by :
            @else
                Approved by :
            @endif
        </strong> 
            @if($order->tanggal_approve_kagud && $order->approvedByKagud)
                {{ $order->approvedByKagud?->name ?? 'N/A' }} | 
                {{ \Carbon\Carbon::parse($order->tanggal_approve_kagud)->translatedFormat('d F Y') }} | 
                <span class="fw-bold {{ $order->status === 'Rejected' ? 'text-danger' : 'text-primary' }}">
                    {{ \Carbon\Carbon::parse($order->tanggal_approve_kagud)->translatedFormat('H:i') }}
                </span>
            @else
                -
            @endif
        </p>
    </div>
</div>

{{-- Catatan penggunaan, ditampilkan di laporan permintaan department --}}
@if ($tampilCatatan ?? false)
<div class="row mb-3">
    <div class="col-12">
        <p><strong>Ket. Penggunaan :</strong> {{ $order->catatan ?: 'Tidak ada catatan' }}</p>
    </div>
</div>
@endif

<!-- Tabel Detail Permintaan - Versi Desktop -->
<div class="table-responsive d-none d-md-block">
    <table class="table table-bordered table-vcenter table-app">
        <thead>
            <tr>
                <th>No</th>
                <th>Nama Barang</th>
                <th>Quantity</th>
                @if (RoleHelper::canSeeHarga())
                    <th>Harga</th>
                    <th>Subtotal</th>
                @endif
                <th>Keterangan</th>
                <th>Status</th>
                <th>Catatan</th>
            </tr>
        </thead>
        <tbody>
            @foreach($order->orderItems as $itemIndex => $item)
                <tr>
                    <td>{{ $itemIndex + 1 }}</td>
                    <td>{{ $item->barang->nama_barang }}</td>
                    <td>
                        {{ $item->quantity }}
                        @if($item->barang->uom)
                            <span class="text-dark ms-1">{{ $item->barang->uom }}</span>
                        @endif
                    </td>
                    @if (RoleHelper::canSeeHarga())
                        <td>{{ number_format($item->price, 0, ',', '.') }}</td>
                        <td>
                            @php
                                // Logika untuk menampilkan subtotal:
                                // 1. Tampilkan subtotal untuk semua item kecuali yang di-reject
                                // 2. Jika is_approved === 0 (false/rejected) -> tampilkan tanda - dengan strikethrough
                                
                                $showSubtotal = true;
                                $isRejected = ($item->is_approved === 0 || $item->is_approved === false);
                            @endphp
                            
                            @if($isRejected)
                                <span class="text-muted text-decoration-line-through">
                                    {{ number_format($item->price * $item->quantity, 0, ',', '.') }}
                                </span>
                            @else
                                {{ number_format($item->price * $item->quantity, 0, ',', '.') }}
                            @endif
                        </td>
                    @endif
                    <td>{{ $item->keterangan ?? '-' }}</td>
                    <td>
                        @if($item->is_approved === null)
                            @if(in_array($order->status, ['Approved by Kagud', 'Rejected', 'Ready', 'Completed']))
                                <span class="badge bg-warning text-white">Not Processed</span>
                            @else
                                <span class="badge bg-warning text-white">Pending</span>
                            @endif
                        @elseif($item->is_approved == 1)
                            <span class="badge bg-success text-white">Approved</span>
                        @else
                            <span class="badge bg-danger text-white">Rejected</span>
                        @endif
                    </td>
                    <td>
                        @if($item->reject_reason)
                            <span class="text-danger">{{ $item->reject_reason }}</span>
                        @else
                            <span class="text-muted">-</span>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

<!-- Tampilan Mobile untuk Detail Permintaan -->
<div class="d-block d-md-none">
    <div class="list-group">
        @foreach($order->orderItems as $itemIndex => $item)
            <div class="list-group-item p-2">
                <div class="d-flex justify-content-between align-items-center">
                    <span class="badge bg-secondary text-white me-2">{{ $itemIndex + 1 }}</span>
                    <h6 class="mb-0 text-truncate flex-grow-1">{{ $item->barang->nama_barang }}</h6>
                </div>
                <div class="d-flex justify-content-end mt-1 flex-wrap">
                    @if (RoleHelper::canSeeHarga())
                        <span class="badge bg-primary text-white me-2 mb-1">Harga: Rp {{ number_format($item->price, 0, ',', '.') }}</span>
                        @php
                            $isRejected = ($item->is_approved === 0 || $item->is_approved === false);
                        @endphp
                        @if($isRejected)
                            <span class="badge bg-secondary text-white me-2 mb-1 text-decoration-line-through">Subtotal: Rp {{ number_format($item->price * $item->quantity, 0, ',', '.') }}</span>
                        @else
                            <span class="badge bg-success text-white me-2 mb-1">Subtotal: Rp {{ number_format($item->price * $item->quantity, 0, ',', '.') }}</span>
                        @endif
                    @endif
                    <span class="badge bg-primary text-white me-2 mb-1">
                        Qty: {{ $item->quantity }}
                        @if($item->barang->uom)
                            {{ $item->barang->uom }}
                        @endif
                    </span>
                    <span class="badge bg-info text-white me-2 mb-1">Keterangan: {{ $item->keterangan ?? '-' }}</span>
                    <span class="badge text-white me-2 mb-1 {{ $item->is_approved === null ? 'bg-warning' : ($item->is_approved == 1 ? 'bg-success' : 'bg-danger') }}">
                        Status: 
                        @if($item->is_approved === null)
                            @if(in_array($order->status, ['Approved by Kagud', 'Rejected', 'Ready', 'Completed']))
                                Not Processed
                            @else
                                Pending
                            @endif
                        @elseif($item->is_approved == 1)
                            Approved
                        @else
                            Rejected
                        @endif
                    </span>
                    @if($item->reject_reason)
                        <span class="badge bg-danger text-white me-2 mb-1">Catatan: {{ $item->reject_reason }}</span>
                    @else
                        <span class="badge bg-secondary text-white me-2 mb-1">Catatan: -</span>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</div>

<!-- Total Cost -->
@if (RoleHelper::canSeeHarga())
    <div class="mt-3 fs-3 fw-bold">
        Total: <span class="text-green">Rp {{ number_format($order->total_cost, 0, ',', '.') }}</span>
    </div>
@endif
</div>
