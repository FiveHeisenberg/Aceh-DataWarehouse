(function () {
    "use strict";

    function readJson(id) {
        var el = document.getElementById(id);
        if (!el) return null;
        try {
            return JSON.parse(el.textContent || "null");
        } catch (err) {
            console.error("[Perencanaan] Data program bukan JSON valid:", err);
            return null;
        }
    }

    function formatMiliar(value) {
        return "Rp " + Number(value).toLocaleString("id-ID", {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }) + " M";
    }

    function shortName(s) {
        return String(s).replace(/^Kabupaten\s+/i, "Kab. ").replace(/^Kota\s+/i, "");
    }

    function initCharts() {
        var data = readJson("data-prc-program");
        if (!data || typeof window.ApexCharts === "undefined") return;

        var base = {
            chart: { toolbar: { show: false }, fontFamily: "'Segoe UI', sans-serif" },
            dataLabels: { enabled: false },
            grid: { borderColor: "#eef1f4", strokeDashArray: 4 },
            tooltip: { theme: "light" },
        };

        // --- 1. Stacked Horizontal Bar: Alokasi Pagu per Bidang Urusan & Sumber Dana ---
        var alokasiEl = document.getElementById("chartAlokasiBidang");
        if (alokasiEl && data.alokasiBidang && data.alokasiBidang.length) {
            var sumberOrder = ["APBA", "APBN", "Non-APBA / Hibah"];
            var sumberColors = {
                "APBA": "#0E7C6B",
                "APBN": "#2563EB",
                "Non-APBA / Hibah": "#D97706",
            };

            // Totals per source for legend
            var totalPerSource = {};
            sumberOrder.forEach(function (st) {
                totalPerSource[st] = data.alokasiBidang.reduce(function (sum, row) {
                    return sum + (row[st] || 0);
                }, 0);
            });

            var series = sumberOrder.map(function (st) {
                return {
                    name: st + " (" + formatMiliar(totalPerSource[st] / 1000000000) + ")",
                    data: data.alokasiBidang.map(function (row) {
                        return row[st] ? roundM(row[st] / 1000000000) : 0;
                    }),
                };
            });

            new ApexCharts(alokasiEl, {
                ...base,
                series: series,
                chart: { ...base.chart, type: "bar", height: 310, stacked: true },
                plotOptions: { bar: { horizontal: true, barHeight: "55%", borderRadius: 0 } },
                colors: sumberOrder.map(function (st) { return sumberColors[st]; }),
                xaxis: {
                    categories: data.alokasiBidang.map(function (row) { return shortBidang(row.label); }),
                    labels: { style: { fontSize: "10px" }, formatter: function (v) { return v + " M"; } },
                },
                yaxis: { labels: { style: { fontSize: "10px" }, maxWidth: 200 } },
                legend: { position: "bottom", fontSize: "11px", onItemClick: { toggleDataSeries: true } },
                dataLabels: {
                    enabled: true,
                    formatter: function (val, opts) {
                        // Only show total on the last series (Non-APBA / Hibah) at the end of each bar
                        if (opts.seriesIndex === sumberOrder.length - 1) {
                            var row = data.alokasiBidang[opts.dataPointIndex];
                            var total = (row.APBA || 0) + (row.APBN || 0) + (row["Non-APBA / Hibah"] || 0);
                            return formatMiliar(total / 1000000000);
                        }
                        return "";
                    },
                    style: { fontSize: "9px", fontWeight: 700, colors: ["#0f172a"] },
                    offsetX: 5,
                    dropShadow: { enabled: false },
                },
                tooltip: {
                    theme: "light",
                    y: { formatter: function (v) { return formatMiliar(v); } },
                    custom: function ({ series, seriesIndex, dataPointIndex, w }) {
                        var row = data.alokasiBidang[dataPointIndex];
                        var st = sumberOrder[seriesIndex];
                        var val = row[st] ? roundM(row[st] / 1000000000) : 0;
                        return "<div class='apexcharts-tooltip-title'>" + row.label + "</div>" +
                               "<div class='apexcharts-tooltip-series-group'>" +
                               "<span style='color:" + sumberColors[st] + "'>●</span> " + st + ": " + formatMiliar(val) +
                               "</div>";
                    },
                },
            }).render();
        }

        // --- 2. Donut Sumber Dana (Split Layout + Center Label) ---
        var sumberEl = document.getElementById("chartSumberDana");
        if (sumberEl && data.sumberDana && data.sumberDana.length) {
            var sumberColors = {
                "APBA": "#0E7C6B",
                "APBN": "#2563EB",
                "Non-APBA / Hibah": "#D97706",
            };
            var totalPagu = data.sumberDana.reduce(function (sum, r) { return sum + (r.pagu || 0); }, 0);

            var chartSumber = new ApexCharts(sumberEl, {
                ...base,
                series: data.sumberDana.map(function (row) { return roundM(row.pagu / 1000000000); }),
                chart: { ...base.chart, type: "donut", height: 240, events: {
                    dataPointSelection: function (e, ctx, cfg) {
                        var idx = cfg && cfg.dataPointIndex;
                        if (idx !== undefined && data.sumberDana[idx]) {
                            showSumberDetail(data.sumberDana[idx]);
                        }
                    },
                }},
                labels: data.sumberDana.map(function (row) { return row.label; }),
                colors: data.sumberDana.map(function (row) { return sumberColors[row.label] || "#64748b"; }),
                plotOptions: { pie: { donut: {
                    size: "62%",
                    labels: {
                        show: true,
                        name: { fontSize: "12px", color: "#64748B" },
                        value: { fontSize: "22px", fontWeight: 700, color: "#0F172A" },
                        total: {
                            show: true,
                            label: "Total Pagu",
                            fontSize: "12px",
                            color: "#64748B",
                            formatter: function () { return formatMiliar(totalPagu / 1000000000); },
                        },
                    },
                }}},
                legend: { show: false },
                tooltip: {
                    theme: "light",
                    y: { formatter: function (v) { return formatMiliar(v); } },
                    custom: function ({ series, seriesIndex, dataPointIndex, w }) {
                        var row = data.sumberDana[dataPointIndex];
                        var color = sumberColors[row.label] || "#64748b";
                        return "<div class='apexcharts-tooltip-title'>" + row.label + "</div>" +
                               "<div class='apexcharts-tooltip-series-group'>" +
                               "<span style='color:" + color + "'>●</span> Pagu: " + row.pagu_label +
                               "<br><span style='color:" + color + "'>●</span> " + row.pct_label +
                               "<br><span style='color:" + color + "'>●</span> " + row.jumlah + " program" +
                               "</div>";
                    },
                },
            });
            chartSumber.render();
            window.PrcDrill.bindChart(sumberEl, data.sumberDana, showSumberDetail);

            // Rows in right panel
            document.querySelectorAll('#sumberDanaList .prc-donut-row').forEach(function (rowEl) {
                var key = rowEl.getAttribute('data-sumber');
                var hit = null;
                if (key === 'terbesar' && data.programTerbesar) {
                    hit = { label: 'Pagu Terbesar', nama_program: data.programTerbesar.nama_pendek, pagu: data.programTerbesar.pagu, pagu_label: data.programTerbesar.pagu_label };
                } else if (key === 'terkecil' && data.programTerkecil) {
                    hit = { label: 'Pagu Terkecil', nama_program: data.programTerkecil.nama_pendek, pagu: data.programTerkecil.pagu, pagu_label: data.programTerkecil.pagu_label };
                } else {
                    hit = (data.sumberDana || []).filter(function (p) { return p.label === key; })[0];
                }
                function openRow() {
                    showSumberDetail(hit || { label: key, pagu: 0, pagu_label: 'Rp 0', warna: '#94a3b8' });
                }
                rowEl.addEventListener('click', openRow);
                rowEl.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); openRow(); }
                });
            });
        }

        function showSumberDetail(row) {
            var items = (data.monitoring || []).filter(function (m) { return m.sumber_dana === row.label; });
            var rows = items.map(function (m) {
                return {
                    kegiatan_skpa: m.nama_kegiatan + " / " + m.skpa,
                    kabupaten: m.kabupaten,
                    pagu: m.pagu_label,
                    status: m.status,
                };
            });
            window.PrcDrill.open({
                title: "Detail Sumber Dana: " + row.label,
                badge: { text: row.label, color: row.warna || "#64748b" },
                emptyText: "Tidak ada kegiatan untuk sumber dana ini.",
                columns: [
                    { label: "Kegiatan / SKPA", key: "kegiatan_skpa" },
                    { label: "Kab/Kota", key: "kabupaten" },
                    { label: "Pagu", key: "pagu" },
                    { label: "Status", key: "status" },
                ],
                rows: rows,
            });
        }

        // --- 3. Stacked Horizontal Bar: Status Pelaksanaan per SKPA ---
        var statusEl = document.getElementById("chartStatusPerSkpa");
        if (statusEl && data.statusPerSkpa && data.statusPerSkpa.length) {
            var statusOrder = ["Berjalan", "Terkendala", "Belum Mulai"];
            var statusColors = {
                "Berjalan": "#0E7C6B",
                "Terkendala": "#E06D53",
                "Belum Mulai": "#94A3B8",
            };
            var statusTotals = data.statusTotals || {};

            var series = statusOrder.map(function (st) {
                return {
                    name: st + " (" + (statusTotals[st] || 0) + ")",
                    data: data.statusPerSkpa.map(function (row) {
                        return row[st] || 0;
                    }),
                };
            });

            var chartStatus = new ApexCharts(statusEl, {
                ...base,
                series: series,
                chart: { ...base.chart, type: "bar", height: 300, stacked: true },
                plotOptions: { bar: { horizontal: true, barHeight: "55%", borderRadius: 0 } },
                colors: statusOrder.map(function (st) { return statusColors[st]; }),
                xaxis: {
                    categories: data.statusPerSkpa.map(function (row) { return shortName(row.skpa); }),
                    labels: { style: { fontSize: "10px" } },
                },
                yaxis: { labels: { style: { fontSize: "10px" }, maxWidth: 200 } },
                legend: { position: "bottom", fontSize: "11px", onItemClick: { toggleDataSeries: true } },
                dataLabels: {
                    enabled: true,
                    formatter: function (val, opts) {
                        if (opts.seriesIndex === statusOrder.length - 1) {
                            var row = data.statusPerSkpa[opts.dataPointIndex];
                            var total = (row.Berjalan || 0) + (row.Terkendala || 0) + (row["Belum Mulai"] || 0);
                            return total + " keg";
                        }
                        return "";
                    },
                    style: { fontSize: "9px", fontWeight: 700, colors: ["#0f172a"] },
                    offsetX: 5,
                    dropShadow: { enabled: false },
                },
                tooltip: {
                    theme: "light",
                    y: { formatter: function (v) { return v + " kegiatan"; } },
                    custom: function ({ series, seriesIndex, dataPointIndex, w }) {
                        var row = data.statusPerSkpa[dataPointIndex];
                        var st = statusOrder[seriesIndex];
                        var val = row[st] || 0;
                        if (!val) return "";
                        return "<div class='apexcharts-tooltip-title'>" + row.skpa + "</div>" +
                               "<div class='apexcharts-tooltip-series-group'>" +
                               "<span style='color:" + statusColors[st] + "'>●</span> " + st + ": " + val + " kegiatan" +
                               "</div>";
                    },
                },
            });
            chartStatus.render();

            // Click bar handler for status per SKPA
            statusEl.addEventListener("click", function (e) {
                var bar = e.target.closest(".apexcharts-bar-area");
                if (!bar) return;
                var j = bar.getAttribute("j");
                var idx = j !== null ? parseInt(j, 10) : NaN;
                if (!isNaN(idx) && data.statusPerSkpa[idx]) {
                    showStatusDetail(data.statusPerSkpa[idx]);
                }
            });
        }

        function showStatusDetail(row) {
            var items = (data.monitoring || []).filter(function (m) { return m.skpa === row.skpa; });
            var rows = items.map(function (m) {
                return {
                    kegiatan_skpa: m.nama_kegiatan + " / " + m.skpa,
                    kabupaten: m.kabupaten,
                    pagu: m.pagu_label,
                    status: m.status,
                };
            });
            window.PrcDrill.open({
                title: "Kegiatan di " + row.skpa,
                badge: { text: row.total + " kegiatan", color: "#0E7C6B" },
                emptyText: "Tidak ada kegiatan di SKPA ini.",
                columns: [
                    { label: "Kegiatan / SKPA", key: "kegiatan_skpa" },
                    { label: "Kab/Kota", key: "kabupaten" },
                    { label: "Pagu", key: "pagu" },
                    { label: "Status", key: "status" },
                ],
                rows: rows,
            });
        }

        // --- 4. Horizontal Bar: Top 8 Wilayah ---
        var wilayahEl = document.getElementById("chartTopWilayah");
        if (wilayahEl && data.topWilayah && data.topWilayah.length) {
            var wilayahColors = data.topWilayah.map(function () { return "#2A9D8F"; });

            new ApexCharts(wilayahEl, {
                ...base,
                series: [{ data: data.topWilayah.map(function (row) { return row.kegiatan; }) }],
                chart: { ...base.chart, type: "bar", height: 300, events: {
                    dataPointSelection: function (e, ctx, cfg) {
                        var idx = cfg && cfg.dataPointIndex;
                        if (idx !== undefined && data.topWilayah[idx]) {
                            showWilayahDetail(data.topWilayah[idx]);
                        }
                    },
                }},
                plotOptions: { bar: { horizontal: true, barHeight: "55%", borderRadius: 4, distributed: true } },
                colors: wilayahColors,
                xaxis: {
                    categories: data.topWilayah.map(function (row) { return row.label; }),
                    labels: { style: { fontSize: "10px" } },
                },
                yaxis: { labels: { style: { fontSize: "11px" }, maxWidth: 170 } },
                legend: { show: false },
                dataLabels: {
                    enabled: true,
                    formatter: function (val, opts) {
                        var row = data.topWilayah[opts.dataPointIndex];
                        return row.kegiatan + " keg | " + row.pagu_label;
                    },
                    style: { fontSize: "9px", fontWeight: 700, colors: ["#0f172a"] },
                    offsetX: 5,
                    dropShadow: { enabled: false },
                },
                tooltip: {
                    theme: "light",
                    custom: function ({ series, seriesIndex, dataPointIndex, w }) {
                        var row = data.topWilayah[dataPointIndex];
                        return "<div class='apexcharts-tooltip-title'>" + row.nama + "</div>" +
                               "<div class='apexcharts-tooltip-series-group'>" +
                               "<span style='color:#2A9D8F'>●</span> Kegiatan: " + row.kegiatan +
                               "<br><span style='color:#2A9D8F'>●</span> Pagu: " + row.pagu_label +
                               "</div>";
                    },
                },
            }).render();

            // Click bar handler
            wilayahEl.addEventListener("click", function (e) {
                var bar = e.target.closest(".apexcharts-bar-area");
                if (!bar) return;
                var j = bar.getAttribute("j");
                var idx = j !== null ? parseInt(j, 10) : NaN;
                if (!isNaN(idx) && data.topWilayah[idx]) {
                    showWilayahDetail(data.topWilayah[idx]);
                }
            });
        }

        function showWilayahDetail(row) {
            var items = (data.monitoring || []).filter(function (m) { return m.kabupaten === row.nama; });
            var rows = items.map(function (m) {
                return {
                    kegiatan_skpa: m.nama_kegiatan + " / " + m.skpa,
                    kabupaten: m.kabupaten,
                    pagu: m.pagu_label,
                    status: m.status,
                };
            });
            window.PrcDrill.open({
                title: "Kegiatan di " + row.nama,
                badge: { text: row.kegiatan + " kegiatan", color: "#2A9D8F" },
                emptyText: "Tidak ada kegiatan di wilayah ini.",
                columns: [
                    { label: "Kegiatan / SKPA", key: "kegiatan_skpa" },
                    { label: "Kab/Kota", key: "kabupaten" },
                    { label: "Pagu", key: "pagu" },
                    { label: "Status", key: "status" },
                ],
                rows: rows,
            });
        }
    }

    function initPortfolioFilter() {
        var body = document.getElementById("portfolioBody");
        if (!body) return;

        var pills = Array.prototype.slice.call(document.querySelectorAll("[data-portfolio-filter]"));
        var empty = document.getElementById("portfolioEmpty");
        var rows = Array.prototype.slice.call(body.querySelectorAll("tr"));

        function apply(mode) {
            var shown = 0;
            rows.forEach(function (tr) {
                var kendala = tr.getAttribute("data-kendala") === "1";
                var visible = mode === "kendala" ? kendala : true;
                tr.style.display = visible ? "" : "none";
                if (visible) shown++;
            });
            if (empty) empty.classList.toggle("d-none", shown > 0);
            pills.forEach(function (p) {
                p.classList.toggle("is-active", p.getAttribute("data-portfolio-filter") === mode);
            });
        }

        pills.forEach(function (pill) {
            pill.addEventListener("click", function () {
                apply(pill.getAttribute("data-portfolio-filter"));
            });
        });
    }

    function roundM(v) {
        return Math.round(v * 100) / 100;
    }

    function shortBidang(s) {
        return String(s)
            .replace(/^Pendidikan$/, "Pendidikan")
            .replace(/^Kesehatan$/, "Kesehatan")
            .replace(/^Pekerjaan Umum/, "Pekerjaan Umum")
            .replace(/^Pertanian$/, "Pertanian")
            .replace(/^Perhubungan$/, "Perhubungan")
            .replace(/^Sosial$/, "Sosial")
            .replace(/^Lingkungan$/, "Lingkungan")
            .replace(/^Energi.*/, "Energi &amp; SDA");
    }

    function init() {
        initCharts();
        initPortfolioFilter();
    }

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", init);
    } else {
        init();
    }
})();