/**
 * Aceh Data Warehouse - Modul Dispenda / Kepatuhan & Tunggakan Pajak
 * File: public/js/Dispenda/kepatuhan-tunggakan.js
 *
 * Menangani: 100% Stacked Horizontal Bar (ApexCharts), Donut Split (ApexCharts),
 * dan filter pills matriks tabel.
 * Data arrives dari Blade lewat <script type="application/json">.
 */
(function () {
    "use strict";

    const rupiah = (n) => "Rp " + Number(n || 0).toLocaleString("id-ID");
    const rupiahShort = (n) => {
        const v = Number(n || 0);
        if (v >= 1_000_000_000) return "Rp " + (v / 1_000_000_000).toFixed(1).replace(".", ",") + " M";
        if (v >= 1_000_000) return "Rp " + (v / 1_000_000).toFixed(0).replace(".", ",") + " Jt";
        return "Rp " + v.toLocaleString("id-ID");
    };

    // Warna kategori beragam (bukan gradasi) agar mudah dibedakan.
    // Warna dari server (d.color) diprioritaskan; palet ini fallback.
    const KATEGORI_COLORS = [
        "#0E7C6B", "#E8833A", "#2563EB", "#7C3AED",
        "#DC2626", "#0891B2", "#65A30D", "#DB2777"
    ];

    function getColor(index) {
        return KATEGORI_COLORS[index % KATEGORI_COLORS.length];
    }

    function readJson(id) {
        const el = document.getElementById(id);
        if (!el) return null;
        try {
            return JSON.parse(el.textContent || "[]");
        } catch (err) {
            console.error("[Dispenda] Data " + id + " bukan JSON valid:", err);
            return null;
        }
    }

    // ============================================================
    // CHART 1: 100% Stacked Horizontal Bar — Kepatuhan per Daerah
    // ============================================================
    function initStackedBar() {
        const data = readJson("data-chart-kepatuhan");
        if (!data || !data.length || typeof window.ApexCharts === "undefined") return;

        // Urutkan sudah dari server (DESC by % Tidak Patuh)
        const labels = data.map(d => d.daerah);
        const patuhSeries = data.map(d => Number(d.patuh_pct) || 0);
        const tidakPatuhSeries = data.map(d => Number(d.tidak_patuh_pct) || 0);

        // Tinggi dinamis: minimal 320px, +22px per label (max 23 kab/kota)
        const chartHeight = Math.max(320, labels.length * 22);

        const options = {
            series: [
                { name: "Patuh (Lunas)", data: patuhSeries },
                { name: "Tidak Patuh (Belum Lunas)", data: tidakPatuhSeries }
            ],
            chart: {
                type: "bar",
                height: chartHeight,
                stacked: true,
                toolbar: { show: false },
                fontFamily: "'Segoe UI', sans-serif",
                events: {
                    dataPointSelection: function (e, ctx, cfg) {
                        // Optional: click handler for drill-down
                    }
                }
            },
            plotOptions: {
                bar: {
                    horizontal: true,
                    barHeight: "70%",
                    borderRadius: 3,
                    dataLabels: { position: "center" }
                }
            },
            colors: ["#0E7C6B", "#E06D53"],
            dataLabels: {
                enabled: false,
                formatter: function (val) {
                    return val.toFixed(1) + "%";
                },
                style: { fontSize: "11px", fontWeight: 600, colors: ["#fff"] },
                dropShadow: { enabled: true, opacity: 0.3, blur: 2 }
            },
            xaxis: {
                categories: labels,
                max: 100,
                labels: { style: { fontSize: "12px" } },
                axisBorder: { show: false },
                axisTicks: { show: false }
            },
            yaxis: {
                labels: { style: { fontSize: "11px", colors: "#334155" }, maxWidth: 180 }
            },
            legend: {
                show: false // kita pakai legend custom di Blade
            },
            tooltip: {
                theme: "light",
                y: {
                    formatter: function (val, { seriesIndex }) {
                        return val.toFixed(1) + "%";
                    }
                },
                custom: function ({ series, seriesIndex, dataPointIndex, w }) {
                    const row = data[dataPointIndex];
                    const label = seriesIndex === 0 ? "Patuh (Lunas)" : "Tidak Patuh (Belum Lunas)";
                    const val = series[seriesIndex][dataPointIndex];
                    const totalTagihan = row.total;
                    return (
                        "<div class='apexcharts-tooltip-title'>" + row.daerah + "</div>" +
                        "<div class='apexcharts-tooltip-series-group'>" +
                        "<span style='color:" + (seriesIndex === 0 ? "#0E7C6B" : "#E06D53") + "'>●</span> " +
                        label + ": " + val.toFixed(1) + "%" +
                        "</div>" +
                        "<div class='apexcharts-tooltip-series-group'>" +
                        "Total tagihan: " + totalTagihan +
                        "</div>"
                    );
                }
            },
            grid: { borderColor: "#eef1f4", strokeDashArray: 4, xaxis: { lines: { show: true } } }
        };

        const chart = new ApexCharts(document.querySelector("#chartKepatuhanDaerah"), options);
        chart.render();
    }

    // ============================================================
    // CHART 2: Donut Split — Faktor Tunggakan per Kategori Pajak
    // ============================================================
    function initDonutTunggakan() {
        const data = readJson("data-tunggakan-kategori");
        if (!data || !data.length || typeof window.ApexCharts === "undefined") return;

        // Tambahkan warna ke data
        data.forEach((d, i) => { d.color = d.color || getColor(i); });

        const series = data.map(d => Number(d.total_tunggakan) || 0);
        const labels = data.map(d => d.nama_pajak);
        const colors = data.map(d => d.color);

        // Center label: "Tunggakan" + total nominal
        const totalTunggakan = series.reduce((a, b) => a + b, 0);

        const options = {
            series: series,
            chart: {
                type: "donut",
                height: 320,
                toolbar: { show: false },
                fontFamily: "'Segoe UI', sans-serif",
                events: {
                    dataPointSelection: function (e, ctx, cfg) {
                        const idx = cfg && cfg.dataPointIndex;
                        if (idx !== undefined && data[idx]) {
                            showTunggakanDetail(data[idx]);
                        }
                    }
                }
            },
            labels: labels,
            colors: colors,
            plotOptions: {
                pie: {
                    donut: {
                        size: "68%",
                        labels: {
                            show: true,
                            name: { fontSize: "12px", color: "#64748B" },
                            value: { fontSize: "24px", fontWeight: 700, color: "#0F172A", formatter: () => rupiahShort(totalTunggakan) },
                            total: {
                                show: true,
                                label: "Tunggakan",
                                fontSize: "12px",
                                color: "#64748B",
                                formatter: function (w) {
                                    return rupiahShort(w.globals.seriesTotals.reduce((a, b) => a + b, 0));
                                }
                            }
                        }
                    }
                }
            },
            legend: { show: false },
            tooltip: {
                theme: "light",
                y: { formatter: (v) => rupiah(v) }
            },
            dataLabels: { enabled: false }
        };

        const chart = new ApexCharts(document.querySelector("#chartTunggakanKategori"), options);
        chart.render();

        // Bind click pada baris list di kanan donut
        document.querySelectorAll('#tunggakanKategoriList .prc-donut-row').forEach(function (rowEl) {
            const nama = rowEl.getAttribute('data-kategori');
            const hit = data.filter(function (d) { return d.nama_pajak === nama; })[0];

            function openRow() {
                showTunggakanDetail(hit || { nama_pajak: nama, total_tunggakan: 0, color: '#94a3b8' });
            }

            rowEl.addEventListener('click', openRow);
            rowEl.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    openRow();
                }
            });
        });

        // Inject color ke list items
        document.querySelectorAll('#tunggakanKategoriList .prc-donut-row').forEach(function (rowEl, i) {
            const dot = rowEl.querySelector('.prc-donut-dot');
            const fill = rowEl.querySelector('.prc-donut-fill');
            if (dot && data[i]) dot.style.background = data[i].color;
            if (fill && data[i]) fill.style.background = data[i].color;
        });
    }

    function showTunggakanDetail(row) {
        if (window.PrcDrill && typeof window.PrcDrill.open === "function") {
            window.PrcDrill.open({
                title: "Detail Tunggakan: " + row.nama_pajak,
                badge: { text: row.nama_pajak, color: row.color || "#E06D53" },
                emptyText: "Tidak ada detail untuk kategori ini.",
                columns: [
                    { label: "Kategori Pajak", key: "nama_pajak" },
                    { label: "Total Tunggakan", key: "total_tunggakan", render: (v) => ({ text: rupiah(v) }) },
                    { label: "Jumlah Tagihan", key: "jumlah_tagihan", render: (v) => ({ text: Number(v || 0).toLocaleString("id-ID") }) },
                    { label: "Persentase", key: "pct", render: (v) => ({ text: Number(v || 0).toFixed(1).replace(".", ",") + "%" }) }
                ],
                rows: [{ nama_pajak: row.nama_pajak, total_tunggakan: row.total_tunggakan, jumlah_tagihan: row.jumlah_tagihan, pct: row.pct }]
            });
        }
    }

    // ============================================================
    // TABEL MATRIKS: toggle Semua Daerah / Prioritas Penagihan
    // Pakai event delegation + query baris segar setiap klik, supaya
    // tidak bergantung pada timing DOMContentLoaded / daftar elemen lama.
    // ============================================================
    function initMatriksFilter() {
        const statusEl = document.getElementById("matriksStatus");

        function applyFilter(mode, clickedPill) {
            document.querySelectorAll("[data-matriks-filter]").forEach((pill) => {
                const active = pill === clickedPill;
                pill.classList.toggle("is-active", active);
                pill.setAttribute("aria-pressed", active ? "true" : "false");
            });

            const rows = document.querySelectorAll("#matriksBody tr[data-prioritas]");
            let visible = 0;
            rows.forEach((row) => {
                const isPrioritas = row.getAttribute("data-prioritas") === "1";
                const show = mode === "prioritas" ? isPrioritas : true;
                row.classList.toggle("matriks-row-hidden", !show);
                if (show) visible++;
            });

            if (statusEl) {
                statusEl.textContent = mode === "prioritas"
                    ? "Menampilkan " + visible + " daerah prioritas penagihan dari " + rows.length + " daerah"
                    : "Menampilkan semua " + rows.length + " daerah";
            }
        }

        document.addEventListener("click", function (e) {
            const pill = e.target.closest ? e.target.closest("[data-matriks-filter]") : null;
            if (!pill) return;
            applyFilter(pill.getAttribute("data-matriks-filter"), pill);
        });
    }

    // ============================================================
    // INIT
    // ============================================================
    function init() {
        initMatriksFilter();
        initStackedBar();
        initDonutTunggakan();
    }

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", init);
    } else {
        init();
    }
})();