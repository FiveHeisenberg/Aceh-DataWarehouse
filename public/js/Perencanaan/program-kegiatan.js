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

        // --- Bar alokasi pagu per SKPA (miliar) ---
        var alokasiEl = document.getElementById("chartAlokasiSkpa");
        if (alokasiEl && data.alokasi && data.alokasi.length) {
            new ApexCharts(alokasiEl, {
                ...base,
                series: [{ data: data.alokasi.map(function (row) { return row.miliar; }) }],
                chart: { ...base.chart, type: "bar", height: 300 },
                plotOptions: { bar: { horizontal: true, barHeight: "55%", borderRadius: 4 } },
                colors: ["#0E7C6B"],
                xaxis: {
                    categories: data.alokasi.map(function (row) { return shortName(row.nama); }),
                    labels: { style: { fontSize: "10px" }, formatter: function (v) { return v + " M"; } },
                },
                yaxis: { labels: { style: { fontSize: "10px" } } },
                tooltip: {
                    theme: "light",
                    y: { formatter: function (v) { return formatMiliar(v); } },
                    custom: function ({ series, seriesIndex, dataPointIndex, w }) {
                        var row = data.alokasi[dataPointIndex];
                        return "<div class='apexcharts-tooltip-title'>" + row.nama + "</div>" +
                               "<div class='apexcharts-tooltip-series-group'>" +
                               "<span style='color:#0E7C6B'>●</span> Pagu: " + formatMiliar(row.miliar) +
                               "</div>";
                    },
                },
            }).render();
        }

        // --- Donut komposisi sumber dana (berdasarkan pagu) - clickable ---
        var sumberEl = document.getElementById("chartSumberDana");
        if (sumberEl && data.sumberDana && data.sumberDana.length) {
            var sumberColors = {
                "APBA": "#0E7C6B",
                "APBN": "#2563EB",
                "Non-APBA / Hibah": "#D97706",
            };
            var chartSumber = new ApexCharts(sumberEl, {
                ...base,
                series: data.sumberDana.map(function (row) { return row.pagu / 1000000000; }),
                chart: { ...base.chart, type: "donut", height: 300, events: {
                    dataPointSelection: function (e, ctx, cfg) {
                        var idx = cfg && cfg.dataPointIndex;
                        if (idx !== undefined && data.sumberDana[idx]) {
                            showSumberDetail(data.sumberDana[idx]);
                        }
                    },
                }},
                labels: data.sumberDana.map(function (row) { return row.label; }),
                colors: data.sumberDana.map(function (row) { return sumberColors[row.label] || row.warna || "#94a3b8"; }),
                plotOptions: { pie: { donut: { size: "58%" } } },
                legend: { show: true, position: 'bottom', fontSize: '12px', markers: { width: 10, height: 10, radius: 10 } },
                tooltip: {
                    theme: "light",
                    y: { formatter: function (v) { return formatMiliar(v); } },
                    custom: function ({ series, seriesIndex, dataPointIndex, w }) {
                        var row = data.sumberDana[dataPointIndex];
                        return "<div class='apexcharts-tooltip-title'>" + row.label + "</div>" +
                               "<div class='apexcharts-tooltip-series-group'>" +
                               "<span style='color:" + (sumberColors[row.label] || row.warna) + "'>●</span> Pagu: " + formatMiliar(row.pagu / 1000000000) +
                               "</div>";
                    },
                },
            });
            chartSumber.render();
            window.PrcDrill.bindChart(sumberEl, data.sumberDana, showSumberDetail);
        }

        function showSumberDetail(row) {
            var items = (data.monitoring || []).filter(function (m) { return m.sumber_dana === row.label; });
            var rows = items.map(function (m) {
                return {
                    kegiatan_skpa: m.nama_kegiatan + " / " + m.skpa,
                    kabupaten: m.kabupaten,
                    tw: "-",
                    nilai_capaian: m.pagu_label,
                    realisasi_anggaran: m.pagu_label,
                    keterangan: m.status,
                };
            });
            window.PrcDrill.open({
                title: "Detail Sumber Dana: " + row.label,
                badge: { text: row.label, color: row.warna },
                emptyText: "Tidak ada kegiatan untuk sumber dana ini.",
                columns: [
                    { label: "Kegiatan / SKPA", key: "kegiatan_skpa" },
                    { label: "Kab/Kota", key: "kabupaten" },
                    { label: "TW", key: "tw" },
                    { label: "Pagu", key: "nilai_capaian" },
                    { label: "Realisasi", key: "realisasi_anggaran" },
                    { label: "Keterangan", key: "keterangan" },
                ],
                rows: rows,
            });
        }

        // --- Stacked Bar: Status Pelaksanaan per SKPA ---
        var statusEl = document.getElementById("chartStatusPerSkpa");
        if (statusEl && data.statusPerSkpa && data.statusPerSkpa.length) {
            var statusOrder = ["Berjalan", "Terkendala", "Belum Mulai"];
            var statusColors = {
                "Berjalan": "#0E7C6B",
                "Terkendala": "#E06D53",
                "Belum Mulai": "#64748B",
            };

            var series = statusOrder.map(function (st) {
                return {
                    name: st,
                    data: data.statusPerSkpa.map(function (row) {
                        return row[st] || 0;
                    }),
                };
            });

            new ApexCharts(statusEl, {
                ...base,
                series: series,
                chart: { ...base.chart, type: "bar", height: 380, stacked: true },
                plotOptions: { bar: { horizontal: true, barHeight: "55%", borderRadius: 0 } },
                colors: statusOrder.map(function (st) { return statusColors[st]; }),
                xaxis: {
                    categories: data.statusPerSkpa.map(function (row) { return shortName(row.skpa); }),
                    labels: { style: { fontSize: "10px" } },
                },
                yaxis: { labels: { style: { fontSize: "10px" } } },
                legend: { position: "bottom", fontSize: "11px", onItemClick: { toggleDataSeries: true } },
                tooltip: {
                    theme: "light",
                    y: { formatter: function (v) { return v + " kegiatan"; } },
                },
            }).render();
        }

        // --- Donut Bidang Urusan ---
        var bidangEl = document.getElementById("chartBidangUrusan");
        if (bidangEl && data.bidangUrusan && data.bidangUrusan.length) {
            var bidangColors = [
                "#0E7C6B", "#2A9D8F", "#3B82F6", "#64748B", "#D97706",
                "#E06D53", "#52B788", "#475569", "#0D7A5F", "#34A889"
            ];
            var chartBidang = new ApexCharts(bidangEl, {
                ...base,
                series: data.bidangUrusan.map(function (row) { return row.pagu / 1000000000; }),
                chart: { ...base.chart, type: "donut", height: 300, events: {
                    dataPointSelection: function (e, ctx, cfg) {
                        var idx = cfg && cfg.dataPointIndex;
                        if (idx !== undefined && data.bidangUrusan[idx]) {
                            showBidangDetail(data.bidangUrusan[idx]);
                        }
                    },
                }},
                labels: data.bidangUrusan.map(function (row) { return row.label; }),
                colors: data.bidangUrusan.map(function (row, i) { return bidangColors[i % bidangColors.length]; }),
                plotOptions: { pie: { donut: { size: "58%" } } },
                legend: { show: true, position: 'bottom', fontSize: '12px', markers: { width: 10, height: 10, radius: 10 } },
                tooltip: {
                    theme: "light",
                    y: { formatter: function (v) { return formatMiliar(v); } },
                },
            });
            chartBidang.render();
            window.PrcDrill.bindChart(bidangEl, data.bidangUrusan, showBidangDetail);
        }

        function showBidangDetail(row) {
            var items = (data.monitoring || []).filter(function (m) { return m.nama_program && (m.nama_program === row.label || m.bidang_urusan === row.label); });
            var rows = items.map(function (m) {
                return {
                    kegiatan_skpa: m.nama_kegiatan + " / " + m.skpa,
                    kabupaten: m.kabupaten,
                    tw: "-",
                    nilai_capaian: m.pagu_label,
                    realisasi_anggaran: m.pagu_label,
                    keterangan: m.status,
                };
            });
            window.PrcDrill.open({
                title: "Detail Bidang Urusan: " + row.label,
                badge: { text: row.label, color: row.warna },
                emptyText: "Tidak ada kegiatan untuk bidang urusan ini.",
                columns: [
                    { label: "Kegiatan / SKPA", key: "kegiatan_skpa" },
                    { label: "Kab/Kota", key: "kabupaten" },
                    { label: "TW", key: "tw" },
                    { label: "Pagu", key: "nilai_capaian" },
                    { label: "Realisasi", key: "realisasi_anggaran" },
                    { label: "Keterangan", key: "keterangan" },
                ],
                rows: rows,
            });
        }
    }

    function init() {
        initCharts();
    }

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", init);
    } else {
        init();
    }
})();