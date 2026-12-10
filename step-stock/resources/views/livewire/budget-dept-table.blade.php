@php $rupiah = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.'); @endphp

<div>
    <x-ui.page-header judul="Budget Departemen" pretitle="Data Master">
        <x-slot:aksi>
            <button type="button" class="btn btn-outline-secondary"
                x-on:click="konfirmasi({ title: 'Hitung ulang semua budget?', text: 'Saldo sisa SEMUA budget dihitung ulang dari total_cost order terbaru.', icon: 'warning', confirmButtonText: 'Ya, Hitung Ulang' }).then(ok => ok && $wire.recalculateAll())">
                <i class="fas fa-calculator me-2"></i> Hitung Ulang Semua
            </button>
            <button type="button" class="btn btn-outline-secondary" wire:click="openSetAll" onclick="bukaModalBudget('setAll')">
                <i class="fas fa-cog me-2"></i> Atur Semua
            </button>
            <button type="button" class="btn btn-primary" wire:click="create" onclick="bukaModalBudget('form')">
                <i class="fas fa-plus me-2"></i> Tambah Budget
            </button>
        </x-slot:aksi>
    </x-ui.page-header>

    <x-ui.tabel-card :paginator="$budgets" target="search, perPage, gotoPage, nextPage, previousPage, delete, recalculate, recalculateAll">
        <x-slot:toolbar>
            <x-ui.toolbar cari="Cari departemen / periode..." />
        </x-slot:toolbar>

        <table class="table card-table table-vcenter table-app">
            <thead>
                <tr>
                    <th class="w-1">No</th>
                    <th>Departemen</th>
                    <th>Periode</th>
                    <th class="text-end">Saldo Awal</th>
                    <th class="text-end">Saldo Sisa</th>
                    <th style="min-width: 180px">Sisa Budget</th>
                    <th class="w-1 text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($budgets as $budget)
                    @php
                        $persen = $budget->persentaseSisa();
                        $warna = $persen > 50 ? 'green' : ($persen > 20 ? 'yellow' : 'red');
                    @endphp
                    <tr wire:key="budget-{{ $budget->id }}">
                        <td class="text-secondary">{{ $budgets->firstItem() + $loop->index }}</td>
                        <td>
                            <div class="fw-medium">{{ $budget->department->kode ?? 'N/A' }}</div>
                            <div class="small text-secondary">{{ $budget->department->nama_departemen ?? '' }}</div>
                        </td>
                        <td>{{ $budget->periode }}</td>
                        <td class="col-angka">{{ $rupiah($budget->saldo_awal) }}</td>
                        <td class="col-angka">{{ $rupiah($budget->saldo_sisa) }}</td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="progress progress-sm flex-fill">
                                    <div class="progress-bar bg-{{ $warna }}" style="width: {{ max(0, min(100, $persen)) }}%"></div>
                                </div>
                                <span class="small fw-medium text-nowrap">{{ number_format($persen, 1) }}%</span>
                            </div>
                        </td>
                        <td>
                            <div class="btn-list flex-nowrap justify-content-end">
                                <button type="button" class="btn btn-sm btn-icon btn-ghost-primary" title="Edit"
                                    wire:click="edit({{ $budget->id }})" onclick="bukaModalBudget('form')">
                                    <i class="fas fa-pen"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-icon btn-ghost-secondary" title="Hitung ulang"
                                    x-on:click="konfirmasi({ title: 'Hitung ulang budget ini?', text: 'Saldo sisa dihitung ulang dari total_cost order terbaru.' }).then(ok => ok && $wire.recalculate({{ $budget->id }}))">
                                    <i class="fas fa-calculator"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-icon btn-ghost-danger" title="Hapus"
                                    x-on:click="konfirmasiHapus('Hapus budget ini?').then(ok => ok && $wire.delete({{ $budget->id }}))">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-secondary py-5">
                            {{ $search !== '' ? 'Tidak ada budget yang cocok dengan "' . $search . '"' : 'Belum ada data budget' }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </x-ui.tabel-card>

    {{-- Modal tambah / edit budget --}}
    <x-ui.modal id="modal_budget" :judul="($budgetId ? 'Edit' : 'Tambah') . ' Budget Departemen'" submit="save">
        <div wire:loading wire:target="create, edit" class="text-secondary mb-3">
            <span class="spinner-border spinner-border-sm me-2"></span> Memuat...
        </div>

        {{-- Form dikunci selama data dari server belum datang --}}
        <fieldset wire:loading.attr="disabled" wire:target="create, edit">
            @if ($budgetId)
                <div class="mb-3">
                    <label class="form-label">Departemen</label>
                    <input type="text" class="form-control" value="{{ $departmentNama }}" readonly>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Saldo Awal Lama</label>
                        <input type="text" class="form-control" value="{{ number_format($oldSaldoAwal, 0, ',', '.') }}" readonly>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Saldo Sisa Lama</label>
                        <input type="text" class="form-control" value="{{ number_format($oldSaldoSisa, 0, ',', '.') }}" readonly>
                    </div>
                </div>
            @else
                <div class="mb-3">
                    <label class="form-label required">Departemen</label>
                    <select class="form-select @error('department_id') is-invalid @enderror" wire:model="department_id">
                        <option value="">-- Pilih Departemen --</option>
                        @foreach ($departments as $dept)
                            <option value="{{ $dept->id }}">{{ $dept->nama_departemen }}</option>
                        @endforeach
                    </select>
                    @error('department_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            @endif

            <div class="mb-3">
                <label class="form-label required">{{ $budgetId ? 'Saldo Awal Baru' : 'Saldo Awal' }}</label>
                <div class="input-group">
                    <span class="input-group-text">Rp</span>
                    <input type="text" inputmode="numeric" class="form-control @error('saldo_awal') is-invalid @enderror"
                        x-mask:dynamic="$money($input, ',', '.', 0)" wire:model="saldo_awal" placeholder="0">
                </div>
                @if ($budgetId)
                    <small class="form-hint">Saldo sisa otomatis menyesuaikan dengan persentase yang sama.</small>
                @endif
                @error('saldo_awal') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
            </div>

            @if ($budgetId)
                {{-- Preview dihitung di browser, tanpa request ke server --}}
                <div class="mb-3" x-data="{
                    get persen() { return $wire.oldSaldoAwal > 0 ? ($wire.oldSaldoSisa / $wire.oldSaldoAwal) * 100 : 100 },
                    get sisaBaru() {
                        const baru = parseInt(String($wire.saldo_awal || '').replace(/\D/g, '')) || 0;
                        return Math.round(baru * this.persen / 100).toLocaleString('id-ID');
                    }
                }">
                    <label class="form-label">Preview Saldo Sisa Baru</label>
                    <div class="input-group">
                        <span class="input-group-text">Rp</span>
                        <input type="text" class="form-control" :value="sisaBaru" readonly>
                    </div>
                    <small class="form-hint" x-text="'Persentase sisa: ' + persen.toFixed(2) + '%'"></small>
                </div>
            @endif

            <div class="mb-3">
                <label class="form-label required">Periode</label>
                <input type="text" class="form-control @error('periode') is-invalid @enderror" wire:model="periode" placeholder="Contoh: 2025">
                @error('periode') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
        </fieldset>

        <x-slot:footer>
            <button type="button" class="btn btn-link link-secondary" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary ms-auto" wire:loading.attr="disabled" wire:target="save, create, edit">
                <span wire:loading wire:target="save" class="spinner-border spinner-border-sm me-2"></span>
                {{ $budgetId ? 'Simpan Perubahan' : 'Tambah Budget' }}
            </button>
        </x-slot:footer>
    </x-ui.modal>

    {{-- Modal atur budget semua departemen --}}
    <div class="modal modal-blur fade" tabindex="-1" role="dialog" id="modal_set_all_budget" wire:ignore.self>
        <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
            <div class="modal-content" x-data="{ tab: 'create' }">
                <div class="modal-header">
                    <h5 class="modal-title">Atur Budget Semua Departemen</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <ul class="nav nav-tabs mb-3">
                        <li class="nav-item">
                            <a href="javascript:void(0)" class="nav-link" :class="{ active: tab === 'create' }" @click="tab = 'create'">
                                <i class="fas fa-plus me-2"></i> Buat Baru
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="javascript:void(0)" class="nav-link" :class="{ active: tab === 'update' }" @click="tab = 'update'">
                                <i class="fas fa-pen me-2"></i> Perbarui yang Ada
                            </a>
                        </li>
                    </ul>

                    {{-- BUAT BARU --}}
                    <div x-show="tab === 'create'">
                        <div class="alert alert-info">
                            Buat budget baru untuk semua departemen. Budget lama pada periode yang sama akan dihapus.
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Saldo Awal (sama untuk semua departemen)</label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="text" inputmode="numeric" class="form-control @error('allSaldoAwal') is-invalid @enderror"
                                    x-mask:dynamic="$money($input, ',', '.', 0)" wire:model="allSaldoAwal" placeholder="0">
                            </div>
                            @error('allSaldoAwal') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Periode</label>
                            <input type="text" class="form-control @error('allPeriode') is-invalid @enderror" wire:model="allPeriode" placeholder="Contoh: 2025">
                            @error('allPeriode') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    {{-- PERBARUI YANG ADA --}}
                    <div x-show="tab === 'update'" x-cloak>
                        <div class="alert alert-warning">
                            Perbarui budget yang sudah ada dengan metode pilihan.
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Saldo Awal Baru (sama untuk semua departemen)</label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="text" inputmode="numeric" class="form-control @error('updSaldoAwal') is-invalid @enderror"
                                    x-mask:dynamic="$money($input, ',', '.', 0)" wire:model="updSaldoAwal" placeholder="0">
                            </div>
                            @error('updSaldoAwal') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Metode</label>
                            <label class="form-check">
                                <input class="form-check-input" type="radio" value="proportional" wire:model="updType">
                                <span class="form-check-label">
                                    <strong>Proporsional</strong>: pertahankan persentase sisa budget
                                    <span class="form-check-description">Contoh: Dept A 40jt/50jt (80%) &rarr; 800jt/1M (80%)</span>
                                </span>
                            </label>
                            <label class="form-check">
                                <input class="form-check-input" type="radio" value="fixed" wire:model="updType">
                                <span class="form-check-label">
                                    <strong>Mulai Baru</strong>: saldo sisa = saldo awal
                                    <span class="form-check-description">Semua departemen mulai dengan budget penuh</span>
                                </span>
                            </label>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Periode</label>
                            <input type="text" class="form-control @error('updPeriode') is-invalid @enderror" wire:model="updPeriode" placeholder="Contoh: 2025">
                            @error('updPeriode') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-link link-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-primary ms-auto" x-show="tab === 'create'"
                        wire:click="createAll" wire:loading.attr="disabled" wire:target="createAll">
                        <span wire:loading wire:target="createAll" class="spinner-border spinner-border-sm me-2"></span> Buat Budget Semua Departemen
                    </button>
                    <button type="button" class="btn btn-primary ms-auto" x-show="tab === 'update'" x-cloak
                        wire:loading.attr="disabled" wire:target="updateAll"
                        x-on:click="konfirmasi({
                            title: 'Perbarui semua budget?',
                            text: $wire.updType === 'proportional'
                                ? 'Semua budget diperbarui dengan mempertahankan persentase sisanya.'
                                : 'Semua budget direset: saldo sisa = saldo awal.',
                            icon: 'warning',
                            confirmButtonText: 'Ya, Perbarui'
                        }).then(ok => ok && $wire.updateAll())">
                        <span wire:loading wire:target="updateAll" class="spinner-border spinner-border-sm me-2"></span> Perbarui Semua Budget
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

@script
<script>
    const modalBudget = {
        form: '#modal_budget',
        setAll: '#modal_set_all_budget',
    };

    // Modal langsung dibuka saat tombol diklik, tanpa menunggu respon server
    window.bukaModalBudget = (modal) => {
        $(modalBudget[modal]).modal('show');
    };

    $wire.on('budget-modal', ({ modal, action }) => {
        $(modalBudget[modal]).modal(action);
    });

    // Pesan ringkasan (mis. hasil hitung ulang) bisa berisi HTML
    $wire.on('budget-notify', ({ title, html, timer, icon }) => {
        Swal.fire({
            title: title,
            html: html ? '<div class="text-start">' + html + '</div>' : '',
            icon: icon,
            timer: timer,
            showConfirmButton: true,
            confirmButtonColor: '#066fd1'
        });
    });
</script>
@endscript
