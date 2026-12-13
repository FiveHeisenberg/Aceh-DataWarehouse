(function () {
    "use strict";

    function readJson(id) {
        var el = document.getElementById(id);
        if (!el) return null;
        try {
            return JSON.parse(el.textContent || "null");
        } catch (err) {
            console.error("[Perencanaan] Data target bukan JSON valid:", err);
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
        var data = readJson("data-prc-target");
        if (!data || typeof window.ApexCharts === "undefined") return;

        var base = {
            chart: { toolbar: { show: false }, fontFamily: "'Segoe UI', sans-serif" },
            dataLabels: { enabled: false },
            grid: { borderColor: "#eef1f4", strokeDashArray: 4 },
            tooltip: { theme: "light" },
        };

        // --- Kurva S: kumulatif fisik vs serapan anggaran ---
        var scurveEl = document.getElementById("chartSCurve");
        if (scurveEl && data.kurvaS) {
            new ApexCharts(scurveEl, {
                ...base,
                series: [
                    { name: "Capaian Fisik", data: data.kurvaS.fisik },
                    { name: "Serapan Anggaran", data: data.kurvaS.anggaran },
                ],
                chart: { ...base.chart, type: "line", height: 300 },
                colors: ["#0E7C6B", "#2563EB"],
                stroke: { curve: "smooth", width: 3, colors: ["#0E7C6B", "#2563EB"] },
                fill: {
                    type: "gradient",
                    gradient: { opacityFrom: 0.2, opacityTo: 0.05, stops: [0, 100] },
                },
                markers: { size: 5, strokeWidth: 0 },
                xaxis: {
                    categories: data.kurvaS.label,
                    labels: { style: { fontSize: "10px" } },
                },
                yaxis: {
                    min: 0,
                    max: 100,
                    labels: { style: { fontSize: "10px" }, formatter: function (v) { return v + "%"; } },
                },
                legend: { position: "bottom", fontSize: "11px" },
                tooltip: {
                    theme: "light",
                    y: { formatter: function (v) { return v !== null ? v.toFixed(1) + "%" : "-"; } },
                },
            }).render();
        }

        // --- Grouped bar: fisik vs serapan per SKPA ---
        var groupedEl = document.getElementById("chartGroupedBar");
        if (groupedEl && data.perSkpa && data.perSkpa.length) {
            new ApexCharts(groupedEl, {
                ...base,
                series: [
                    { name: "Capaian Fisik", data: data.perSkpa.map(function (row) { return row.fisik; }) },
                    { name: "Serapan Anggaran", data: data.perSkpa.map(function (row) { return row.serapan; }) },
                ],
                chart: { ...base.chart, type: "bar", height: 380 },
                plotOptions: { bar: { horizontal: true, barHeight: "45%", borderRadius: 4 } },
                colors: ["#0E7C6B", "#2A9D8F"],
                xaxis: {
                    categories: data.perSkpa.map(function (row) { return shortName(row.nama); }),
                    labels: { style: { fontSize: "12px" }, formatter: function (v) { return v + "%"; } },
                    max: 100,
                },
                yaxis: { labels: { style: { fontSize: "12px" } } },
                legend: { position: "bottom", fontSize: "11px" },
                tooltip: {
                    theme: "light",
                    y: { formatter: function (v) { return v.toFixed(2) + "%"; } },
                    custom: function ({ series, seriesIndex, dataPointIndex, w }) {
                        var row = data.perSkpa[dataPointIndex];
                        return "<div class='apexcharts-tooltip-title'>" + row.nama + "</div>" +
                               "<div class='apexcharts-tooltip-series-group'>" +
                               "<span style='color:#0E7C6B'>●</span> Capaian Fisik: " + row.fisik.toFixed(2) + "%" +
                               "</div>" +
                               "<div class='apexcharts-tooltip-series-group'>" +
                               "<span style='color:#2A9D8F'>●</span> Serapan Anggaran: " + row.serapan.toFixed(2) + "%" +
                               "</div>";
                    },
                },
            }).render();
        }

        // --- Donut Komposisi Anomali & Kendala (clickable) ---
        var anomaliEl = document.getElementById("chartAnomaliKendala");
        if (anomaliEl && data.anomaliKendala && data.anomaliKendala.length) {
            var anomaliColors = {
                "Duplikat Laporan": "#E06D53",
                "Jurnal Koreksi": "#E06D53",
                "Over-Target": "#2563EB",
                "Pagu Nol": "#64748B",
                "Tanggal Tidak Valid": "#A855F7",
                "Kendala Lapangan": "#D97706",
            };
            var chartAnomali = new ApexCharts(anomaliEl, {
                ...base,
                series: data.anomaliKendala.map(function (row) { return row.jumlah; }),
                chart: { ...base.chart, type: "donut", height: 300, events: {
                    dataPointSelection: function (e, ctx, cfg) {
                        var idx = cfg && cfg.dataPointIndex;
                        if (idx !== undefined && data.anomaliKendala[idx]) {
                            showAnomaliDetail(data.anomaliKendala[idx]);
                        }
                    },
                }},
                labels: data.anomaliKendala.map(function (row) { return row.label; }),
                colors: data.anomaliKendala.map(function (row) { return anomaliColors[row.label] || row.warna || "#94a3b8"; }),
                plotOptions: { pie: { donut: { size: "58%" } } },
                legend: { show: true, position: 'bottom', fontSize: '12px', markers: { width: 10, height: 10, radius: 10 } },
                tooltip: {
                    theme: "light",
                    y: { formatter: function (v) { return v + " laporan"; } },
                },
            });
            chartAnomali.render();
            window.PrcDrill.bindChart(anomaliEl, data.anomaliKendala, showAnomaliDetail);
        }

        function showAnomaliDetail(row) {
            var items = (data.logKendala || []).filter(function (l) { return l.status === row.label; });
            var rows = items.map(function (l) {
                return {
                    kegiatan_skpa: l.kegiatan + " / " + l.skpa,
                    kabupaten: l.kabupaten,
                    tw: l.triwulan,
                    nilai_capaian: l.fisik_persen + " / " + l.serapan_persen,
                    realisasi_anggaran: l.realisasi_anggaran >= 1000000000
                        ? "Rp " + (l.realisasi_anggaran / 1000000000).toFixed(2) + " M"
                        : "Rp " + (l.realisasi_anggaran / 1000000).toFixed(0) + " Jt",
                    keterangan: l.kendala || '-',
                };
            });
            window.PrcDrill.open({
                title: "Detail " + row.label,
                badge: { text: row.label, color: anomaliColors[row.label] || row.warna },
                emptyText: "Tidak ada laporan untuk kategori ini.",
                columns: [
                    { label: "Kegiatan / SKPA", key: "kegiatan_skpa" },
                    { label: "Kab/Kota", key: "kabupaten" },
                    { label: "TW", key: "tw" },
                    { label: "Fisik / Serapan", key: "nilai_capaian" },
                    { label: "Realisasi Anggaran", key: "realisasi_anggaran" },
                    { label: "Keterangan", key: "keterangan" },
                ],
                rows: rows,
            });
        }

        // --- Bar Chart: Realisasi Anggaran per Triwulan (Pagu vs Realisasi) ---
        var twEl = document.getElementById("chartRealisasiPerTw");
        if (twEl && data.realisasiPerTw && data.realisasiPerTw.length) {
            var paguMax = Math.max.apply(null, data.realisasiPerTw.map(function (row) { return row.pagu_miliar; }));
            var yMax = paguMax > 0 ? paguMax * 1.2 : 100;

            new ApexCharts(twEl, {
                ...base,
                series: [
                    { name: "Pagu", data: data.realisasiPerTw.map(function (row) { return row.pagu_miliar; }) },
                    { name: "Realisasi", data: data.realisasiPerTw.map(function (row) { return row.realisasi_miliar; }) },
                ],
                chart: { ...base.chart, type: "bar", height: 300 },
                plotOptions: { bar: { horizontal: false, columnWidth: "55%", borderRadius: 4 } },
                colors: ["#CBD5E1", "#0E7C6B"],
                xaxis: {
                    categories: data.realisasiPerTw.map(function (row) { return row.triwulan; }),
                    labels: { style: { fontSize: "10px" } },
                },
                yaxis: {
                    min: 0,
                    max: yMax,
                    labels: { style: { fontSize: "12px" }, formatter: function (v) { return formatMiliar(v); } },
                },
                legend: { position: "bottom", fontSize: "11px" },
                tooltip: {
                    theme: "light",
                    y: { formatter: function (v) { return formatMiliar(v); } },
                },
            }).render();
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