<div>
    <x-ui.page-header judul="Activity Log" pretitle="Manajemen User" />

    <div class="card mb-3">
        <div class="card-body">
            <form wire:submit="terapkanFilter" class="row g-3 align-items-end">
                <div class="col-sm-6 col-lg-3">
                    <label class="form-label">Tanggal Mulai</label>
                    <input type="date" class="form-control @error('tanggalMulai') is-invalid @enderror" wire:model="tanggalMulai">
                </div>
                <div class="col-sm-6 col-lg-3">
                    <label class="form-label">Tanggal Selesai</label>
                    <input type="date" class="form-control" wire:model="tanggalSelesai">
                </div>
                <div class="col-12 col-lg-auto">
                    <div class="btn-list">
                        <button type="submit" class="btn btn-primary">
                            <span wire:loading wire:target="terapkanFilter" class="spinner-border spinner-border-sm me-2"></span>
                            <i wire:loading.remove wire:target="terapkanFilter" class="fas fa-filter me-2"></i>Terapkan
                        </button>
                        <button type="button" class="btn" wire:click="resetFilter"><i class="fas fa-undo me-2"></i>Reset</button>
                    </div>
                </div>
            </form>
            @error('tanggalMulai') <div class="text-danger small mt-2">{{ $message }}</div> @enderror
        </div>
    </div>

    <x-ui.tabel-card :paginator="$activities" target="terapkanFilter, resetFilter, search, perPage, modul, gotoPage, nextPage, previousPage">
        <x-slot:toolbar>
            <x-ui.toolbar :opsi="[25, 50, 100]" cari="Cari aktivitas / user...">
                <select class="form-select form-select-sm w-auto" wire:model.live="modul">
                    <option value="">Semua Modul</option>
                    @foreach (\App\Livewire\ActivityLogTable::MODUL as $kunci => [$label])
                        <option value="{{ $kunci }}">{{ $label }}</option>
                    @endforeach
                    <option value="general">General</option>
                </select>
            </x-ui.toolbar>
        </x-slot:toolbar>

        <table class="table card-table table-vcenter table-app">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>User</th>
                    <th>Modul</th>
                    <th>Aktivitas</th>
                    <th class="w-1"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($activities as $a)
                    @php
                        [$label, $warna] = \App\Livewire\ActivityLogTable::MODUL[$a->event_type ?? ''] ?? ['General', 'secondary'];
                        $ringkasan = isset(\App\Livewire\ActivityLogTable::MODUL[$a->event_type ?? '']) ? \App\Livewire\ActivityLogTable::ringkasanItem($a) : null;
                    @endphp
                    <tr wire:key="act-{{ $a->id }}">
                        <td class="text-nowrap">
                            {{ $a->created_at->translatedFormat('d M Y') }}
                            <div class="small text-secondary">{{ $a->created_at->format('H:i:s') }}</div>
                        </td>
                        <td class="text-nowrap">{{ $a->causer->name ?? 'System' }}</td>
                        <td class="text-nowrap"><span class="badge bg-{{ $warna }}-lt">{{ $label }}</span></td>
                        <td style="min-width: 280px">
                            {{ $a->description }}
                            @if ($ringkasan) <div class="small text-secondary">{{ $ringkasan }}</div> @endif
                        </td>
                        <td>
                            @if (\App\Livewire\ActivityLogTable::punyaDetail($a))
                                <button type="button" class="btn btn-sm btn-icon btn-ghost-secondary" title="Lihat Detail"
                                    wire:click="showDetail({{ $a->id }})" onclick="$('#activity_detail_modal').modal('show')">
                                    <i class="fas fa-eye"></i>
                                </button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-secondary py-5">Tidak ada aktivitas yang sesuai</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-ui.tabel-card>

    <x-ui.modal id="activity_detail_modal" judul="Detail Aktivitas" ukuran="lg">
        <div wire:loading.flex wire:target="showDetail" class="justify-content-center py-5">
            <div class="spinner-border text-primary" role="status"></div>
        </div>
        <div wire:loading.remove wire:target="showDetail">
            @if ($detail)
                @include('activity-logs.detail', ['a' => $detail])
            @endif
        </div>

        <x-slot:footer>
            <button type="button" class="btn" data-bs-dismiss="modal">Tutup</button>
        </x-slot:footer>
    </x-ui.modal>
</div>

@script
<script>
    $('#activity_detail_modal').on('hidden.bs.modal', () => { $wire.detailId = null; });
</script>
@endscript
