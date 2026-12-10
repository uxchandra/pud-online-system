@php
    // Mode scan permintaan: barang yang di-approve, dicari berdasarkan kode di browser (tanpa request)
    $dimintaPerKode = $itemDiminta->filter(fn ($oi) => $oi->barang)->mapWithKeys(fn ($oi) => [
        mb_strtolower(trim($oi->barang->kode)) => \App\Livewire\BarangKeluarForm::dataBarang($oi->barang) + [
            'oi' => $oi->id, 'diminta' => (int) $oi->quantity,
        ],
    ]);
@endphp

{{-- Daftar barang yang discan dikelola Alpine di browser: scan/hapus/ubah jumlah instan,
     jumlah terikat ke barang (bukan posisi baris). Server hanya untuk cari kode (manual), reject, dan simpan. --}}
<div x-data="{
    modeOrder: {{ Js::from((bool) $order) }},
    diminta: {{ Js::from($dimintaPerKode) }},
    items: [],
    kode: '',
    mencari: false,
    saving: false,
    errors: {},

    fokusScan() { this.$nextTick(() => document.getElementById('keranjang_kode')?.focus()); },
    qtyDiscan(id) { return this.items.find((it) => it.id == id)?.qty || 0; },
    err(i) { return (this.errors['items.' + i + '.qty'] || [])[0] || ''; },

    // Barang yang sama cukup menambah jumlah; barang baru di paling atas
    tambah(b) {
        const ada = this.items.find((it) => it.id == b.id);
        if (ada) ada.qty = (parseInt(ada.qty) || 0) + 1;
        else this.items.unshift({ id: b.id, kode: b.kode, nama: b.nama, stok: b.stok, uom: b.uom, address: b.address, qty: 1 });
        this.errors = {};
    },
    hapus(id) {
        this.items = this.items.filter((it) => it.id != id);
        this.errors = {};
    },
    gagal(pesan) {
        notifikasi('error', pesan).then(() => this.fokusScan());
    },

    async scan() {
        const kode = this.kode.trim();
        this.kode = '';
        if (!kode) { notifikasi('warning', 'Masukkan kode barang!').then(() => this.fokusScan()); return; }

        if (this.modeOrder) {
            const b = this.diminta[kode.toLowerCase()];
            if (!b) return this.gagal(`Kode ${kode} tidak ada dalam request ini.`);
            if ($wire.ditolak[b.oi] !== undefined) return this.gagal(`Barang ${b.nama} sudah di-reject.`);
            this.tambah(b);
        } else {
            this.mencari = true;
            const b = await $wire.cariKode(kode);
            this.mencari = false;
            if (!b) return this.gagal('Barang tidak ditemukan.');
            this.tambah(b);
        }
        this.fokusScan();
    },

    async simpan() {
        this.saving = true;
        $wire.items = this.items.map((it) => ({ id: it.id, qty: it.qty }));
        try {
            await $wire.simpan();
        } finally {
            this.saving = false;
            this.errors = $wire.$errors.messages() || {};
        }
    },
}" x-init="fokusScan()" @barang-keluar-ditolak.window="if ($event.detail.barangId) hapus($event.detail.barangId)">
    <x-ui.page-header judul="Tambah Barang Keluar">
        <x-slot:aksi>
            @if ($order)
                <a href="{{ route('orders.manageRejection', $order->id) }}" class="btn btn-warning" wire:navigate>
                    <i class="fas fa-times me-2"></i> Reject Items
                </a>
            @endif
            @unless (auth()->user()->hasAnyRole('admin scanner'))
                <a href="{{ $order ? route('orders.index') : route('barang-keluar.index') }}" class="btn btn-dark" wire:navigate>
                    <i class="fas fa-arrow-left me-2"></i> Kembali
                </a>
            @endunless
        </x-slot:aksi>
    </x-ui.page-header>

    {{-- Scan & tanggal --}}
    <div class="card mb-3">
        <div class="card-body">
            <form @submit.prevent="scan()" class="mb-3">
                <div class="input-group input-group-lg bk-scan">
                    <input type="text" id="keranjang_kode" class="form-control" x-model="kode" autocomplete="off" autofocus placeholder="Scan/Input Kode">
                    <button type="submit" class="btn btn-dark" title="Tambah" :disabled="mencari">
                        <span x-show="mencari" x-cloak class="spinner-border spinner-border-sm"></span>
                        <i x-show="!mencari" class="fas fa-barcode"></i>
                    </button>
                </div>
            </form>

            @unless ($order)
                {{-- Barang keluar manual: bisa juga cari nama/kode barang --}}
                <div class="mb-3" wire:ignore>
                    <select id="bk_cari" class="form-select" style="width: 100%" x-init="
                        $($el).select2({
                            width: '100%',
                            placeholder: 'Atau cari nama / kode barang...',
                            allowClear: true,
                            language: { noResults: () => 'Barang tidak ditemukan', searching: () => 'Mencari...' },
                            ajax: {
                                delay: 250,
                                transport: (params, sukses, gagal) => $wire.cariBarang(params.data.term || '').then((hasil) => sukses({ results: hasil })).catch(gagal),
                                processResults: (data) => data,
                            },
                        }).on('select2:select', (e) => { tambah(e.params.data); $($el).val(null).trigger('change'); fokusScan(); });
                    "></select>
                </div>
            @endunless

            <input type="date" class="form-control form-control-lg bk-tanggal" value="{{ $tanggal_keluar }}" readonly>

            @unless ($order)
                <textarea class="form-control mt-2 @error('catatan') is-invalid @enderror" rows="2" wire:model="catatan"
                    placeholder="Masukkan keterangan/alasan barang keluar tanpa request by sistem"></textarea>
                @error('catatan') <div class="invalid-feedback">{{ $message }}</div> @enderror
            @endunless
        </div>
    </div>

    {{-- Detail request yang sudah di-approve --}}
    @if ($order)
        <div class="card mb-3">
            <div class="card-body">
                <h3 class="bk-judul">Detail Request yang Sudah Di-approve</h3>

                @if ($itemDiminta->isEmpty())
                    <div class="alert alert-warning mb-0">
                        <i class="fas fa-exclamation-triangle me-2"></i> Tidak ada barang yang di-approve untuk order ini.
                    </div>
                @else
                    <div class="bk-request">
                        @foreach ($itemDiminta as $oi)
                            @php
                                $b = $oi->barang;
                                $tolak = $ditolak[$oi->id] ?? null;
                            @endphp
                            <div class="bk-request-row {{ $tolak ? 'bk-ditolak' : '' }}" wire:key="oi-{{ $oi->id }}">
                                {{-- Mobile (handheld scanner): nama & kode di atas, angka dalam 3 kotak sejajar --}}
                                <div class="d-md-none">
                                    <div class="d-flex align-items-start gap-2">
                                        <div class="flex-fill" style="min-width: 0">
                                            <div class="bk-nama">{{ $b->nama_barang ?? '-' }}</div>
                                            <div class="bk-kode-m">{{ $b->kode ?? '-' }}</div>
                                            <div class="bk-lokasi small"><i class="fas fa-map-marker-alt me-1"></i>{{ $b->address ?? '-' }}</div>
                                        </div>
                                        @if ($tolak)
                                            <button type="button" class="btn btn-sm btn-outline-secondary flex-shrink-0" wire:click="batalTolak({{ $oi->id }})">
                                                <i class="fas fa-undo me-1"></i> Batal
                                            </button>
                                        @else
                                            <button type="button" class="btn btn-sm btn-danger flex-shrink-0"
                                                wire:click="bukaTolak({{ $oi->id }})" onclick="$('#tolak_item_modal').modal('show')">
                                                <i class="fas fa-times me-1"></i> Reject
                                            </button>
                                        @endif
                                    </div>

                                    <div class="bk-angka">
                                        <div><div class="bk-label">Stok</div><span class="badge bk-badge bk-badge-stok">{{ $b->stok ?? 0 }}</span></div>
                                        <div><div class="bk-label">Jumlah</div><span class="badge bk-badge bk-badge-jumlah">{{ $oi->quantity }}</span></div>
                                        <div><div class="bk-label">UOM</div><span class="badge bk-badge bk-badge-uom">{{ $b->uom ?? '-' }}</span></div>
                                    </div>

                                    @if ($tolak)
                                        <span class="badge bg-red text-white mt-2">Reject: {{ $tolak }}</span>
                                    @else
                                        <span class="badge text-white mt-2" x-show="qtyDiscan({{ $oi->barang_id }}) > 0" x-cloak
                                            :class="qtyDiscan({{ $oi->barang_id }}) == {{ (int) $oi->quantity }} ? 'bg-green' : 'bg-yellow'"
                                            x-text="'Discan ' + qtyDiscan({{ $oi->barang_id }}) + ' / {{ (int) $oi->quantity }}'"></span>
                                    @endif
                                </div>

                                {{-- Desktop --}}
                                <div class="row align-items-center g-2 d-none d-md-flex">
                                    <div class="col-12 col-md-3">
                                        <div class="bk-nama">{{ $b->nama_barang ?? '-' }}</div>
                                        <div class="bk-lokasi"><i class="fas fa-map-marker-alt me-1"></i>{{ $b->address ?? '-' }}</div>
                                        @if ($tolak)
                                            <span class="badge bg-red text-white mt-1">Reject: {{ $tolak }}</span>
                                        @else
                                            {{-- Progres scan (dihitung di browser) --}}
                                            <span class="badge text-white mt-1" x-show="qtyDiscan({{ $oi->barang_id }}) > 0" x-cloak
                                                :class="qtyDiscan({{ $oi->barang_id }}) == {{ (int) $oi->quantity }} ? 'bg-green' : 'bg-yellow'"
                                                x-text="'Discan ' + qtyDiscan({{ $oi->barang_id }}) + ' / {{ (int) $oi->quantity }}'"></span>
                                        @endif
                                    </div>
                                    <div class="col-6 col-md-2 text-center">
                                        <div class="bk-label">Kode</div>
                                        <div class="bk-kode">{{ $b->kode ?? '-' }}</div>
                                    </div>
                                    <div class="col-md-1 text-center d-none d-md-block">
                                        <div class="bk-label">Min</div>
                                        <div>{{ $b->stok_minimum ?? '-' }}</div>
                                    </div>
                                    <div class="col-md-1 text-center d-none d-md-block">
                                        <div class="bk-label">Max</div>
                                        <div>{{ $b->stok_maximum ?: '-' }}</div>
                                    </div>
                                    <div class="col-4 col-md-1 text-center">
                                        <div class="bk-label">Stok</div>
                                        <span class="badge bk-badge bk-badge-stok">{{ $b->stok ?? 0 }}</span>
                                    </div>
                                    <div class="col-4 col-md-1 text-center">
                                        <div class="bk-label">Jumlah</div>
                                        <span class="badge bk-badge bk-badge-jumlah">{{ $oi->quantity }}</span>
                                    </div>
                                    <div class="col-4 col-md-1 text-center">
                                        <div class="bk-label">UOM</div>
                                        <span class="badge bk-badge bk-badge-uom">{{ $b->uom ?? '-' }}</span>
                                    </div>
                                    <div class="col-6 col-md-2 text-center text-md-end">
                                        @if ($tolak)
                                            <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="batalTolak({{ $oi->id }})">
                                                <i class="fas fa-undo me-1"></i> Batal Reject
                                            </button>
                                        @else
                                            <button type="button" class="btn btn-sm btn-danger"
                                                wire:click="bukaTolak({{ $oi->id }})" onclick="$('#tolak_item_modal').modal('show')">
                                                <i class="fas fa-times me-1"></i> Reject
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- Barang yang sudah discan (dirender Alpine; wire:ignore supaya tidak ditimpa render ulang Livewire) --}}
    <div class="card mb-3">
        <div class="card-body" wire:ignore>
            <h3 class="bk-judul">Barang Di-scan</h3>

            <template x-for="(it, i) in items" :key="it.id">
                <div class="card bk-scan-card mb-2">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <div class="fw-bold text-red" x-text="it.nama"></div>
                            <button type="button" class="btn btn-sm btn-danger btn-icon" title="Hapus" @click="hapus(it.id); fokusScan()">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                        <div class="row">
                            <div class="col-6 col-md-4">
                                <div class="bk-label">Kode:</div>
                                <div class="mb-1" x-text="it.kode"></div>
                            </div>
                            <div class="col-6 col-md-4">
                                <div class="bk-label">Address:</div>
                                <div class="mb-1" x-text="it.address || '-'"></div>
                            </div>
                            <div class="col-12 col-md-4">
                                <div class="bk-label">Stok:</div>
                                <div class="mb-1" x-text="it.stok"></div>
                            </div>
                        </div>
                        <label class="bk-label" :for="'qty_' + it.id">Jumlah:</label>
                        <div class="input-group input-group-sm">
                            <input type="number" min="1" class="form-control" :id="'qty_' + it.id" x-model.number="it.qty"
                                :class="{ 'is-invalid': err(i) }" @keydown.enter.prevent="$el.blur(); fokusScan()">
                            <span class="input-group-text" x-text="it.uom || '-'"></span>
                        </div>
                        <div class="text-danger small mt-1" x-show="err(i)" x-text="err(i)"></div>
                    </div>
                </div>
            </template>

            <div class="text-center text-secondary py-3" x-show="!items.length">
                <i class="fas fa-barcode fa-2x mb-2 d-block"></i>Belum ada barang yang discan.
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <button type="button" class="btn btn-primary w-100" @click="simpan()" :disabled="saving">
                <span x-show="saving" x-cloak class="spinner-border spinner-border-sm me-2"></span>
                Simpan
            </button>
        </div>
    </div>

    @if ($order)
        <x-ui.modal id="tolak_item_modal" judul="Reject Item" submit="tolakItem">
                @php $itemTolak = $order->orderItems->firstWhere('id', (int) $tolakItemId); @endphp
                <p class="mb-3">Barang: <strong>{{ $itemTolak?->barang?->nama_barang ?? '-' }}</strong></p>
                <label class="form-label required">Alasan Penolakan</label>
                <select class="form-select @error('tolakAlasan') is-invalid @enderror" wire:model.live="tolakAlasan">
                    <option value="">Pilih alasan...</option>
                    @foreach (\App\Livewire\BarangKeluarForm::ALASAN_TOLAK as $a)
                        <option value="{{ $a }}">{{ $a }}</option>
                    @endforeach
                    <option value="Lainnya">Lainnya (ketik manual)</option>
                </select>
                @error('tolakAlasan') <div class="invalid-feedback">{{ $message }}</div> @enderror
                @if ($tolakAlasan === 'Lainnya')
                    <input type="text" class="form-control mt-2" maxlength="255" wire:model="tolakAlasanLain" placeholder="Tulis alasan penolakan">
                @endif
    
                <x-slot:footer>
                    <button type="button" class="btn" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger">Reject Item</button>
                </x-slot:footer>
            </x-ui.modal>
    @endif

    <style>
        .bk-judul { font-size: 1.05rem; font-weight: 400; color: var(--tblr-secondary); margin-bottom: 1rem; }
        .bk-label { font-size: .8rem; color: var(--tblr-secondary); }
        .bk-request { border: 1px solid var(--tblr-border-color); border-radius: var(--tblr-border-radius); box-shadow: var(--tblr-box-shadow-sm, 0 1px 2px rgba(0,0,0,.05)); padding: .5rem; }
        .bk-request-row { padding: .6rem .75rem; border-bottom: 1px solid var(--tblr-border-color); transition: transform .2s ease, box-shadow .2s ease; }
        .bk-request-row:nth-child(odd) { background: var(--tblr-bg-surface-secondary, #f8f9fa); }
        .bk-request-row:last-child { border-bottom: 0; }
        .bk-request-row:hover { transform: translateX(3px); box-shadow: 0 2px 4px rgba(0,0,0,.1); }
        .bk-request-row.bk-ditolak { opacity: .55; }
        .bk-nama { font-weight: 700; font-size: 1rem; color: var(--tblr-body-color); }
        .bk-lokasi { color: var(--tblr-body-color); }
        .bk-kode { font-weight: 700; font-size: 1rem; }
        .bk-badge { font-size: .9rem; padding: .35rem .7rem; color: #fff; min-width: 2.5rem; }
        .bk-badge-stok { background: var(--tblr-azure, #4299e1); }
        .bk-badge-jumlah { background: #1d3b4e; }
        .bk-badge-uom { background: #343a5c; }
        .bk-kode-m { font-weight: 600; font-size: .9rem; color: var(--tblr-secondary); }
        .bk-angka { display: grid; grid-template-columns: repeat(3, 1fr); gap: .5rem; margin-top: .6rem; text-align: center; }
        .bk-angka > div { background: var(--tblr-bg-surface, #fff); border: 1px solid var(--tblr-border-color); border-radius: var(--tblr-border-radius); padding: .35rem .25rem .45rem; }
        .bk-angka .bk-badge { min-width: 3rem; }
        @media (max-width: 767.98px) {
            .bk-request { padding: 0; }
            .bk-request-row:hover { transform: none; box-shadow: none; }
        }
        .bk-scan-card { border-left: 3px solid var(--tblr-red) !important; }
        .bk-scan .form-control { font-size: 1rem; }
        .bk-tanggal { background-color: var(--tblr-bg-surface-secondary, #e9ecef); }
    </style>
</div>

@script
<script>
    $wire.on('barang-keluar-ditolak', () => {
        $('#tolak_item_modal').modal('hide');
        notifikasi('success', 'Item ditandai untuk di-reject.');
    });

    // Error dari server saat simpan (jumlah tidak sesuai, barang belum discan, stok kurang, dll)
    $wire.on('keranjang-notify', ({ icon, pesan }) => notifikasi(icon, pesan).then(() => document.getElementById('keranjang_kode')?.focus()));
</script>
@endscript
