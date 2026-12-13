(function () {
    "use strict";

    function readJson(id) {
        var el = document.getElementById(id);
        if (!el) return null;
        try {
            return JSON.parse(el.textContent || "null");
        } catch (err) {
            console.error("[Perencanaan] Data evaluasi bukan JSON valid:", err);
            return null;
        }
    }

    function scoreColor(score) {
        if (score == null || !isFinite(score)) return "#CBD5E1";
        if (score > 85) return "#0D7A5F";
        if (score >= 70) return "#2A9D8F";
        if (score >= 60) return "#F59E0B";
        return "#E06D53";
    }

    function shortName(s) {
        return String(s).replace(/^Kabupaten\s+/i, "Kab. ").replace(/^Kota\s+/i, "");
    }

    // Label sumbu Y: ringkas nama SKPA agar tidak terpotong ("Dinas ... Aceh" dibuang).
    function skpaAxisLabel(s) {
        return shortName(s).replace(/^Dinas\s+/i, "").replace(/\s+Aceh$/i, "");
    }

    function clamp100(v) {
        return Math.min(100, Math.max(0, v));
    }

    function initCharts() {
        var data = readJson("data-prc-evaluasi");
        if (!data || typeof window.ApexCharts === "undefined") return;

        var base = {
            chart: { toolbar: { show: false }, fontFamily: "'Segoe UI', sans-serif" },
            dataLabels: { enabled: false },
            grid: { borderColor: "#eef1f4", strokeDashArray: 4 },
            tooltip: { theme: "light" },
        };

        // --- Donut predikat kinerja (clickable + center label) ---
        var predikatEl = document.getElementById("chartPredikatEvaluasi");
        if (predikatEl && data.predikat && data.predikat.length) {
            var chartPredikat = new ApexCharts(predikatEl, {
                ...base,
                series: data.predikat.map(function (row) { return row.jumlah; }),
                chart: { ...base.chart, type: "donut", height: 250, events: {
                    dataPointSelection: function (e, ctx, cfg) {
                        var idx = cfg && cfg.dataPointIndex;
                        if (idx !== undefined && data.predikat[idx]) {
                            showPredikatDetail(data.predikat[idx]);
                        }
                    },
                }},
                labels: data.predikat.map(function (row) { return row.label; }),
                colors: data.predikat.map(function (row) { return row.warna; }),
                plotOptions: { pie: { donut: {
                    size: "62%",
                    labels: {
                        show: true,
                        name: { fontSize: "12px", color: "#64748B" },
                        value: { fontSize: "24px", fontWeight: 700, color: "#0F172A" },
                        total: {
                            show: true,
                            label: "Total Evaluasi",
                            fontSize: "12px",
                            color: "#64748B",
                            formatter: function (w) {
                                return w.globals.seriesTotals.reduce(function (a, b) { return a + b; }, 0) + " evaluasi";
                            },
                        },
                    },
                }}},
                legend: { show: false },
                tooltip: { theme: "light", y: { formatter: function (v) { return v + " evaluasi"; } } },
            });
            chartPredikat.render();
            window.PrcDrill.bindChart(predikatEl, data.predikat, showPredikatDetail);

            // Baris rincian di kanan -> buka modal detail yang sama
            document.querySelectorAll('#predikatList .prc-donut-row').forEach(function (rowEl) {
                var label = rowEl.getAttribute('data-predikat');
                var hit = (data.predikat || []).filter(function (p) { return p.label === label; })[0];

                function openRow() {
                    showPredikatDetail(hit || { label: label, jumlah: 0, warna: '#94a3b8' });
                }

                rowEl.addEventListener('click', openRow);
                rowEl.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter' || e.key === ' ') {
                        e.preventDefault();
                        openRow();
                    }
                });
            });
        }

        function showPredikatDetail(row) {
            var items = (data.allEvaluasi || []).filter(function (p) { return p.predikat === row.label; });
            var rows = items.map(function (p) {
                return {
                    kegiatan_skpa: p.skpa,
                    kabupaten: p.kabupaten,
                    skor: Number(p.skor).toFixed(2),
                    predikat: window.PrcDrill.statusBadge(p.predikat),
                    tindak_lanjut: p.tindak_lanjut,
                    keterangan: p.rekomendasi || '-',
                };
            });
            window.PrcDrill.open({
                title: "Evaluasi dengan Predikat " + row.label,
                badge: { text: row.label, color: row.warna },
                emptyText: "Tidak ada evaluasi dengan predikat ini.",
                columns: [
                    { label: "Kegiatan / SKPA", key: "kegiatan_skpa" },
                    { label: "Kab/Kota", key: "kabupaten" },
                    { label: "Skor", key: "skor" },
                    { label: "Predikat", key: "predikat", render: function (v) { return { html: v }; } },
                    { label: "Tindak Lanjut", key: "tindak_lanjut" },
                    { label: "Keterangan", key: "keterangan" },
                ],
                rows: rows,
            });
        }

        // --- Bar status tindak lanjut (clickable) ---
        var tindakEl = document.getElementById("chartTindakLanjut");
        if (tindakEl && data.tindakLanjut && data.tindakLanjut.length) {
            var TL_COLORS = {
                "Dipertahankan": "#0D7A5F",
                "Perlu Percepatan": "#F59E0B",
                "Evaluasi Ulang": "#E06D53",
            };
            var chartTindak = new ApexCharts(tindakEl, {
                ...base,
                series: [{ data: data.tindakLanjut.map(function (row) { return row.jumlah; }) }],
                chart: { ...base.chart, type: "bar", height: 300, events: {
                    dataPointSelection: function (e, ctx, cfg) {
                        var idx = cfg && cfg.dataPointIndex;
                        if (idx !== undefined && data.tindakLanjut[idx]) {
                            showTindakDetail(data.tindakLanjut[idx]);
                        }
                    },
                }},
                plotOptions: { bar: { horizontal: true, barHeight: "42%", borderRadius: 4, distributed: true } },
                colors: data.tindakLanjut.map(function (row) { return TL_COLORS[row.label] || "#94a3b8"; }),
                xaxis: {
                    categories: data.tindakLanjut.map(function (row) { return row.label; }),
                    labels: { style: { fontSize: "11px" } },
                },
                yaxis: { labels: { style: { fontSize: "12px" } } },
                legend: { show: false },
                tooltip: { theme: "light", y: { formatter: function (v) { return v + " evaluasi"; } } },
            });
            chartTindak.render();
            window.PrcDrill.bindChart(tindakEl, data.tindakLanjut, showTindakDetail);

            // Klik batang horizontal -> buka drill-down (bindChart hanya pie/legend)
            tindakEl.addEventListener("click", function (e) {
                var bar = e.target.closest(".apexcharts-bar-area");
                if (!bar) return;
                var j = bar.getAttribute("j");
                var idx = j !== null ? parseInt(j, 10) : NaN;
                if (!isNaN(idx) && data.tindakLanjut[idx]) {
                    showTindakDetail(data.tindakLanjut[idx]);
                }
            });
        }

        function showTindakDetail(row) {
            var items = (data.allEvaluasi || []).filter(function (p) { return p.tindak_lanjut === row.label; });
            var rows = items.map(function (p) {
                return {
                    kegiatan_skpa: p.skpa,
                    kabupaten: p.kabupaten,
                    skor: Number(p.skor).toFixed(2),
                    predikat: window.PrcDrill.statusBadge(p.predikat),
                    rekomendasi: p.rekomendasi || '-',
                };
            });
            window.PrcDrill.open({
                title: "Evaluasi Status " + row.label,
                badge: { text: row.label, color: TL_COLORS[row.label] || "#94a3b8" },
                emptyText: "Tidak ada evaluasi dengan status ini.",
                columns: [
                    { label: "Kegiatan / SKPA", key: "kegiatan_skpa" },
                    { label: "Kab/Kota", key: "kabupaten" },
                    { label: "Skor", key: "skor" },
                    { label: "Predikat", key: "predikat", render: function (v) { return { html: v }; } },
                    { label: "Rekomendasi", key: "rekomendasi" },
                ],
                rows: rows,
            });
        }

        // --- Ranking SKPA (Horizontal Bar) ---
        var rankingEl = document.getElementById("chartRankingSkpa");
        if (rankingEl && data.ranking && data.ranking.length) {
            var rankingValues = data.ranking.map(function (row) { return clamp100(row.skor); });
            var rankingLabels = data.ranking.map(function (row) { return skpaAxisLabel(row.nama); });

            new ApexCharts(rankingEl, {
                ...base,
                series: [{ data: rankingValues }],
                chart: { ...base.chart, type: "bar", height: 300 },
                plotOptions: { bar: { horizontal: true, barHeight: "55%", borderRadius: 4, dataLabels: { position: "top" } } },
                colors: rankingValues.map(scoreColor),
                dataLabels: {
                    enabled: false,
                    formatter: function (v) { return v.toFixed(2) + " poin"; },
                    style: { fontSize: "11px", fontWeight: 600, colors: ["#0f172a"] },
                    offsetX: 5,
                },
                xaxis: {
                    categories: rankingLabels,
                    labels: { style: { fontSize: "12px" } },
                    max: 100,
                },
                yaxis: { labels: { style: { fontSize: "10px" }, maxWidth: 200 } },
                legend: { show: false },
                tooltip: {
                    theme: "light",
                    y: { formatter: function (v) { return v.toFixed(2) + " poin"; } },
                    custom: function ({ series, seriesIndex, dataPointIndex, w }) {
                        var row = data.ranking[dataPointIndex];
                        return "<div class='apexcharts-tooltip-title'>" + row.nama + "</div>" +
                               "<div class='apexcharts-tooltip-series-group'>" +
                               "<span style='color:" + scoreColor(row.skor) + "'>●</span> Skor: " + row.skor.toFixed(2) + " poin" +
                               "</div>";
                    },
                },
            }).render();
        }
    }

    function initRekapFilter() {
        var body = document.getElementById("rekapSkpaBody");
        if (!body) return;

        var pills = Array.prototype.slice.call(document.querySelectorAll("[data-rekap-filter]"));
        var empty = document.getElementById("rekapSkpaEmpty");
        var rows = Array.prototype.slice.call(body.querySelectorAll("tr"));

        function apply(mode) {
            var shown = 0;
            rows.forEach(function (tr) {
                var perhatian = tr.getAttribute("data-perhatian") === "1";
                var visible = mode === "perhatian" ? perhatian : true;
                tr.style.display = visible ? "" : "none";
                if (visible) shown++;
            });
            if (empty) empty.classList.toggle("d-none", shown > 0);
            pills.forEach(function (p) {
                p.classList.toggle("is-active", p.getAttribute("data-rekap-filter") === mode);
            });
        }

        pills.forEach(function (pill) {
            pill.addEventListener("click", function () {
                apply(pill.getAttribute("data-rekap-filter"));
            });
        });
    }

    function init() {
        initCharts();
        initRekapFilter();
    }

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", init);
    } else {
        init();
    }
})();