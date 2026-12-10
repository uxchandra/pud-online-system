<div>
    <x-ui.page-header :judul="$order ? 'Edit Permintaan Barang' : 'Buat Permintaan Barang'" pretitle="Permintaan Barang">
        <x-slot:aksi>
            <a href="{{ $dari === 'history' ? route('history-orders.index') : route('orders.index') }}" class="btn" wire:navigate>
                <i class="fas fa-arrow-left me-2"></i> Kembali
            </a>
        </x-slot:aksi>
    </x-ui.page-header>

    @if ($order && in_array($order->status, ['Ready', 'Completed']))
        <div class="alert alert-warning mb-3">
            <i class="fas fa-exclamation-triangle me-2"></i>
            Barang permintaan ini sudah keluar dari gudang ({{ $order->status }}). Perubahan item langsung mengubah stok dan data barang keluar.
        </div>
    @endif

    <div class="card">
        <div class="card-body">
            {{-- Department --}}
            @if ($order)
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label class="form-label">Department</label>
                        <div class="order-dept-box">
                            <i class="fas fa-building text-green me-2"></i>
                            <strong>{{ $order->department->kode ?? '-' }} - {{ $order->department->nama_departemen ?? '' }}</strong>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label required">Tanggal Permintaan</label>
                        <input type="datetime-local" class="form-control @error('tanggal_order') is-invalid @enderror" wire:model="tanggal_order">
                        @error('tanggal_order') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Catatan</label>
                        <input type="text" class="form-control" wire:model="catatan" placeholder="Opsional">
                    </div>
                </div>
            @elseif (count($departemen) > 1)
                <div class="mb-4">
                    <label class="form-label required">Department</label>
                    <select class="form-select @error('departmentId') is-invalid @enderror" wire:model="departmentId">
                        @foreach ($departemen as $d)
                            <option value="{{ $d['id'] }}">{{ $d['kode'] }} - {{ $d['nama'] }}{{ $d['is_primary'] ? ' (Primary)' : '' }}</option>
                        @endforeach
                    </select>
                    @error('departmentId') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    <div class="form-hint">Anda terdaftar di {{ count($departemen) }} department. Pilih department untuk permintaan ini.</div>
                </div>
            @elseif (count($departemen) === 1)
                <div class="mb-4">
                    <label class="form-label">Department</label>
                    <div class="order-dept-box">
                        <i class="fas fa-building text-green me-2"></i>
                        <strong class="fs-3">{{ $departemen[0]['kode'] }} - {{ $departemen[0]['nama'] }}</strong>
                        <span class="text-secondary ms-2">(Department Anda)</span>
                    </div>
                </div>
            @else
                <div class="alert alert-danger mb-4">Akun Anda belum terdaftar di department mana pun. Hubungi admin.</div>
            @endif

            {{-- Daftar barang: baris dikelola Alpine di browser (tambah/hapus/pilih barang tanpa menunggu server).
                 wire:ignore supaya baris tidak ditimpa saat Livewire merender ulang. --}}
            <div class="form-label mb-3">Daftar Barang yang Diminta</div>

            <div wire:ignore x-data="{
                rows: {{ Js::from($items) }},
                qtyLama: {{ Js::from(collect($items)->pluck('qty', 'id')->all()) }},
                lihatHarga: {{ Js::from($lihatHarga) }},
                errors: {},
                saving: false,

                init() {
                    if (!this.rows.length) this.tambah();
                },
                baris() {
                    return { rid: Math.random().toString(36).slice(2, 12), id: null, nama: '', text: '', stok: 0, uom: '', harga: 0, qty: 1, keterangan: '' };
                },
                tambah() {
                    this.rows.push(this.baris());
                },
                hapus(i) {
                    this.rows.splice(i, 1);
                    this.errors = {}; // indeks baris bergeser, pesan lama tidak relevan
                },
                err(i, field) {
                    return (this.errors['items.' + i + '.' + field] || [])[0] || '';
                },
                get estimasi() {
                    return this.rows.reduce((t, r) => t + (r.id ? (r.harga || 0) * (parseInt(r.qty) || 0) : 0), 0);
                },
                // Select2 'Cari Barang' per baris; data dari $wire.cariBarang (tanpa render ulang komponen)
                pasangSelect2(el, row) {
                    if (row.id) el.append(new Option(row.text || row.nama, row.id, true, true));
                    $(el).select2({
                        width: '100%',
                        placeholder: 'Cari Barang',
                        minimumInputLength: 0,
                        language: { noResults: () => 'Barang tidak ditemukan', searching: () => 'Mencari...' },
                        templateResult: (b) => {
                            if (!b.id || b.gambar === undefined) return b.text;
                            const img = b.gambar
                                ? `<img src='${b.gambar}' class='barang-thumb rounded border me-2' style='width:32px;height:32px;object-fit:cover' onerror='this.style.visibility=&quot;hidden&quot;'>`
                                : `<span class='avatar avatar-sm bg-secondary-lt me-2'><i class='fas fa-image'></i></span>`;
                            const isi = $(`<div class='d-flex align-items-center'>${img}</div>`).append($('<span>').text(b.text));
                            if (b.disabled) isi.append(`<span class='badge bg-secondary-lt ms-auto'>Sudah dipilih</span>`);
                            return isi;
                        },
                        ajax: {
                            delay: 250,
                            transport: (params, sukses, gagal) => $wire.cariBarang(params.data.term || '').then((hasil) => sukses({ results: hasil })).catch(gagal),
                            // Barang yang sudah dipilih di baris lain tampil redup & tidak bisa dipilih lagi
                            processResults: (data) => ({
                                results: data.results.map((b) => ({ ...b, disabled: this.rows.some((r) => r !== row && r.id == b.id) })),
                            }),
                        },
                    }).on('select2:select', (e) => this.pilih(el, row, e.params.data));
                },
                // Barang dipilih di Select2: isi baris langsung dari hasil pencarian
                pilih(el, row, b) {
                    let tolak = null;
                    if (this.qtyLama[b.id] === undefined && b.stok <= 0) tolak = `Barang '${b.nama}' tidak tersedia (stok 0).`;
                    else if (this.rows.some((r) => r !== row && r.id == b.id)) tolak = `Barang '${b.nama}' sudah ada di daftar. Ubah jumlahnya di baris tersebut.`;

                    if (tolak) {
                        notifikasi('error', tolak);
                        $(el).find('option').filter((_, o) => o.value != (row.id ?? '')).remove();
                        $(el).val(row.id ? String(row.id) : null).trigger('change.select2');
                        return;
                    }

                    Object.assign(row, { id: b.id, nama: b.nama, text: b.text, stok: b.stok, uom: b.uom, harga: b.harga, qty: row.qty || 1 });
                    delete this.errors['items.' + this.rows.indexOf(row) + '.id'];
                    this.$nextTick(() => { const q = document.getElementById('qty_' + row.rid); q?.focus(); q?.select(); });
                },
                async simpan() {
                    this.saving = true;
                    $wire.items = this.rows.map((r) => ({ rid: r.rid, id: r.id, qty: r.qty, keterangan: r.keterangan }));
                    try {
                        await $wire.simpan();
                    } finally {
                        this.saving = false;
                        this.errors = $wire.$errors.messages() || {};
                    }
                },
            }">
                <template x-if="errors['items']">
                    <div class="alert alert-danger py-2" x-text="errors['items'][0]"></div>
                </template>

                <template x-for="(row, i) in rows" :key="row.rid">
                    <div class="row g-3 mb-3 align-items-start">
                        <div class="col-md-5">
                            <label class="form-label fw-normal">Pilih Barang:</label>
                            <div><select class="form-select" style="width: 100%" x-init="pasangSelect2($el, row)"></select></div>
                            <div class="text-danger small mt-1" x-show="err(i, 'id')" x-text="err(i, 'id')"></div>
                        </div>

                        <div class="col-md-2">
                            <label class="form-label fw-normal">Jumlah:</label>
                            <div class="input-group">
                                <input type="number" min="1" class="form-control" :id="'qty_' + row.rid" :max="row.id && qtyLama[row.id] === undefined ? row.stok : null"
                                    :class="{ 'is-invalid': err(i, 'qty') }" x-model.number="row.qty" :disabled="!row.id"
                                    @keydown.enter.prevent="document.getElementById('ket_' + row.rid)?.focus()">
                                <span class="input-group-text" x-text="row.uom || '-'"></span>
                            </div>
                            <div class="text-danger small mt-1" x-show="err(i, 'qty')" x-text="err(i, 'qty')"></div>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-normal">Keterangan:</label>
                            <input type="text" maxlength="255" class="form-control" placeholder="Keterangan penggunaan" :id="'ket_' + row.rid"
                                :class="{ 'is-invalid': err(i, 'keterangan') }" x-model="row.keterangan">
                            <div class="invalid-feedback" x-text="err(i, 'keterangan')"></div>
                        </div>

                        <div class="col-md-1 d-flex align-items-end order-hapus-col">
                            <button type="button" class="btn btn-danger w-100" title="Hapus baris" @click="hapus(i)">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                </template>

                <button type="button" class="btn btn-dark" @click="tambah()">
                    <i class="fas fa-plus me-2"></i> Tambah Barang
                </button>

                <div class="d-flex flex-wrap align-items-center gap-2 mt-4">
                    <div class="text-secondary" x-show="lihatHarga && estimasi > 0" x-cloak>
                        Estimasi: <strong class="text-body" x-text="'Rp ' + Math.round(estimasi).toLocaleString('id-ID')"></strong>
                    </div>
                    <a href="{{ $dari === 'history' ? route('history-orders.index') : route('orders.index') }}" class="btn btn-dark ms-auto" wire:navigate>Batal</a>
                    <button type="button" class="btn btn-primary" @click="simpan()" :disabled="saving || !rows.length">
                        <span x-show="saving" x-cloak class="spinner-border spinner-border-sm me-2"></span>
                        <i x-show="!saving" class="fas fa-save me-2"></i>{{ $order ? 'Simpan Perubahan' : 'Simpan Permintaan' }}
                    </button>
                </div>
            </div>
        </div>
    </div>

    <style>
        [x-cloak] { display: none !important; }
        .order-dept-box { background: var(--tblr-bg-surface-secondary, #e9edf3); border: 1px solid var(--tblr-border-color); border-radius: var(--tblr-border-radius); padding: .75rem 1rem; }
        /* Tombol hapus sejajar dengan input (label kosong di atasnya) */
        @media (min-width: 768px) { .order-hapus-col { padding-top: calc(1.5rem + .25rem); } }
        /* Barang yang sudah dipilih di baris lain */
        .select2-results__option[aria-disabled=true], .select2-results__option--disabled { opacity: .55; cursor: not-allowed; }
        .select2-results .barang-thumb { cursor: zoom-in; }
        #barang-zoom { position: fixed; z-index: 2000; width: 240px; height: 240px; padding: 4px; object-fit: contain; background: #fff;
            border: 1px solid var(--tblr-border-color); border-radius: var(--tblr-border-radius); box-shadow: 0 .5rem 1.5rem rgba(0, 0, 0, .2); pointer-events: none; }
    </style>
</div>

@script
<script>
    // Error dari server saat simpan (mis. stok berubah sejak barang dipilih)
    $wire.on('keranjang-notify', ({ icon, pesan }) => notifikasi(icon, pesan));

    // Gambar barang diperbesar saat kursor di atas thumbnail hasil pencarian.
    // Handler di document cukup dipasang sekali (tetap hidup saat pindah halaman wire:navigate).
    if (!window.zoomGambarBarang) {
        window.zoomGambarBarang = true;
        const sembunyi = () => $('#barang-zoom').hide();

        $(document)
            .on('mouseenter', '.select2-results .barang-thumb', function () {
                let zoom = $('#barang-zoom');
                if (!zoom.length) zoom = $('<img id="barang-zoom" alt="">').hide().appendTo('body');

                // Tampil di kanan thumbnail; kalau tidak muat, di kiri. Tetap di dalam layar.
                const r = this.getBoundingClientRect(), ukuran = 240, jarak = 12;
                const kiri = r.right + jarak + ukuran <= window.innerWidth ? r.right + jarak : Math.max(8, r.left - jarak - ukuran);
                const atas = Math.min(Math.max(8, r.top + r.height / 2 - ukuran / 2), window.innerHeight - ukuran - 8);
                zoom.attr('src', this.src).css({ left: kiri, top: atas }).show();
            })
            .on('mouseleave', '.select2-results .barang-thumb', sembunyi)
            // Hasil pencarian diganti / dropdown ditutup -> thumbnail hilang tanpa mouseleave
            .on('input', '.select2-search__field', sembunyi)
            .on('select2:closing select2:select', sembunyi);
    }
</script>
@endscript
