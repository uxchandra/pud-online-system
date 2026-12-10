{{--
    Isi modal detail Activity Log. Variabel: $a (Spatie Activity).
    Tampilan per modul: barang-masuk/keluar (create/update/delete), orders (update/return), data-barang & perubahan atribut umum.
--}}
@php
    $p = $a->properties?->toArray() ?? [];
    $ch = $a->changes()?->toArray() ?? [];
    $event = $a->event_type ?? 'general';
    $aksi = $p['action_type'] ?? null;
    $masuk = $event === 'barang-masuk';
    $nilai = fn ($v) => is_array($v) ? json_encode($v, JSON_UNESCAPED_UNICODE) : (($v === null || $v === '') ? '-' : $v);

    // Satu sel barang: kode, nama, qty (+ keterangan opsional)
    $selBarang = function ($b, $kelas = '') {
        $html = '<div class="small text-secondary">' . e($b['kode'] ?? '-') . '</div>'
            . '<div class="fw-medium ' . $kelas . '">' . e($b['nama_barang'] ?? '-') . '</div>'
            . '<div class="small">Qty: ' . e($b['quantity'] ?? '-') . '</div>';
        if (array_key_exists('keterangan', $b)) {
            $html .= '<div class="small text-secondary">Ket: ' . e($b['keterangan'] ?? '-') . '</div>';
        }
        return $html;
    };
    $selisih = fn ($lama, $baru) => $lama != $baru
        ? ' <span class="' . ($baru > $lama ? 'text-success' : 'text-danger') . '">(' . ($baru > $lama ? '+' : '') . ($baru - $lama) . ')</span>'
        : '';
@endphp

<div class="mb-3">
    <div class="fw-medium">{{ $a->description }}</div>
    <div class="small text-secondary">{{ $a->causer->name ?? 'System' }} · {{ $a->created_at->translatedFormat('d F Y H:i:s') }}</div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table card-table table-vcenter table-app">
            @if (in_array($event, ['barang-masuk', 'barang-keluar']) && $aksi === 'create')
                <thead><tr><th>Barang</th><th class="text-end">Stok Sebelum</th><th class="text-end">Jumlah {{ $masuk ? 'Masuk' : 'Keluar' }}</th><th class="text-end">Stok Sesudah</th></tr></thead>
                <tbody>
                    @forelse ($p['items'] ?? [] as $item)
                        <tr>
                            <td><div class="small text-secondary">{{ $item['kode'] ?? '-' }}</div>{{ $item['nama_barang'] ?? '-' }}</td>
                            <td class="col-angka text-secondary">{{ $item['stok']['before'] ?? '-' }}</td>
                            <td class="col-angka {{ $masuk ? 'text-success' : 'text-danger' }}">
                                {{ $masuk ? '+' : '-' }}{{ $item['quantity'] ?? ($item['stok']['jumlah_masuk'] ?? ($item['stok']['jumlah_keluar'] ?? '-')) }}
                            </td>
                            <td class="col-angka">{{ $item['stok']['after'] ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-secondary">Tidak ada item</td></tr>
                    @endforelse
                </tbody>

            @elseif (in_array($event, ['barang-masuk', 'barang-keluar']) && $aksi === 'update')
                <thead><tr><th class="w-50">Sebelum</th><th class="w-50">Sesudah</th></tr></thead>
                <tbody>
                    @foreach (is_array($p['changes'] ?? null) ? $p['changes'] : [] as $c)
                        @if (($c['type'] ?? '') === 'modified')
                            <tr>
                                <td>{!! $selBarang($c['old']) !!}
                                    @isset($c['stock_changes']) <div class="small text-secondary">Stok: {{ $c['stock_changes']['old_barang']['before'] ?? ($c['stock_changes']['before'] ?? '-') }}</div> @endisset
                                </td>
                                <td>
                                    <div class="small {{ ($c['old']['kode'] ?? '') !== ($c['new']['kode'] ?? '') ? 'text-info' : 'text-secondary' }}">{{ $c['new']['kode'] ?? '-' }}</div>
                                    <div class="fw-medium {{ ($c['old']['nama_barang'] ?? '') !== ($c['new']['nama_barang'] ?? '') ? 'text-info' : '' }}">{{ $c['new']['nama_barang'] ?? '-' }}</div>
                                    <div class="small">Qty: {{ $c['new']['quantity'] ?? '-' }}{!! $selisih($c['old']['quantity'] ?? 0, $c['new']['quantity'] ?? 0) !!}</div>
                                    @isset($c['stock_changes']) <div class="small text-secondary">Stok: {{ $c['stock_changes']['new_barang']['after'] ?? ($c['stock_changes']['after'] ?? '-') }}</div> @endisset
                                </td>
                            </tr>
                        @elseif (($c['type'] ?? '') === 'item_replaced')
                            <tr>
                                <td>{!! $selBarang($c['old_barang']) !!}
                                    @isset($c['stock_changes']['old_barang']) <div class="small text-secondary">Stok: {{ $c['stock_changes']['old_barang']['before'] ?? '-' }}</div> @endisset
                                </td>
                                <td>{!! $selBarang($c['new_barang'], 'text-info') !!}
                                    @isset($c['stock_changes']['new_barang']) <div class="small text-secondary">Stok: {{ $c['stock_changes']['new_barang']['after'] ?? '-' }}</div> @endisset
                                </td>
                            </tr>
                        @elseif (($c['type'] ?? '') === 'quantity_changed')
                            <tr>
                                <td>{!! $selBarang(($c['barang'] ?? []) + ['quantity' => $c['old_quantity'] ?? '-']) !!}
                                    @isset($c['stock_changes']) <div class="small text-secondary">Stok: {{ $c['stock_changes']['before'] ?? '-' }}</div> @endisset
                                </td>
                                <td>
                                    <div class="small text-secondary">{{ $c['barang']['kode'] ?? '-' }}</div>
                                    <div class="fw-medium">{{ $c['barang']['nama_barang'] ?? '-' }}</div>
                                    <div class="small">Qty: {{ $c['new_quantity'] ?? '-' }}{!! $selisih($c['old_quantity'] ?? 0, $c['new_quantity'] ?? 0) !!}</div>
                                    @isset($c['stock_changes']) <div class="small text-secondary">Stok: {{ $c['stock_changes']['after'] ?? '-' }}</div> @endisset
                                </td>
                            </tr>
                        @elseif (($c['type'] ?? '') === 'item_added')
                            <tr>
                                <td class="text-center text-secondary"><em>Item baru</em></td>
                                <td>{!! $selBarang($c['barang'], 'text-success') !!}</td>
                            </tr>
                        @endif
                    @endforeach
                    @foreach (is_array($p['deleted_items'] ?? null) ? $p['deleted_items'] : [] as $item)
                        <tr>
                            <td>{!! $selBarang($item, 'text-danger') !!}</td>
                            <td class="text-center text-secondary"><em>Item dihapus</em>
                                <div class="small text-success">Stok dikembalikan: +{{ $item['quantity'] ?? '-' }}</div>
                            </td>
                        </tr>
                    @endforeach
                    @if (empty($p['changes']) && empty($p['deleted_items']))
                        <tr><td colspan="2" class="text-center text-secondary">Tidak ada detail perubahan untuk ditampilkan</td></tr>
                    @endif
                </tbody>

            @elseif (in_array($event, ['barang-masuk', 'barang-keluar']) && $aksi === 'delete')
                @php $dihapus = $p['deleted_items'] ?? (isset($p['deleted_item']) ? [$p['deleted_item']] : []); @endphp
                <thead><tr><th>Item Dihapus</th><th class="text-end">Stok Sebelum</th><th class="text-end">Stok Sesudah</th></tr></thead>
                <tbody>
                    @forelse ($dihapus as $item)
                        <tr>
                            <td>{!! $selBarang($item) !!}</td>
                            <td class="col-angka text-secondary">{{ $item['stok']['before'] ?? '-' }}</td>
                            <td class="col-angka">
                                <span class="text-success">{{ isset($item['stok']['change']) && $item['stok']['change'] > 0 ? '+' : '' }}{{ $item['stok']['change'] ?? '-' }}</span>
                                <div class="small text-secondary">Total: {{ $item['stok']['after'] ?? '-' }}</div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center text-secondary">Tidak ada item</td></tr>
                    @endforelse
                </tbody>

            @elseif ($event === 'orders' && $aksi === 'update')
                <thead><tr><th class="w-50">Sebelum</th><th class="w-50">Sesudah</th></tr></thead>
                <tbody>
                    @foreach (is_array($p['changes'] ?? null) ? $p['changes'] : [] as $c)
                        @if (($c['type'] ?? '') === 'modified')
                            <tr>
                                <td>{!! $selBarang($c['old']) !!}</td>
                                <td>
                                    <div class="small text-secondary">{{ $c['new']['kode'] ?? '-' }}</div>
                                    <div class="fw-medium">{{ $c['new']['nama_barang'] ?? '-' }}</div>
                                    <div class="small">Qty: {{ $c['new']['quantity'] ?? '-' }}{!! $selisih($c['old']['quantity'] ?? 0, $c['new']['quantity'] ?? 0) !!}</div>
                                    <div class="small {{ ($c['old']['keterangan'] ?? null) !== ($c['new']['keterangan'] ?? null) ? 'text-info' : 'text-secondary' }}">Ket: {{ $c['new']['keterangan'] ?? '-' }}</div>
                                </td>
                            </tr>
                        @elseif (($c['type'] ?? '') === 'item_added')
                            <tr>
                                <td class="text-center text-secondary"><em>Item baru</em></td>
                                <td>{!! $selBarang($c['barang'], 'text-success') !!}</td>
                            </tr>
                        @endif
                    @endforeach
                    @foreach (is_array($p['deleted_items'] ?? null) ? $p['deleted_items'] : [] as $item)
                        <tr>
                            <td>{!! $selBarang($item, 'text-danger') !!}</td>
                            <td class="text-center text-secondary"><em>Item dihapus</em></td>
                        </tr>
                    @endforeach
                    @if (empty($p['changes']) && empty($p['deleted_items']))
                        <tr><td colspan="2" class="text-center text-secondary">Tidak ada detail perubahan untuk ditampilkan</td></tr>
                    @endif
                </tbody>

            @elseif ($event === 'orders' && $aksi === 'return')
                <thead><tr><th>Barang yang Di-Return</th><th>Alasan</th></tr></thead>
                <tbody>
                    @forelse ($p['return_details'] ?? [] as $item)
                        <tr>
                            <td>{!! $selBarang($item) !!}</td>
                            <td class="text-warning"><i class="fas fa-info-circle me-1"></i>{{ $item['reason'] ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="2" class="text-center text-secondary">Tidak ada item</td></tr>
                    @endforelse
                    @if (!empty($p['exchange_details']))
                        <tr><td colspan="2" class="fw-medium bg-light">Barang Exchange</td></tr>
                        @foreach ($p['exchange_details'] as $item)
                            <tr><td colspan="2">{!! $selBarang($item, 'text-info') !!}</td></tr>
                        @endforeach
                    @endif
                </tbody>

            @elseif ($event === 'data-barang' && empty($ch['attributes']) && $aksi === 'import')
                <tbody>
                    <tr>
                        <td class="text-center py-4">
                            <div class="fw-medium">Import Data Barang</div>
                            <div class="small mt-1">File: {{ $p['filename'] ?? '-' }}</div>
                            <span class="badge bg-green-lt mt-2">Import berhasil</span>
                        </td>
                    </tr>
                </tbody>

            @elseif (!empty($ch['attributes']))
                <thead><tr><th>Field</th><th>Sebelum</th><th>Sesudah</th></tr></thead>
                <tbody>
                    @foreach ($ch['attributes'] as $field => $baru)
                        @continue($field === 'updated_at')
                        <tr>
                            <td class="fw-medium text-capitalize">{{ str_replace('_', ' ', $field) }}</td>
                            <td class="text-secondary">{{ $nilai($ch['old'][$field] ?? null) }}</td>
                            <td class="text-success">{{ $nilai($baru) }}</td>
                        </tr>
                    @endforeach
                </tbody>

            @else
                <tbody>
                    <tr>
                        <td class="text-center text-secondary py-4">
                            Tidak ada detail perubahan untuk ditampilkan
                            @if ($event === 'orders') <div class="small">Action type: {{ $aksi ?: 'tidak ada' }}</div> @endif
                        </td>
                    </tr>
                </tbody>
            @endif
        </table>
    </div>
</div>
