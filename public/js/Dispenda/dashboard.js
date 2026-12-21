/**
 * Aceh Data Warehouse - Modul Dispenda / Ringkasan Pendapatan
 * File: public/js/Dispenda/dashboard.js
 *
 * Menangani: peta choropleth Leaflet, grafik tren (Chart.js), dan pencarian tabel wilayah.
 * Data arrives dari Blade lewat <script type="application/json">.
 */
(function () {
    "use strict";

    const rupiah = (n) => "Rp " + Number(n || 0).toLocaleString("id-ID");

    // Skala transparan: kuning -> oranye -> merah -> merah tua.
    const STOPS = [
        [254, 243, 199],
        [251, 191, 36],
        [249, 115, 22],
        [127, 29, 29],
    ];
    const normalizeName = (s) => String(s || "").replace(/^(Kabupaten|Kota)\s+/i, "").trim();

    /**
     * Buat skala warna yang lebih responsif:
     * - pakai quantile (berdasarkan rank/urutan) agar sebaran warna merata
     * - nilai 0 tetap abu-abu muda (tidak transparan penuh)
     * - min non-zero jadi kuning terang, max jadi merah tua
     */
    function makeScale(values) {
        // Filter nilai > 0 untuk hitung kuantil
        const nonZero = values.filter(v => v > 0).sort((a, b) => a - b);
        const hasData = nonZero.length > 0;

        // Threshold kuantil: 0, 25%, 50%, 75%, 100%
        const thresholds = hasData
            ? [
                0,
                nonZero[Math.floor(nonZero.length * 0.25)],
                nonZero[Math.floor(nonZero.length * 0.50)],
                nonZero[Math.floor(nonZero.length * 0.75)],
                nonZero[nonZero.length - 1],
            ]
            : [0, 1, 2, 3, 4]; // fallback

        return (v) => {
            if (v <= 0) return "rgba(220, 220, 220, 0.5)"; // abu-abu untuk 0/tidak ada data

            // Cari segment kuantil
            let seg = 0;
            while (seg < 4 && v > thresholds[seg + 1]) seg++;

            const t = seg / 4; // 0, 0.25, 0.5, 0.75, 1
            const numSegments = STOPS.length - 1;
            const scaledT = t * numSegments;
            const idx = Math.min(Math.floor(scaledT), numSegments - 1);
            const localT = scaledT - idx;

            const start = STOPS[idx];
            const end = STOPS[idx + 1];

            const c = start.map((startVal, i) => Math.round(startVal + (end[i] - startVal) * localT));
            const opacity = 0.6 + (t * 0.35); // min opacity 0.6 biar keliatan
            return "rgba(" + c[0] + ", " + c[1] + ", " + c[2] + ", " + opacity + ")";
        };
    }

    // ------------------------------------------------------------- tabel cari
    const search = document.getElementById("wilayah-search");
    const tbody = document.getElementById("wilayah-tbody");
    const counter = document.getElementById("wilayah-count");

    if (search && tbody) {
        const rows = Array.from(tbody.querySelectorAll("tr[data-nama]"));
        const emptyRow = document.getElementById("wilayah-empty");
        const total = rows.length;

        search.addEventListener("input", () => {
            const keyword = search.value.trim().toLowerCase();
            let shown = 0;

            rows.forEach((row) => {
                const match = row.dataset.nama.includes(keyword);
                row.hidden = !match;
                if (match) shown++;
            });

            if (emptyRow) emptyRow.hidden = shown > 0;
            if (counter) counter.textContent = shown + " baris";
        });

        if (counter) counter.textContent = total + " baris";
    }

    // ------------------------------------------------------------ grafik tren
    const trenEl = document.getElementById("chart-tren");
    const trenSrc = document.getElementById("data-tren");
    let trenChart = null;

    if (trenEl && trenSrc && typeof Chart !== "undefined") {
        const taxTrend = JSON.parse(trenSrc.textContent || "[]");
        const labels = taxTrend.map((r) => r.month);
        // Cast eksplisit: PDO bisa mengirim string, Chart.js tidak meng-cast sendiri.
        const values = taxTrend.map((r) => Number(r.pajak) || 0);

        trenChart = new Chart(trenEl, {
            type: "line",
            data: {
                labels: labels,
                datasets: [
                    {
                        label: "Penerimaan Pajak",
                        data: values,
                        borderColor: "#0d9488",
                        borderWidth: 3,
                        tension: 0.3,
                        pointRadius: 4,
                        pointBackgroundColor: "#0d9488",
                        pointHoverRadius: 6,
                        fill: true,
                        backgroundColor: (ctx) => {
                            const { ctx: c, chartArea } = ctx.chart;
                            if (!chartArea) return "rgba(13, 148, 136, .15)";
                            const g = c.createLinearGradient(0, chartArea.top, 0, chartArea.bottom);
                            g.addColorStop(0, "rgba(13, 148, 136, .25)");
                            g.addColorStop(1, "rgba(13, 148, 136, .02)");
                            return g;
                        },
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: (item) => rupiah(item.parsed.y),
                        },
                    },
                },
                scales: {
                    x: { grid: { display: false }, ticks: { color: "#6b7280" } },
                    y: {
                        grid: { color: "#e5e7eb", borderDash: [3, 3] },
                        ticks: {
                            color: "#6b7280",
                            callback: (v) => Number(v / 1e6).toLocaleString("id-ID") + " Jt",
                        },
                    },
                },
            },
        });
    }

    // ----------------------------------------- filter wilayah AJAX (tanpa reload)
    const wilayahSelect = document.getElementById("filter-wilayah");
    const tahunSelect = document.getElementById("filter-tahun");
    const tanpaTanggalAlert = document.getElementById("tanpa-tanggal-alert");
    const tanpaTanggalNominal = document.getElementById("tanpa-tanggal-nominal");

    if (wilayahSelect && trenChart) {
        let activeController = null;

        wilayahSelect.addEventListener("change", async () => {
            const baseUrl = wilayahSelect.dataset.trenUrl;
            if (!baseUrl) return;

            if (activeController) activeController.abort();
            activeController = new AbortController();

            const url = new URL(baseUrl, window.location.origin);
            if (tahunSelect?.value) url.searchParams.set("tahun", tahunSelect.value);
            url.searchParams.set("wilayah_id", wilayahSelect.value);

            wilayahSelect.disabled = true;
            if (trenEl) trenEl.style.opacity = "0.45";

            try {
                const res = await fetch(url.toString(), {
                    signal: activeController.signal,
                    headers: {
                        "Accept": "application/json",
                        "X-Requested-With": "XMLHttpRequest",
                    },
                });
                if (!res.ok) throw new Error("HTTP " + res.status);

                const data = await res.json();
                const trend = Array.isArray(data.taxTrend) ? data.taxTrend : [];

                trenChart.data.labels = trend.map((r) => r.month);
                trenChart.data.datasets[0].data = trend.map((r) => Number(r.pajak) || 0);
                trenChart.update();

                const tanpaTanggal = Number(data.tanpaTanggalPendapatan) || 0;
                if (tanpaTanggalAlert && tanpaTanggalNominal) {
                    tanpaTanggalNominal.textContent = rupiah(tanpaTanggal);
                    tanpaTanggalAlert.classList.toggle("d-none", tanpaTanggal <= 0);
                }

                const nextPageUrl = new URL(window.location.href);
                if (tahunSelect?.value) nextPageUrl.searchParams.set("tahun", tahunSelect.value);
                nextPageUrl.searchParams.set("wilayah_id", wilayahSelect.value);
                window.history.replaceState({}, "", nextPageUrl.toString());
            } catch (err) {
                if (err.name !== "AbortError") {
                    console.error("Gagal memuat tren wilayah:", err);
                }
            } finally {
                wilayahSelect.disabled = false;
                if (trenEl) trenEl.style.opacity = "1";
            }
        });
    }

    // ------------------------------------------------------------------- peta
    const mapEl = document.getElementById("peta-pendapatan");
    const revenueSrc = document.getElementById("data-revenue");

    if (mapEl && typeof L !== "undefined" && revenueSrc) {
        // Baris = { id, name, value (juta, buat skala warna), total (rupiah), label (sudah diformat backend: "Rp 474 Jt" / "Rp 4,9 M") }
        const revenue = JSON.parse(revenueSrc.textContent || "[]");
        const byName = new Map(revenue.map((r) => [normalizeName(r.name), r]));
        const values = revenue.map((r) => Number(r.value) || 0);
        const colorScale = makeScale(values);

        const map = L.map(mapEl, { scrollWheelZoom: false, zoomControl: true }).setView([4.9, 96.8], 8);
        L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
            attribution: "&copy; OpenStreetMap",
            maxZoom: 20,
        }).addTo(map);

        const geojsonUrl = document.querySelector("meta[name=\"geojson-url\"]")?.content;

        let geoLayer = null;

        fetch(geojsonUrl)
            .then((r) => r.json())
            .then((geojson) => {
                geoLayer = L.geoJSON(geojson, {
                    style: (feature) => ({
                        color: "rgba(255,255,255,0.8)",
                        weight: 1,
                        fillColor: colorScale(Number(byName.get(normalizeName(feature.properties.name))?.value) || 0),
                        fillOpacity: 0.72,
                    }),
                    onEachFeature: (feature, lyr) => {
                        const nama = feature.properties.name;
                        const row = byName.get(normalizeName(nama));

                        const keteranganNilai = row?.label || "Belum ada realisasi pembayaran";
                        lyr.bindTooltip("<div><strong>" + nama + "</strong><br>" + keteranganNilai + "</div>", {
                            sticky: true,
                            className: "map-tip",
                            direction: "top",
                            offset: [0, -8],
                        });

                        lyr.on({
                            mouseover: (e) => e.target.setStyle({
                                weight: 1.5,
                                fillOpacity: 0.98,
                            }),
                            mouseout: (e) => geoLayer.resetStyle(e.target),
                        });
                    },
                }).addTo(map);

                map.fitBounds(geoLayer.getBounds(), { padding: [12, 12] });
            })
            .catch((err) => console.error("Gagal memuat peta GeoJSON:", err));
    }
})();
