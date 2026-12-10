<div>
    <x-ui.page-header judul="Data Barang" pretitle="Permintaan Barang" />

    <x-ui.tabel-card :paginator="$barangs">
        <x-slot:toolbar>
            <x-ui.toolbar :opsi="[10, 25, 50, 100, 500]" :semua="true" cari="Cari nama barang / UOM...">
                <span class="small text-secondary"><i class="fas fa-info-circle me-1"></i>Klik gambar untuk memperbesar</span>
            </x-ui.toolbar>
        </x-slot:toolbar>

        <table class="table card-table table-vcenter table-app">
            <thead>
                <tr>
                    <th class="w-1">Gambar</th>
                    <th>Nama Barang</th>
                    <th>UOM</th>
                    <th class="text-end">Stok</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($barangs as $barang)
                    <tr wire:key="bd-{{ $barang->id }}">
                        <td>
                            @if ($barang->gambar)
                                <img src="{{ asset('storage/' . $barang->gambar) }}" class="barang-thumb rounded border" loading="lazy" alt=""
                                    title="Klik untuk memperbesar" onclick="previewGambarBarang(this.src)"
                                    onerror="this.outerHTML = '<span class=&quot;avatar avatar-md bg-secondary-lt&quot; title=&quot;Gambar tidak ditemukan&quot;><i class=&quot;fas fa-image&quot;></i></span>'">
                            @else
                                <span class="avatar avatar-md bg-secondary-lt"><i class="fas fa-image"></i></span>
                            @endif
                        </td>
                        <td class="fw-medium">{{ $barang->nama_barang }}</td>
                        <td>{{ $barang->uom ?: '-' }}</td>
                        <td class="col-angka fw-bold {{ $barang->stok <= 0 ? 'text-danger' : '' }}">{{ $barang->stok }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-secondary py-5">Tidak ada data yang sesuai</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-ui.tabel-card>
</div>
