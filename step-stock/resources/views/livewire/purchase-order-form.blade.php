@php $rupiah = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.'); @endphp

<div>
    <div class="page-header d-print-none mb-3">
        <div class="row g-2 align-items-center">
            <div class="col">
                <ol class="breadcrumb breadcrumb-arrows mb-1">
                    <li class="breadcrumb-item"><a href="{{ route('pb-in.index') }}" wire:navigate>Permintaan Barang (PB)</a></li>
                    <li class="breadcrumb-item active">Buat PO</li>
                </ol>
                <h2 class="page-title">Buat Purchase Order</h2>
            </div>
            <div class="col-auto ms-auto">
                <a href="{{ route('pb-in.index') }}" class="btn" wire:navigate><i class="fas fa-arrow-left me-2"></i> Kembali</a>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <div class="row">
                <div class="col-sm-6 col-lg-3"><div class="detail-label">Nomor PB</div><div class="detail-nilai">{{ $pb->nomor_pb }}</div></div>
                <div class="col-sm-6 col-lg-3"><div class="detail-label">Tanggal</div><div class="detail-nilai">{{ \Carbon\Carbon::parse($pb->tanggal_pengajuan)->translatedFormat('d F Y') }}</div></div>
                <div class="col-sm-6 col-lg-3"><div class="detail-label">Diajukan oleh</div><div class="detail-nilai">{{ $pb->createdBy->name ?? '-' }}</div></div>
                <div class="col-sm-6 col-lg-3"><div class="detail-label">Disetujui oleh</div><div class="detail-nilai">{{ $pb->approvedBy->name ?? '-' }}</div></div>
                @if ($pb->catatan)
                    <div class="col-12"><div class="detail-label">Catatan PB</div><div class="detail-nilai mb-0">{{ $pb->catatan }}</div></div>
                @endif
            </div>
        </div>
    </div>

    @if ($jenisPo->isEmpty())
        <div class="alert alert-danger">Belum ada Jenis Barang yang memiliki Kode PO. Atur di menu Jenis Barang.</div>
    @endif

    @forelse ($grup as $g => $grp)
        @php $n = \App\Livewire\PurchaseOrderForm::hitung($grp); @endphp
        <div class="card mb-3" wire:key="po-grup-{{ $grp['supplier_id'] }}">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-building me-2 text-secondary"></i>{{ $grp['nama'] }}</h3>
                <div class="card-actions"><span class="badge bg-blue-lt">{{ count($grp['items']) }} barang · {{ collect($grp['items'])->sum('qty') }} qty</span></div>
            </div>
            <div class="card-body">
                @error("grup.$g.supplier_id") <div class="alert alert-danger">{{ $message }}</div> @enderror
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label required">Jenis PO</label>
                        <select class="form-select @error("grup.$g.jenis_id") is-invalid @enderror" wire:model.live="grup.{{ $g }}.jenis_id">
                            <option value="">-- Pilih Jenis --</option>
                            @foreach ($jenisPo as $j)
                                <option value="{{ $j->id }}">{{ $j->jenis_barang }} ({{ $j->kode_po }})</option>
                            @endforeach
                        </select>
                        @error("grup.$g.jenis_id") <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <div class="form-hint">
                            Nomor PO otomatis: <strong>{{ $jenisPo->firstWhere('id', (int) $grp['jenis_id'])?->preview_po ?? '-' }}</strong> (final saat disimpan)
                        </div>
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table card-table table-vcenter table-app">
                    <thead>
                        <tr>
                            <th>Barang</th>
                            <th class="text-center">Stok</th>
                            <th class="text-center">Jumlah PB</th>
                            <th style="width: 110px">Qty PO</th>
                            <th style="width: 170px">Harga Satuan</th>
                            <th class="text-end">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($grp['items'] as $i => $it)
                            <tr wire:key="po-item-{{ $it['pb_detail_id'] }}">
                                <td>
                                    <div class="fw-medium">{{ $it['nama'] }}</div>
                                    <div class="small text-secondary">{{ $it['kode'] }}</div>
                                </td>
                                <td class="text-center">{{ $it['stok'] }}</td>
                                <td class="text-center">{{ $it['jumlah_pb'] }}</td>
                                <td>
                                    <input type="number" min="1" max="{{ $it['jumlah_pb'] }}" class="form-control form-control-sm @error("grup.$g.items.$i.qty") is-invalid @enderror"
                                        wire:model.live.debounce.400ms="grup.{{ $g }}.items.{{ $i }}.qty">
                                    @error("grup.$g.items.$i.qty") <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </td>
                                <td>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text">Rp</span>
                                        <input type="text" inputmode="decimal" x-mask:dynamic="$money($input, ',', '.', 3)" class="form-control @error("grup.$g.items.$i.harga") is-invalid @enderror"
                                            wire:model.live.debounce.400ms="grup.{{ $g }}.items.{{ $i }}.harga">
                                    </div>
                                </td>
                                <td class="col-angka text-nowrap fw-medium">{{ $rupiah((float) $it['qty'] * (\App\Livewire\PurchaseOrderForm::angka($it['harga']) ?? 0)) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="card-body border-top">
                <div class="row g-4">
                    {{-- Approval --}}
                    <div class="col-lg-7">
                        <div class="fw-medium mb-1"><i class="fas fa-signature me-2 text-secondary"></i>Approval</div>
                        <div class="small text-secondary mb-2">Opsional. Bila kosong, dipakai approval default saat print. Role diambil dari data person.</div>
                        @foreach ($grp['approvals'] as $a => $dept)
                            <div class="d-flex gap-2 mb-2" wire:key="po-apr-{{ $g }}-{{ $a }}">
                                <span class="avatar avatar-sm bg-secondary-lt">{{ $a + 1 }}</span>
                                <select class="form-select form-select-sm" wire:model="grup.{{ $g }}.approvals.{{ $a }}">
                                    <option value="">Pilih person</option>
                                    @foreach ($departments as $d)
                                        <option value="{{ $d->id }}">{{ $d->name }} - {{ $d->nama_departemen }}</option>
                                    @endforeach
                                </select>
                                <button type="button" class="btn btn-sm btn-icon btn-ghost-danger" wire:click="hapusApproval({{ $g }}, {{ $a }})"><i class="fas fa-times"></i></button>
                            </div>
                        @endforeach
                        <button type="button" class="btn btn-sm btn-outline-primary" wire:click="tambahApproval({{ $g }})"><i class="fas fa-plus me-1"></i> Tambah Person Approval</button>
                    </div>

                    {{-- Ringkasan nilai --}}
                    <div class="col-lg-5">
                        <div class="card bg-light border-0">
                            <div class="card-body">
                                <div class="d-flex justify-content-between mb-2"><span>Total</span><span>{{ $rupiah($n['total']) }}</span></div>
                                <div class="d-flex justify-content-between align-items-center mb-2 gap-2">
                                    <div class="input-group input-group-sm" style="max-width: 140px">
                                        <span class="input-group-text">Disc</span>
                                        <input type="number" min="0" max="100" step="0.01" class="form-control" wire:model.live.debounce.400ms="grup.{{ $g }}.diskon">
                                        <span class="input-group-text">%</span>
                                    </div>
                                    <span class="text-danger">- {{ $rupiah($n['diskon']) }}</span>
                                </div>
                                <div class="d-flex justify-content-between mb-2"><span>Subtotal</span><span>{{ $rupiah($n['subtotal']) }}</span></div>
                                <div class="d-flex justify-content-between align-items-center mb-2 gap-2">
                                    <div class="input-group input-group-sm" style="max-width: 140px">
                                        <span class="input-group-text">VAT</span>
                                        <input type="number" min="0" max="100" step="0.01" class="form-control" wire:model.live.debounce.400ms="grup.{{ $g }}.vat">
                                        <span class="input-group-text">%</span>
                                    </div>
                                    <span>{{ $rupiah($n['vat']) }}</span>
                                </div>
                                <hr class="my-2">
                                <div class="d-flex justify-content-between h3 mb-0"><span>Grand Total</span><span>{{ $rupiah($n['grand']) }}</span></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="card"><div class="empty"><p class="empty-title">Tidak ada barang yang sesuai dengan supplier yang dipilih</p></div></div>
    @endforelse

    @if ($grup)
        <div class="d-flex gap-2 mb-3">
            <a href="{{ route('pb-in.index') }}" class="btn ms-auto" wire:navigate>Batal</a>
            <button type="button" class="btn btn-primary" wire:loading.attr="disabled" wire:target="simpan"
                x-on:click="konfirmasi({ title: 'Buat Purchase Order?', text: @js(count($grup) . ' PO akan dibuat dengan status draft.'), confirmButtonText: 'Ya, Buat PO' }).then(ok => ok && $wire.simpan())">
                <span wire:loading wire:target="simpan" class="spinner-border spinner-border-sm me-2"></span>
                <i wire:loading.remove wire:target="simpan" class="fas fa-save me-2"></i>Buat Purchase Order
            </button>
        </div>
    @endif
</div>

@script
<script>
    $wire.on('po-notify', ({ icon, pesan }) => notifikasi(icon, pesan));
</script>
@endscript
