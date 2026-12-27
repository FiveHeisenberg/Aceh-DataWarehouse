{{-- Library + helper JS bersama modul Pariwisata. Ditulis inline supaya tidak tergantung file JS lama yang ter-cache. --}}
<script src="https://cdn.jsdelivr.net/npm/apexcharts@3.54.1/dist/apexcharts.min.js"></script>
<script>
(function () {
    const angka = (v, d = 0) => Number(v || 0).toLocaleString('id-ID', { maximumFractionDigits: d, minimumFractionDigits: 0 });
    const rupiah = (v) => 'Rp ' + angka(v);
    const rupiahRingkas = (v) => {
        v = Number(v) || 0;
        const f = (x) => x.toLocaleString('id-ID', { maximumFractionDigits: 2 });
        const t = Math.abs(v);
        if (t >= 1e12) return 'Rp ' + f(v / 1e12) + ' T';
        if (t >= 1e9) return 'Rp ' + f(v / 1e9) + ' M';
        if (t >= 1e6) return 'Rp ' + f(v / 1e6) + ' jt';
        return rupiah(v);
    };
    const persen = (v, d = 1) => angka(v, d) + '%';

    // Palet dashboard (navy-teal-emas)
    const PALET = ['#0a4b78', '#0f766e', '#d4a017', '#2563eb', '#7c3aed', '#dc2626', '#0891b2', '#65a30d', '#db2777', '#ea580c'];
    const NAMA_BULAN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    if (typeof ApexCharts !== 'undefined') {
        window.Apex = {
            chart: { fontFamily: 'inherit', toolbar: { show: false }, animations: { speed: 500, animateGradually: { enabled: false } } },
            grid: { borderColor: '#eef2f7', strokeDashArray: 4 },
            dataLabels: { style: { fontWeight: 600 } },
            tooltip: { theme: 'light' },
            legend: { fontSize: '12px', markers: { radius: 12 } },
            noData: { text: 'Belum ada data untuk pilihan ini', style: { color: '#64748b' } },
        };
    }

    // Membuat grafik dengan aman: bila ApexCharts gagal dimuat, tampilkan pesan.
    function grafik(selector, opsi) {
        const el = document.querySelector(selector);
        if (!el) return;
        if (typeof ApexCharts === 'undefined') { el.innerHTML = '<div class="p-4 text-muted small">Library grafik (ApexCharts) gagal dimuat. Periksa koneksi internet.</div>'; return; }
        try { new ApexCharts(el, opsi).render(); }
        catch (e) { console.error(e); el.innerHTML = '<div class="p-4 text-danger small">Grafik gagal ditampilkan: ' + e.message + '</div>'; }
    }

    // Donut standar dengan total di tengah
    function donut(selector, label, nilai, opsi = {}) {
        const total = nilai.reduce((a, b) => a + Number(b || 0), 0);
        grafik(selector, Object.assign({
            chart: { type: 'donut', height: opsi.height || 340 },
            series: nilai.map(Number), labels: label, colors: opsi.colors || PALET,
            legend: { position: 'bottom' }, stroke: { width: 2 },
            dataLabels: { formatter: (v) => angka(v, 1) + '%', dropShadow: { enabled: false } },
            plotOptions: { pie: { donut: { size: '62%', labels: { show: true,
                value: { fontSize: '18px', fontWeight: 800, formatter: (v) => opsi.rupiah === false ? angka(v) : rupiahRingkas(v) },
                total: { show: true, label: opsi.totalLabel || 'Total', fontSize: '12px',
                         formatter: () => opsi.rupiah === false ? angka(total) : rupiahRingkas(total) } } } } },
            tooltip: { y: { formatter: (v) => opsi.rupiah === false ? angka(v) + (opsi.satuan || '') : rupiah(v) } },
        }, opsi.extra || {}));
    }

    window.DS = { angka, rupiah, rupiahRingkas, persen, PALET, NAMA_BULAN, grafik, donut,
        pendek: (n) => String(n || '').replace(/ Aceh$/, '') };
})();
</script>
