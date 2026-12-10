@php
    // Gabungkan bulan dari barang masuk & keluar (format "Y-m"), label bulan disiapkan di server
    $masuk = $barangMasukData->pluck('total', 'date');
    $keluar = $barangKeluarData->pluck('total', 'date');
    $bulan = $masuk->keys()->merge($keluar->keys())->unique()->sort()->values();
@endphp
<script>
(function () {
    const el = document.getElementById('summaryChart');
    if (!el) return;

    const tujuan = ['/barang-masuk', '/barang-keluar'];

    new Chart(el, {
        type: 'bar',
        data: {
            labels: @json($bulan->map(fn ($b) => \Carbon\Carbon::createFromFormat('Y-m', $b)->translatedFormat('M Y'))),
            datasets: [
                { label: 'Barang Masuk', data: @json($bulan->map(fn ($b) => (int) ($masuk[$b] ?? 0))), backgroundColor: '#2fb344', borderRadius: 4 },
                { label: 'Barang Keluar', data: @json($bulan->map(fn ($b) => (int) ($keluar[$b] ?? 0))), backgroundColor: '#f76707', borderRadius: 4 }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom' } },
            scales: {
                x: { grid: { display: false } },
                y: { beginAtZero: true, ticks: { precision: 0 } }
            },
            // Klik batang -> buka halaman transaksi terkait
            onHover: (event, elements) => { event.chart.canvas.style.cursor = elements.length ? 'pointer' : 'default'; },
            onClick: (event, elements) => {
                if (elements.length) Livewire.navigate(tujuan[elements[0].datasetIndex]);
            }
        }
    });
})();
</script>
