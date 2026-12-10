@php $rupiah = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.'); @endphp

<div>
    <x-ui.page-header judul="Laporan Budgeting Departemen" pretitle="Laporan">
        <x-slot:aksi>
            <button type="button" class="btn btn-success" @disabled(!$periode)
                onclick="notifikasi('info', 'Export Excel tersedia di halaman detail per departemen.')">
                <i class="fas fa-file-excel me-2"></i> Export Excel
            </button>
        </x-slot:aksi>
    </x-ui.page-header>

    <div class="card mb-3">
        <div class="card-body">
            <form wire:submit="terapkanFilter" class="row g-3 align-items-end">
                <div class="col-sm-6 col-lg-3">
                    <label class="form-label required">Periode (Tahun)</label>
                    <select class="form-select" wire:model="periodeInput">
                        <option value="">Pilih Periode</option>
                        @foreach ($periodes as $p)
                            <option value="{{ $p }}">{{ $p }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-sm-auto">
                    <div class="btn-list">
                        <button type="submit" class="btn btn-primary">
                            <span wire:loading wire:target="terapkanFilter" class="spinner-border spinner-border-sm me-2"></span>
                            <i wire:loading.remove wire:target="terapkanFilter" class="fas fa-filter me-2"></i>Tampilkan
                        </button>
                        <button type="button" class="btn" wire:click="resetFilter"><i class="fas fa-undo me-2"></i>Reset</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    @if ($periode)
        <x-ui.tabel-card :paginator="$rows" target="terapkanFilter, search, perPage, gotoPage, nextPage, previousPage">
            <x-slot:toolbar>
                <x-ui.toolbar :semua="true" cari="Cari departemen...">
                    <span class="badge bg-blue-lt">Periode {{ $periode }}</span>
                </x-ui.toolbar>
            </x-slot:toolbar>

            <table class="table card-table table-vcenter table-app">
                <thead>
                    <tr>
                        <th class="w-1">No</th>
                        <th>Departemen</th>
                        <th class="text-end">Saldo Awal</th>
                        <th class="text-end">Pengeluaran</th>
                        <th class="text-end">Saldo Sisa</th>
                        <th style="width: 200px">Penyerapan</th>
                        <th class="w-1"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr wire:key="budget-{{ $row->department_id }}">
                            <td class="text-secondary">{{ $rows->firstItem() + $loop->index }}</td>
                            <td class="fw-medium">{{ $row->kode }}</td>
                            <td class="col-angka text-nowrap">{{ $row->saldo_awal > 0 ? $rupiah($row->saldo_awal) : '—' }}</td>
                            <td class="col-angka text-nowrap text-danger fw-medium">{{ $rupiah($row->total_spent) }}</td>
                            <td class="col-angka text-nowrap fw-medium {{ $row->saldo_sisa <= 0 ? 'text-danger' : 'text-success' }}">
                                {{ $row->saldo_awal > 0 ? $rupiah($row->saldo_sisa) : '—' }}
                            </td>
                            <td>
                                @if ($row->persen !== null)
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="progress progress-sm flex-grow-1">
                                            <div class="progress-bar {{ $row->warna }}" style="width: {{ min($row->persen, 100) }}%"></div>
                                        </div>
                                        <span class="small text-secondary text-end" style="min-width: 3rem">{{ $row->persen }}%</span>
                                    </div>
                                @else
                                    <span class="small text-secondary">Belum ada anggaran</span>
                                @endif
                            </td>
                            <td>
                                <a href="{{ route('laporan-budgeting.detail', ['department_id' => $row->department_id, 'periode' => $periode]) }}"
                                    class="btn btn-sm btn-icon btn-ghost-primary" title="Lihat Detail" wire:navigate>
                                    <i class="fas fa-search-plus"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-secondary py-5">Tidak ada data untuk periode {{ $periode }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </x-ui.tabel-card>
    @else
        <div class="card">
            <div class="empty">
                <div class="empty-icon"><i class="fas fa-calendar-alt fa-2x text-secondary"></i></div>
                <p class="empty-title">Pilih periode terlebih dahulu</p>
                <p class="empty-subtitle text-secondary">Ringkasan anggaran per departemen akan tampil setelah periode dipilih.</p>
            </div>
        </div>
    @endif
</div>

@script
<script>
    $wire.on('budgeting-notify', ({ icon, message }) => notifikasi(icon, message, 'Peringatan'));
</script>
@endscript
