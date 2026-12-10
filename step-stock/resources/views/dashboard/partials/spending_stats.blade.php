{{-- dashboard/partials/spending_stats.blade.php — kartu Budget Alert, Total Permintaan & Total Pengeluaran per bulan --}}
@php
    $bulanPermintaan = $totalRequestData['months'];
    $bulanPengeluaran = $totalExpenseData['months'];
@endphp

<div class="row row-cards mb-3"
    x-data="{
        permintaan: @js($totalRequestData['requestDataByMonth']),
        pengeluaran: @js($totalExpenseData['expenseDataByMonth']),
        bulanP: @js(array_key_first($bulanPermintaan) ?? ''),
        bulanE: @js(array_key_first($bulanPengeluaran) ?? ''),
        tren(d) { return d && d.change !== undefined && d.change !== null ? d.change : null },
    }">
    {{-- Budget Alert --}}
    <div class="col-md-6 col-xl-4">
        <a href="/budget-dept" class="card card-link card-link-pop h-100">
            <div class="card-body">
                <div class="d-flex align-items-center mb-3">
                    <span class="avatar bg-yellow-lt me-3"><i class="fas fa-exclamation-triangle"></i></span>
                    <div class="fw-medium">Budget Alert</div>
                </div>
                <div class="h2 mb-1">{{ $budgetAlertData['alertCount'] }} Department</div>
                <div class="text-secondary small">Budget tersisa kurang dari 20%</div>
                @if (!empty($budgetAlertData['alertDepartmentNames']))
                    <div class="small text-yellow mt-2">{{ implode(', ', $budgetAlertData['alertDepartmentNames']) }}</div>
                @endif
            </div>
        </a>
    </div>

    {{-- Total Permintaan per bulan --}}
    <div class="col-md-6 col-xl-4">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex align-items-center mb-3">
                    <span class="avatar bg-purple-lt me-3"><i class="fas fa-clipboard-list"></i></span>
                    <div class="fw-medium">Total Permintaan</div>
                    <select class="form-select form-select-sm w-auto ms-auto" x-model="bulanP">
                        @forelse ($bulanPermintaan as $kunci => $label)
                            <option value="{{ $kunci }}">{{ $label }}</option>
                        @empty
                            <option value="">Tidak ada data</option>
                        @endforelse
                    </select>
                </div>
                <div class="h2 mb-1"><span x-text="(permintaan[bulanP]?.requests ?? 0).toLocaleString('id-ID')">0</span> Permintaan</div>
                <div class="small text-secondary">
                    <template x-if="tren(permintaan[bulanP]) !== null">
                        <span :class="tren(permintaan[bulanP]) > 0 ? 'text-red' : 'text-green'"
                            x-text="(tren(permintaan[bulanP]) > 0 ? '↑ ' : '↓ ') + Math.abs(tren(permintaan[bulanP])).toFixed(1) + '%'"></span>
                    </template>
                    dari bulan lalu
                </div>
            </div>
        </div>
    </div>

    {{-- Total Pengeluaran per bulan --}}
    <div class="col-md-6 col-xl-4">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex align-items-center mb-3">
                    <span class="avatar bg-green-lt me-3"><i class="fas fa-dollar-sign"></i></span>
                    <div class="fw-medium">Total Pengeluaran</div>
                    <select class="form-select form-select-sm w-auto ms-auto" x-model="bulanE">
                        @forelse ($bulanPengeluaran as $kunci => $label)
                            <option value="{{ $kunci }}">{{ $label }}</option>
                        @empty
                            <option value="">Tidak ada data</option>
                        @endforelse
                    </select>
                </div>
                <div class="h2 mb-1" x-text="pengeluaran[bulanE]?.formattedExpense ?? 'Rp 0'">Rp 0</div>
                <div class="small text-secondary">
                    <template x-if="tren(pengeluaran[bulanE]) !== null">
                        <span :class="tren(pengeluaran[bulanE]) > 0 ? 'text-red' : 'text-green'"
                            x-text="(tren(pengeluaran[bulanE]) > 0 ? '↑ ' : '↓ ') + Math.abs(tren(pengeluaran[bulanE])).toFixed(1) + '%'"></span>
                    </template>
                    dari bulan lalu
                </div>
            </div>
        </div>
    </div>
</div>
