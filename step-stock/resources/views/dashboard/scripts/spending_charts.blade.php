<script>
(function () {
    // Klik batang -> halaman permintaan department yang diklik
    const kodeKeId = @json($departmentCodeToId);
    const urlDept = '{{ route('laporan-permintaan-department.show', '') }}/';

    // Grafik batang per department dengan pilihan bulan.
    // dataPerBulan: { kunciBulan: { kodeDept: nilai } }, labelBulan: label bulan (urutan sama dengan kunci)
    function grafikPerBulan({ el, pilihan, dataPerBulan, labelBulan, bulanAwal, nama, warna, format, urutanKode }) {
        let kodeTampil = [];

        const chart = new ApexCharts(el, {
            series: [],
            chart: {
                type: 'bar',
                height: 350,
                fontFamily: 'inherit',
                toolbar: { show: false },
                animations: { enabled: false },
                events: {
                    dataPointSelection: (e, ctx, cfg) => {
                        const id = kodeKeId[kodeTampil[cfg.dataPointIndex]];
                        if (id) Livewire.navigate(urlDept + id);
                    }
                }
            },
            plotOptions: { bar: { columnWidth: '55%', borderRadius: 4 } },
            dataLabels: { enabled: false },
            xaxis: { categories: [] },
            yaxis: { min: 0, forceNiceScale: true, labels: { formatter: format } },
            tooltip: { y: { formatter: format } },
            colors: [warna],
            states: { hover: { filter: { type: 'darken', value: 0.85 } } },
            noData: { text: 'Tidak ada data untuk bulan ini' }
        });
        chart.render();
        el.style.cursor = 'pointer';

        const kunciBulan = Object.keys(dataPerBulan);

        function tampilkan(label) {
            const data = dataPerBulan[kunciBulan[labelBulan.indexOf(label)]] || {};
            kodeTampil = (urutanKode || Object.keys(data)).filter((k) => k in data);
            chart.updateOptions({ xaxis: { categories: kodeTampil } });
            chart.updateSeries(kodeTampil.length ? [{ name: nama, data: kodeTampil.map((k) => data[k]) }] : []);
        }

        tampilkan(pilihan.value || bulanAwal);
        pilihan.addEventListener('change', () => tampilkan(pilihan.value || bulanAwal));
    }

    const rupiah = (v) => 'Rp ' + Math.round(v).toLocaleString('id-ID');

    grafikPerBulan({
        el: document.getElementById('chart-expenses-kepala-gudang'),
        pilihan: document.getElementById('monthFilter'),
        dataPerBulan: @json($expenseDataByMonth),
        labelBulan: @json($expenseMonths),
        bulanAwal: '{{ \Carbon\Carbon::now()->format('M Y') }}',
        nama: 'Pengeluaran',
        warna: '#f76707',
        format: rupiah
    });

    grafikPerBulan({
        el: document.getElementById('departmentRequestsChart'),
        pilihan: document.getElementById('requestMonthFilter'),
        dataPerBulan: @json($requestDataByMonth),
        labelBulan: @json($requestMonths),
        bulanAwal: '{{ $currentMonth }}',
        nama: 'Jumlah Permintaan',
        warna: '#066fd1',
        format: (v) => Math.round(v).toLocaleString('id-ID'),
        urutanKode: @json(collect($departmentCodes)->values())
    });
})();
</script>
