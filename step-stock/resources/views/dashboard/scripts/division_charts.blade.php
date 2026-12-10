<script>
(function () {
    // Grafik donut barang paling populer (satu per department, atau satu gabungan)
    const warna = ['#066fd1', '#ae3ec9', '#f76707', '#2fb344', '#d63939', '#f59f00', '#17a2b8', '#74b816'];
    const potong = (teks, n) => teks.length > n ? teks.substring(0, n) + '…' : teks;

    function donut(el, series, labels) {
        new ApexCharts(el, {
            series: series,
            labels: labels,
            chart: { type: 'donut', height: 340, fontFamily: 'inherit', animations: { enabled: false } },
            colors: warna,
            plotOptions: {
                pie: {
                    donut: {
                        size: '60%',
                        labels: {
                            show: true,
                            name: { formatter: (val) => potong(val, 20) },
                            value: { formatter: (val) => parseInt(val) },
                            total: {
                                show: true,
                                label: 'Total Item',
                                formatter: (w) => w.globals.seriesTotals.reduce((a, b) => a + b, 0)
                            }
                        }
                    }
                }
            },
            dataLabels: { enabled: true, formatter: (val) => Math.round(val) + '%' },
            legend: { position: 'bottom', formatter: (nama) => potong(nama, 28) },
            tooltip: { y: { formatter: (val) => val + ' item' } }
        }).render();
    }

    const perDepartment = @json($popularItemsByDepartment ?? []);

    if (perDepartment.length > 1) {
        perDepartment.forEach((d) => {
            const el = document.getElementById('chart-popular-items-' + d.department_id);
            if (el && d.has_data && d.total.length) donut(el, d.total, d.label);
        });
        return;
    }

    const el = document.getElementById('chart-total-sales');
    if (!el) return;

    const total = @json($total ?? []);
    const label = @json($label ?? []);
    if (!total.length) {
        el.innerHTML = '<div class="empty"><div class="empty-icon"><i class="fas fa-chart-pie fa-2x text-secondary"></i></div>'
            + '<p class="empty-title">Belum ada data</p><p class="empty-subtitle text-secondary">Belum ada permintaan yang selesai.</p></div>';
        return;
    }
    donut(el, total, label);
})();
</script>
