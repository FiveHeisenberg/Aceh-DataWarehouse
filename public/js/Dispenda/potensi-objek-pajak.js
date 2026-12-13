/**
 * Aceh Data Warehouse - Modul Dispenda / Potensi & Sebaran Objek Pajak
 * File: public/js/Dispenda/potensi-objek-pajak.js
 *
 * Menangani: Horizontal Bar (ApexCharts), Donut Split (ApexCharts).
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
    // CHART 1: Horizontal Bar — Sebaran Potensi per Kabupaten/Kota
    // ============================================================
    function initHorizontalBar() {
        const data = readJson("data-potensi-wilayah");
        if (!data || !data.length || typeof window.ApexCharts === "undefined") return;

        const labels = data.map(d => d.daerah);
        const values = data.map(d => Number(d.potensi) || 0);
        const labelsDisplay = data.map(d => d.label); // sudah diformat: "Rp 4,9 M"

        // Tinggi dinamis: minimal 320px, +22px per label (max 23 kab/kota)
        const chartHeight = Math.max(320, labels.length * 22);

        // Warna emerald gradient berdasarkan nilai (distributed)
        const colors = values.map((v, i) => {
            const ratio = values.length > 1 ? i / (values.length - 1) : 0;
            // Emerald gradient: dari #0E7C6B (tergelap) ke #2A9D8F (terang)
            const r = Math.round(14 + (42 - 14) * ratio);
            const g = Math.round(124 + (157 - 124) * ratio);
            const b = Math.round(107 + (143 - 107) * ratio);
            return "rgb(" + r + "," + g + "," + b + ")";
        }).reverse(); // balik supaya paling atas (terbesar) paling gelap

        const options = {
            series: [{ data: values }],
            chart: {
                type: "bar",
                height: chartHeight,
                toolbar: { show: false },
                fontFamily: "'Segoe UI', sans-serif",
                events: {
                    dataPointSelection: function (e, ctx, cfg) {
                        // Optional: click handler
                    }
                }
            },
            plotOptions: {
                bar: {
                    horizontal: true,
                    barHeight: "65%",
                    borderRadius: 4,
                    distributed: true,
                    dataLabels: { position: "top" }
                }
            },
            colors: colors,
            dataLabels: {
                enabled: true,
                formatter: function (val) {
                    return rupiahShort(val);
                },
                style: { fontSize: "11px", fontWeight: 600, colors: ["#0f172a"] },
                offsetX: 5
            },
            xaxis: {
                categories: labels,
                labels: {
                    style: { fontSize: "11px", colors: "#64748b" },
                    formatter: function (val) { return val; }
                },
                axisBorder: { show: false },
                axisTicks: { show: false }
            },
            yaxis: {
                labels: { style: { fontSize: "11px", colors: "#334155" }, maxWidth: 180 }
            },
            legend: { show: false },
            tooltip: {
                theme: "light",
                y: { formatter: (v) => rupiah(v) },
                custom: function ({ series, seriesIndex, dataPointIndex, w }) {
                    const row = data[dataPointIndex];
                    return (
                        "<div class='apexcharts-tooltip-title'>" + row.daerah + "</div>" +
                        "<div class='apexcharts-tooltip-series-group'>" +
                        "<span style='color:" + colors[dataPointIndex] + "'>●</span> Potensi: " + rupiah(row.potensi) +
                        "</div>" +
                        "<div class='apexcharts-tooltip-series-group'>" +
                        "Jumlah Objek: " + row.jumlah_objek.toLocaleString("id-ID") + " Unit" +
                        "</div>"
                    );
                }
            },
            grid: { borderColor: "#eef1f4", strokeDashArray: 4, xaxis: { lines: { show: true } } }
        };

        const chart = new ApexCharts(document.querySelector("#chartPotensiWilayah"), options);
        chart.render();
    }

    // ============================================================
    // CHART 2: Donut Split — Komposisi Potensi per Kategori Pajak
    // ============================================================
    function initDonutKomposisi() {
        const data = readJson("data-komposisi-kategori");
        if (!data || !data.length || typeof window.ApexCharts === "undefined") return;

        // Tambahkan warna ke data
        data.forEach((d, i) => { d.color = d.color || getColor(i); });

        const series = data.map(d => Number(d.total_potensi) || 0);
        const labels = data.map(d => d.nama_pajak);
        const colors = data.map(d => d.color);

        // Center label: "Total Potensi" + total nominal
        const totalPotensi = series.reduce((a, b) => a + b, 0);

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
                            showKomposisiDetail(data[idx]);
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
                            value: { fontSize: "24px", fontWeight: 700, color: "#0F172A", formatter: () => rupiahShort(totalPotensi) },
                            total: {
                                show: true,
                                label: "Total Potensi",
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

        const chart = new ApexCharts(document.querySelector("#chartKomposisiKategori"), options);
        chart.render();

        // Bind click pada baris list di kanan donut
        document.querySelectorAll('#komposisiKategoriList .prc-donut-row').forEach(function (rowEl) {
            const nama = rowEl.getAttribute('data-kategori');
            const hit = data.filter(function (d) { return d.nama_pajak === nama; })[0];

            function openRow() {
                showKomposisiDetail(hit || { nama_pajak: nama, total_potensi: 0, color: '#94a3b8' });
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
        document.querySelectorAll('#komposisiKategoriList .prc-donut-row').forEach(function (rowEl, i) {
            const dot = rowEl.querySelector('.prc-donut-dot');
            const fill = rowEl.querySelector('.prc-donut-fill');
            if (dot && data[i]) dot.style.background = data[i].color;
            if (fill && data[i]) fill.style.background = data[i].color;
        });
    }

    function showKomposisiDetail(row) {
        if (window.PrcDrill && typeof window.PrcDrill.open === "function") {
            window.PrcDrill.open({
                title: "Detail Potensi: " + row.nama_pajak,
                badge: { text: row.nama_pajak, color: row.color || "#0E7C6B" },
                emptyText: "Tidak ada detail untuk kategori ini.",
                columns: [
                    { label: "Kategori Pajak", key: "nama_pajak" },
                    { label: "Total Potensi", key: "total_potensi", render: (v) => ({ text: rupiah(v) }) },
                    { label: "Jumlah Objek", key: "jumlah_objek", render: (v) => ({ text: Number(v || 0).toLocaleString("id-ID") }) },
                    { label: "Persentase", key: "pct", render: (v) => ({ text: Number(v || 0).toFixed(1).replace(".", ",") + "%" }) }
                ],
                rows: [{ nama_pajak: row.nama_pajak, total_potensi: row.total_potensi, jumlah_objek: row.jumlah_objek, pct: row.pct }]
            });
        }
    }

    // ============================================================
    // INIT
    // ============================================================
    function init() {
        initHorizontalBar();
        initDonutKomposisi();
    }

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", init);
    } else {
        init();
    }
})();