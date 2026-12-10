@php
    use App\Helpers\RoleHelper;
    use App\Services\OrderService;

    $gudang = in_array($role, ['admin gudang', 'kepala gudang']);

    // Aksi yang tersedia untuk satu order, dipakai tabel desktop & daftar mobile
    $aksiOrder = function ($order) use ($role, $userDeptIds, $gudang) {
        $aksesDept = in_array($order->department_id, $userDeptIds);
        $bypass = in_array($order->department->kode ?? '', OrderService::BYPASS_DEPARTMENTS);
        $s = $order->status;

        $bisaEdit = $role === 'superadmin'
            || (in_array($role, ['admin divisi', 'kepala divisi']) && in_array($s, ['Pending', 'Approved by Kadiv']) && $aksesDept);

        return [
            'edit'     => $bisaEdit,
            'hapus'    => $bisaEdit,
            'approve'  => ($s === 'Pending' && $role === 'kepala divisi' && $aksesDept && !$bypass)
                       || ($s === 'Pending' && $role === 'kepala gudang' && $bypass)
                       || ($s === 'Approved by Kadiv' && $role === 'kepala gudang'),
            'print'    => ($s === 'Approved by Kadiv' && $role === 'admin gudang')
                       || (in_array($s, ['Approved by Kagud', 'Completed']) && $gudang),
            'reject'   => $s === 'Approved by Kagud' && $role === 'admin gudang',
            'scan'     => $s === 'Approved by Kagud' && in_array($role, ['admin gudang', 'admin scanner']),
            'complete' => $s === 'Ready' && $role === 'admin gudang',
            'return'   => ($s === 'Ready' && $role === 'admin gudang') || ($s === 'Completed' && $gudang),
        ];
    };
@endphp

<div>
    <x-ui.page-header judul="Permintaan Barang" pretitle="Transaksi Out">
        <x-slot:aksi>
            @if ($role !== 'admin scanner')
                <a href="{{ route('orders.create') }}" class="btn btn-primary" wire:navigate>
                    <i class="fas fa-plus me-2"></i> Buat Permintaan
                </a>
            @endif
        </x-slot:aksi>
    </x-ui.page-header>

    <x-ui.tabel-card :paginator="$orders" target="search, perPage, statusFilter, gotoPage, nextPage, previousPage, delete, complete">
        <x-slot:toolbar>
            <x-ui.toolbar cari="Cari departemen / status / tanggal...">
                @if (in_array($role, ['kepala gudang', 'admin gudang', 'superadmin']))
                    <select class="form-select form-select-sm w-auto" wire:model.live="statusFilter">
                        <option value="">Semua Status</option>
                        @foreach (['Pending', 'Approved by Kadiv', 'Approved by Kagud', 'Rejected', 'Ready', 'Completed'] as $status)
                            <option value="{{ $status }}">{{ $status }}</option>
                        @endforeach
                    </select>
                @endif
            </x-ui.toolbar>
        </x-slot:toolbar>

        {{-- Desktop: tabel --}}
        <table class="table card-table table-vcenter table-app d-none d-md-table">
            <thead>
                <tr>
                    <th class="w-1">No</th>
                    <th>Tanggal</th>
                    @if ($showDepartmentColumn)
                        <th>Departemen</th>
                    @endif
                    <th>Item</th>
                    <th>Status</th>
                    <th>Keterangan</th>
                    <th class="w-1 text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($orders as $order)
                    @php $aksi = $aksiOrder($order); @endphp
                    <tr wire:key="order-{{ $order->id }}">
                        <td class="text-secondary">{{ $orders->firstItem() + $loop->index }}</td>
                        <td class="text-nowrap">
                            {{ $order->tanggal_order->translatedFormat('d M Y') }}
                            <div class="small text-secondary">{{ $order->created_at->format('H:i') }}</div>
                        </td>
                        @if ($showDepartmentColumn)
                            <td class="fw-medium">{{ $order->department->kode ?? '-' }}</td>
                        @endif
                        <td>{{ $order->order_items_count }}</td>
                        <td class="text-nowrap"><x-ui.status-badge :status="$order->status" /></td>
                        <td style="min-width: 200px" class="text-secondary">{{ $order->keterangan }}</td>
                        <td>
                            <div class="btn-list flex-nowrap justify-content-end">
                                <button type="button" class="btn btn-sm btn-icon btn-ghost-secondary" title="Detail"
                                    wire:click="showDetail({{ $order->id }})" onclick="bukaModalOrder('detail')">
                                    <i class="fas fa-eye"></i>
                                </button>
                                @if ($aksi['approve'])
                                    <button type="button" class="btn btn-sm btn-icon btn-ghost-success" title="Approve"
                                        wire:click="openApprove({{ $order->id }})" onclick="bukaModalOrder('approve')">
                                        <i class="fas fa-check"></i>
                                    </button>
                                @endif
                                @if ($aksi['scan'])
                                    <a href="{{ route('orders.scan', $order->id) }}" wire:navigate class="btn btn-sm btn-icon btn-ghost-primary" title="Scan"><i class="fas fa-barcode"></i></a>
                                @endif
                                @if ($aksi['complete'])
                                    <button type="button" class="btn btn-sm btn-icon btn-ghost-success" title="Selesaikan"
                                        x-on:click="konfirmasi({ title: 'Selesaikan permintaan ini?', confirmButtonText: 'Ya, Selesaikan' }).then(ok => ok && $wire.complete({{ $order->id }}))">
                                        <i class="fas fa-check-double"></i>
                                    </button>
                                @endif
                                @if ($aksi['print'])
                                    <a href="{{ route('orders.print', $order->id) }}" class="btn btn-sm btn-icon btn-ghost-secondary" target="_blank" title="Print Struk"><i class="fas fa-print"></i></a>
                                @endif
                                @if ($aksi['reject'])
                                    <a href="{{ route('orders.manageRejection', $order->id) }}" wire:navigate class="btn btn-sm btn-icon btn-ghost-danger" title="Tolak Item"><i class="fas fa-times"></i></a>
                                @endif
                                @if ($aksi['return'])
                                    <a href="{{ route('orders.return', $order->id) }}" wire:navigate class="btn btn-sm btn-icon btn-ghost-secondary" title="Return Barang"><i class="fas fa-undo"></i></a>
                                @endif
                                @if ($aksi['edit'])
                                    <a href="{{ route('orders.edit', $order->id) }}" wire:navigate class="btn btn-sm btn-icon btn-ghost-primary" title="Edit"><i class="fas fa-pen"></i></a>
                                @endif
                                @if ($aksi['hapus'])
                                    <button type="button" class="btn btn-sm btn-icon btn-ghost-danger" title="Hapus"
                                        x-on:click="konfirmasiHapus('Hapus permintaan ini?', 'Budget dan stok terkait akan dikembalikan.').then(ok => ok && $wire.delete({{ $order->id }}))">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-secondary py-5">
                            {{ trim($search) !== '' || $statusFilter !== '' ? 'Tidak ada permintaan yang sesuai filter' : 'Belum ada data permintaan barang' }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        {{-- Mobile: daftar --}}
        <div class="list-group list-group-flush d-md-none">
            @forelse ($orders as $order)
                @php $aksi = $aksiOrder($order); @endphp
                <div class="list-group-item" wire:key="order-card-{{ $order->id }}">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="fw-medium">
                                {{ $order->created_at->translatedFormat('d M Y, H:i') }}
                                @if ($showDepartmentColumn) · {{ $order->department->kode ?? '-' }} @endif
                            </div>
                            <div class="small text-secondary">{{ $order->order_items_count }} item · {{ Str::limit($order->keterangan, 40) }}</div>
                        </div>
                        <x-ui.status-badge :status="$order->status" />
                    </div>
                    <div class="btn-list mt-2">
                        <button type="button" class="btn btn-sm" wire:click="showDetail({{ $order->id }})" onclick="bukaModalOrder('detail')">Detail</button>
                        @if ($aksi['approve'])
                            <button type="button" class="btn btn-sm btn-success" wire:click="openApprove({{ $order->id }})" onclick="bukaModalOrder('approve')">Approve</button>
                        @endif
                        @if ($aksi['scan'])
                            <a href="{{ route('orders.scan', $order->id) }}" wire:navigate class="btn btn-sm btn-primary">Scan</a>
                        @endif
                        @if ($aksi['complete'])
                            <button type="button" class="btn btn-sm btn-success"
                                x-on:click="konfirmasi({ title: 'Selesaikan permintaan ini?', confirmButtonText: 'Ya, Selesaikan' }).then(ok => ok && $wire.complete({{ $order->id }}))">Selesaikan</button>
                        @endif
                        @if ($aksi['print'])
                            <a href="{{ route('orders.print', $order->id) }}" class="btn btn-sm" target="_blank">Print</a>
                        @endif
                        @if ($aksi['reject'])
                            <a href="{{ route('orders.manageRejection', $order->id) }}" wire:navigate class="btn btn-sm btn-outline-danger">Tolak Item</a>
                        @endif
                        @if ($aksi['return'])
                            <a href="{{ route('orders.return', $order->id) }}" wire:navigate class="btn btn-sm">Return</a>
                        @endif
                        @if ($aksi['edit'])
                            <a href="{{ route('orders.edit', $order->id) }}" wire:navigate class="btn btn-sm">Edit</a>
                        @endif
                        @if ($aksi['hapus'])
                            <button type="button" class="btn btn-sm btn-outline-danger"
                                x-on:click="konfirmasiHapus('Hapus permintaan ini?', 'Budget dan stok terkait akan dikembalikan.').then(ok => ok && $wire.delete({{ $order->id }}))">Hapus</button>
                        @endif
                    </div>
                </div>
            @empty
                <div class="list-group-item text-center text-secondary py-5">
                    {{ trim($search) !== '' || $statusFilter !== '' ? 'Tidak ada permintaan yang sesuai filter' : 'Belum ada data permintaan barang' }}
                </div>
            @endforelse
        </div>
    </x-ui.tabel-card>

    {{-- Modal detail --}}
    <x-ui.modal id="order_detail_modal" judul="Detail Permintaan" ukuran="full">
        <div wire:loading.flex wire:target="showDetail" class="justify-content-center py-5">
            <div class="spinner-border text-primary" role="status"></div>
        </div>
        <div wire:loading.remove wire:target="showDetail">
            @if ($detailOrder)
                @include('orders._detail_body', ['order' => $detailOrder])
            @endif
        </div>

        <x-slot:footer>
            <button type="button" class="btn" data-bs-dismiss="modal">Tutup</button>
        </x-slot:footer>
    </x-ui.modal>

    {{-- Modal approve --}}
    <x-ui.modal id="order_approve_modal" :judul="$role === 'kepala gudang' ? 'Persetujuan Gudang' : 'Persetujuan Permintaan'" ukuran="full">
        <div wire:loading.flex wire:target="openApprove" class="justify-content-center py-5">
            <div class="spinner-border text-primary" role="status"></div>
        </div>

        @if ($approveOrder)
            @php
                $o = $approveOrder;
                $pilihItem = $role === 'kepala gudang';
                $semuaItem = $o->orderItems->pluck('id')->map(fn ($id) => (string) $id)->values();
            @endphp
            {{-- Kepala gudang: centang = disetujui; yang tidak dicentang wajib diberi alasan --}}
            <div wire:loading.remove wire:target="openApprove" wire:key="order-approve-{{ $o->id }}" id="order_approve_isi"
                x-data="{ items: @js($semuaItem), alasan: {}, semua: @js($semuaItem) }">
                @if ($pilihItem)
                    <div class="alert alert-info">Centang barang yang disetujui. Barang yang tidak dicentang wajib diberi alasan penolakan.</div>
                @else
                    <div class="alert alert-info">Setujui permintaan ini?</div>
                @endif

                <div class="row">
                    <div class="col-md-3">
                        <div class="detail-label">Requester</div>
                        <div class="detail-nilai">{{ $o->requester->name ?? $o->requester_name ?? 'External Request' }}</div>
                    </div>
                    <div class="col-md-3">
                        <div class="detail-label">Departemen</div>
                        <div class="detail-nilai">{{ $o->department->kode ?? '-' }}</div>
                    </div>
                    <div class="col-md-3">
                        <div class="detail-label">Tanggal Request</div>
                        <div class="detail-nilai">{{ $o->created_at->translatedFormat('d F Y, H:i') }}</div>
                    </div>
                    <div class="col-md-3">
                        <div class="detail-label">Disetujui Kadiv</div>
                        <div class="detail-nilai">
                            @if ($o->tanggal_approve_kadiv && $o->approvedByKadiv)
                                {{ $o->approvedByKadiv->name }} · {{ \Carbon\Carbon::parse($o->tanggal_approve_kadiv)->translatedFormat('d M Y, H:i') }}
                            @else
                                -
                            @endif
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="table-responsive">
                        <table class="table card-table table-vcenter table-app">
                            <thead>
                                <tr>
                                    @if ($pilihItem)
                                        <th class="w-1">
                                            <input type="checkbox" class="form-check-input m-0" title="Pilih semua"
                                                :checked="items.length === semua.length" @change="items = $event.target.checked ? [...semua] : []">
                                        </th>
                                    @endif
                                    <th class="w-1">No</th>
                                    <th>Nama Barang</th>
                                    <th class="text-end">Qty</th>
                                    @if (RoleHelper::canSeeHarga())
                                        <th class="text-end">Harga</th>
                                        <th class="text-end">Subtotal</th>
                                    @endif
                                    <th>Keterangan</th>
                                    @if ($pilihItem)
                                        <th style="min-width: 220px">Alasan Penolakan</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($o->orderItems as $item)
                                    <tr @if ($pilihItem) :class="{ 'baris-dipilih': items.includes('{{ $item->id }}') }" @endif>
                                        @if ($pilihItem)
                                            <td><input type="checkbox" class="form-check-input m-0" value="{{ $item->id }}" x-model="items"></td>
                                        @endif
                                        <td class="text-secondary">{{ $loop->iteration }}</td>
                                        <td>{{ $item->barang->nama_barang ?? '-' }}</td>
                                        <td class="col-angka text-nowrap">{{ $item->quantity }} {{ $item->barang->uom ?? '' }}</td>
                                        @if (RoleHelper::canSeeHarga())
                                            <td class="col-angka text-nowrap">Rp {{ number_format($item->barang->price ?? 0, 0, ',', '.') }}</td>
                                            <td class="col-angka text-nowrap">Rp {{ number_format(($item->barang->price ?? 0) * $item->quantity, 0, ',', '.') }}</td>
                                        @endif
                                        <td>{{ $item->keterangan ?? '-' }}</td>
                                        @if ($pilihItem)
                                            <td>
                                                <input type="text" class="form-control form-control-sm" placeholder="Wajib diisi" maxlength="255"
                                                    x-show="!items.includes('{{ $item->id }}')" x-model="alasan['{{ $item->id }}']">
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                @if (RoleHelper::canSeeHarga())
                    <div class="mt-3">
                        <span class="text-secondary">Total:</span>
                        <span class="fw-bold fs-3">Rp {{ number_format($o->total_cost, 0, ',', '.') }}</span>
                        @if ($pilihItem)
                            <div class="small text-secondary">Total dihitung ulang berdasarkan barang yang disetujui.</div>
                        @endif
                    </div>
                @endif
            </div>
        @endif

        <x-slot:footer>
            <button type="button" class="btn btn-link link-secondary" data-bs-dismiss="modal">Batal</button>
            @if ($approveOrder)
                <button type="button" class="btn btn-success ms-auto" wire:key="order-approve-tombol-{{ $approveOrder->id }}"
                    wire:loading.attr="disabled" wire:target="approve"
                    @if ($role === 'kepala gudang')
                        x-on:click="(() => { const d = Alpine.$data(document.getElementById('order_approve_isi')); prosesApprovalGudang(d.items, d.semua, d.alasan); })()"
                    @else
                        x-on:click="$wire.approve()"
                    @endif>
                    <span wire:loading wire:target="approve" class="spinner-border spinner-border-sm me-2"></span>
                    {{ $role === 'kepala gudang' ? 'Proses Persetujuan' : 'Setujui' }}
                </button>
            @endif
        </x-slot:footer>
    </x-ui.modal>
</div>

@script
<script>
    const modalOrder = {
        detail: '#order_detail_modal',
        approve: '#order_approve_modal',
    };

    // Modal langsung dibuka saat tombol diklik, tanpa menunggu respon server
    window.bukaModalOrder = (modal) => {
        $(modalOrder[modal]).modal('show');
    };

    $(modalOrder.detail).on('hidden.bs.modal', () => { $wire.detailId = null; });
    $(modalOrder.approve).on('hidden.bs.modal', () => { $wire.approveId = null; });

    $wire.on('order-modal', ({ modal, action }) => {
        $(modalOrder[modal]).modal(action);
    });

    $wire.on('order-notify', ({ icon, message }) => notifikasi(icon, message));

    // Kepala gudang: barang yang tidak dicentang wajib diberi alasan penolakan
    window.prosesApprovalGudang = (items, semua, alasan) => {
        const ditolak = semua.filter((id) => !items.includes(id));
        if (ditolak.some((id) => !(alasan[id] || '').trim())) {
            notifikasi('warning', 'Alasan penolakan wajib diisi untuk barang yang tidak disetujui.');
            return;
        }

        let text;
        if (items.length === 0) text = `Semua ${ditolak.length} barang akan ditolak.`;
        else if (ditolak.length === 0) text = `Semua ${items.length} barang akan disetujui.`;
        else text = `${items.length} barang disetujui, ${ditolak.length} barang ditolak.`;

        konfirmasi({
            title: items.length === 0 ? 'Tolak semua barang?' : 'Proses persetujuan?',
            text: text,
            icon: items.length === 0 ? 'warning' : 'question',
            confirmButtonText: 'Ya, Proses'
        }).then((ok) => {
            if (!ok) return;
            const reasons = {};
            ditolak.forEach((id) => reasons[id] = alasan[id].trim());
            $wire.approve(items, reasons);
        });
    };

    // Polling: cek penanda perubahan (ringan, tanpa render); render ulang tabel hanya kalau ada perubahan.
    // Dilewati saat tab tidak aktif atau ada modal terbuka.
    let versiTerakhir = @js($versiAwal);
    const timer = setInterval(async () => {
        if (!$wire.$el.isConnected) return clearInterval(timer); // sudah pindah halaman
        if (document.visibilityState !== 'visible' || document.querySelector('.modal.show')) return;

        const versi = await $wire.versi();
        if (versi !== versiTerakhir) {
            await $wire.$refresh();
        }
        versiTerakhir = versi;
    }, {{ $pollingMs }});
</script>
@endscript
