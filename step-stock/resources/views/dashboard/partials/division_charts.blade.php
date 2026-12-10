{{-- dashboard/partials/division_charts.blade.php --}}
@php
    $hasMultipleDepartments = isset($popularItemsByDepartment) && count($popularItemsByDepartment ?? []) > 1;
@endphp

@if ($hasMultipleDepartments)
    {{-- Lebih dari satu department: satu grafik per department --}}
    <div class="row row-cards">
        @foreach ($popularItemsByDepartment as $departmentData)
            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-header">
                        <h3 class="card-title">Barang Paling Populer — {{ $departmentData['department_kode'] }}</h3>
                        <div class="card-actions small text-secondary">{{ $departmentData['total_requests'] ?? 0 }} permintaan</div>
                    </div>
                    <div class="card-body">
                        <div id="chart-popular-items-{{ $departmentData['department_id'] }}" style="min-height: 320px">
                            @unless ($departmentData['has_data'])
                                <div class="empty">
                                    <div class="empty-icon"><i class="fas fa-chart-pie fa-2x text-secondary"></i></div>
                                    <p class="empty-title">Belum ada data</p>
                                    <p class="empty-subtitle text-secondary">Belum ada permintaan yang selesai untuk {{ $departmentData['department_nama'] }}.</p>
                                </div>
                            @endunless
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@else
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Barang Paling Populer</h3>
        </div>
        <div class="card-body">
            <div id="chart-total-sales" style="min-height: 320px"></div>
        </div>
    </div>
@endif
