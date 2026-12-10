{{-- dashboard/partials/spending_charts.blade.php --}}
@php $bulanIni = \Carbon\Carbon::now()->format('M Y'); @endphp

<div class="row row-cards">
    {{-- Pengeluaran per department --}}
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Pengeluaran per Department</h3>
                <div class="card-actions">
                    <select id="monthFilter" class="form-select form-select-sm">
                        @foreach ($expenseMonths as $month)
                            <option value="{{ $month }}" @selected($month == $bulanIni)>{{ $month }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="card-body">
                <div id="chart-expenses-kepala-gudang"></div>
            </div>
        </div>
    </div>

    {{-- Jumlah permintaan per department --}}
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Jumlah Permintaan per Department</h3>
                <div class="card-actions">
                    <select id="requestMonthFilter" class="form-select form-select-sm">
                        @foreach ($requestMonths as $month)
                            <option value="{{ $month }}" @selected($month == $currentMonth)>{{ $month }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="card-body">
                <div id="departmentRequestsChart"></div>
            </div>
        </div>
    </div>
</div>
