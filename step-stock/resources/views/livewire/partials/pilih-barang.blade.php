{{--
    Input pilih barang untuk komponen yang memakai trait KeranjangBarang:
    pencarian (Select2, data dari $wire.cariBarang) atau scan/ketik kode + Enter.
    Variabel opsional: $labelPilih, $tanpaScan (true = hanya pencarian)
--}}
<div class="card mb-3">
    <div class="card-body">
        <div class="row g-3 align-items-end">
            <div class="{{ ($tanpaScan ?? false) ? 'col-12' : 'col-md-7' }}">
                <label class="form-label">{{ $labelPilih ?? 'Cari Barang' }}</label>
                <div wire:ignore>
                    <select id="keranjang_cari" class="form-select" style="width: 100%"></select>
                </div>
            </div>
            @unless ($tanpaScan ?? false)
            <div class="col-md-5">
                <label class="form-label">Atau scan / ketik kode</label>
                <form wire:submit="tambahKode">
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-barcode"></i></span>
                        <input type="text" id="keranjang_kode" class="form-control" wire:model="kode" autocomplete="off" autofocus placeholder="Kode barang lalu Enter">
                        <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="tambahKode">
                            <i class="fas fa-plus"></i>
                        </button>
                    </div>
                </form>
            </div>
            @endunless
        </div>
    </div>
</div>

@script
<script>
    const cari = $('#keranjang_cari');
    cari.select2({
        width: '100%',
        placeholder: 'Ketik nama atau kode barang...',
        allowClear: true,
        minimumInputLength: 0,
        language: { noResults: () => 'Barang tidak ditemukan', searching: () => 'Mencari...' },
        // Tampilkan gambar barang bila hasil pencarian menyertakannya
        templateResult: (b) => {
            if (!b.id || b.gambar === undefined) return b.text;
            const img = b.gambar
                ? `<img src="${b.gambar}" class="rounded border me-2" style="width:32px;height:32px;object-fit:cover" onerror="this.style.visibility='hidden'">`
                : '<span class="avatar avatar-sm bg-secondary-lt me-2"><i class="fas fa-image"></i></span>';
            return $(`<div class="d-flex align-items-center">${img}<span></span></div>`).find('span:last').text(b.text).end();
        },
        ajax: {
            delay: 250,
            transport: (params, sukses, gagal) => $wire.cariBarang(params.data.term || '').then((hasil) => sukses({ results: hasil })).catch(gagal),
            processResults: (data) => data
        }
    }).on('select2:select', (e) => {
        $wire.tambahBarang(e.params.data.id);
        cari.val(null).trigger('change');
    });

    // Fokus ke qty item yang baru ditambah
    $wire.on('keranjang-ditambah', ({ id }) => setTimeout(() => {
        const el = document.getElementById('qty_' + id);
        el?.focus(); el?.select();
    }, 50));

    $wire.on('keranjang-notify', ({ icon, pesan }) => notifikasi(icon, pesan).then(() => document.getElementById('keranjang_kode')?.focus()));
</script>
@endscript
