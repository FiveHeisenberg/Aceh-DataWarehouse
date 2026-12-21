(function () {
    "use strict";

    const registry = {};

    const fmt1 = (value) => Number(value).toLocaleString("id-ID", {
        minimumFractionDigits: 1,
        maximumFractionDigits: 1,
    });

    const escapeHtml = (value) => String(value == null ? "" : value)
        .replace(/[&<>"'"']/g, (ch) => ({
            "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;",
        }[ch]));

    const norm = (value) => String(value || "")
        .replace(/^Kabupaten\s+/i, "")
        .replace(/^Kota\s+/i, "")
        .replace(/^Kab\.\s+/i, "")
        .trim()
        .toLowerCase()
        .replace(/^bireun$/, "bireuen");

    function loadGeojson(url) {
        return fetch(url)
            .then((response) => {
                if (!response.ok) throw new Error("Gagal memuat GeoJSON");
                return response.json();
            });
    }

    function baseMap(el) {
        const map = L.map(el, {
            scrollWheelZoom: false,
            zoomSnap: 1,
        }).setView([4.7, 96.8], 8);

        L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
            attribution: "&copy; OpenStreetMap",
            maxZoom: 20,
        }).addTo(map);

        return map;
    }

    function buildLandIndex(geojson) {
        const toLatLng = (ring) => ring.map(([lng, lat]) => [lat, lng]);

        const features = (geojson.features || []).map((feature) => {
            const geom = feature.geometry || {};
            const polygons = geom.type === "MultiPolygon" ? geom.coordinates : [geom.coordinates];

            return {
                nama: norm(feature.properties && feature.properties.nama),
                polygons: polygons.map((rings) => rings.map(toLatLng)),
            };
        });

        const pointInRing = (point, ring) => {
            const [y, x] = point;
            let inside = false;

            for (let i = 0, j = ring.length - 1; i < ring.length; j = i++) {
                const [yi, xi] = ring[i];
                const [yj, xj] = ring[j];

                if (((yi > y) !== (yj > y)) && (x < ((xj - xi) * (y - yi)) / (yj - yi) + xi)) {
                    inside = !inside;
                }
            }

            return inside;
        };

        const pointInPolygon = (point, rings) => {
            if (!rings.length || !pointInRing(point, rings[0])) return false;

            for (let i = 1; i < rings.length; i++) {
                if (pointInRing(point, rings[i])) return false;
            }

            return true;
        };

        const contains = (point) => features.some(
            (feature) => feature.polygons.some((rings) => pointInPolygon(point, rings))
        );

        const polygonArea = (rings) => {
            const ring = rings[0];
            let area = 0;

            for (let i = 0; i < ring.length; i++) {
                const [y0, x0] = ring[i];
                const [y1, x1] = ring[(i + 1) % ring.length];
                area += x0 * y1 - x1 * y0;
            }

            return Math.abs(area / 2);
        };

        const centroid = (rings) => {
            const ring = rings[0];
            let area = 0;
            let cx = 0;
            let cy = 0;

            for (let i = 0; i < ring.length; i++) {
                const [y0, x0] = ring[i];
                const [y1, x1] = ring[(i + 1) % ring.length];
                const cross = x0 * y1 - x1 * y0;

                area += cross;
                cx += (x0 + x1) * cross;
                cy += (y0 + y1) * cross;
            }

            area *= 0.5;

            if (Math.abs(area) < 1e-12) return null;

            return [cy / (6 * area), cx / (6 * area)];
        };

        const landPoint = (rings) => {
            const center = centroid(rings);
            if (center && pointInPolygon(center, rings)) return center;

            const ring = rings[0];
            let minLat = Infinity;
            let maxLat = -Infinity;
            let minLng = Infinity;
            let maxLng = -Infinity;

            ring.forEach(([lat, lng]) => {
                minLat = Math.min(minLat, lat);
                maxLat = Math.max(maxLat, lat);
                minLng = Math.min(minLng, lng);
                maxLng = Math.max(maxLng, lng);
            });

            const bboxCenter = [(minLat + maxLat) / 2, (minLng + maxLng) / 2];
            if (pointInPolygon(bboxCenter, rings)) return bboxCenter;

            for (let i = 1; i < 20; i++) {
                for (let j = 1; j < 20; j++) {
                    const candidate = [
                        minLat + ((maxLat - minLat) * i) / 20,
                        minLng + ((maxLng - minLng) * j) / 20,
                    ];

                    if (pointInPolygon(candidate, rings)) return candidate;
                }
            }

            return center || bboxCenter;
        };

        const findFeature = (kabupaten) => {
            const key = norm(kabupaten);

            return features.find((item) => item.nama === key)
                || features.find((item) => item.nama && key && (item.nama.includes(key) || key.includes(item.nama)));
        };

        const snap = (kabupaten, point) => {
            const feature = findFeature(kabupaten);

            if (!feature || !feature.polygons.length) return point;

            let largest = feature.polygons[0];
            let largestArea = -1;

            feature.polygons.forEach((rings) => {
                const area = polygonArea(rings);
                if (area > largestArea) {
                    largestArea = area;
                    largest = rings;
                }
            });

            return landPoint(largest);
        };

        // null = kabupaten tidak ada di GeoJSON, jadi titik tidak bisa diverifikasi.
        const inKabupaten = (kabupaten, point) => {
            const feature = findFeature(kabupaten);

            if (!feature) return null;

            return feature.polygons.some((rings) => pointInPolygon(point, rings));
        };

        return { contains, snap, features, inKabupaten };
    }

    function initStasiun() {
        const mapEl = document.getElementById("petaSda");
        const dataEl = document.getElementById("data-stasiun");
        const geojsonUrl = mapEl ? mapEl.dataset.geojson : null;
        if (!mapEl || !geojsonUrl) return;

        const rows = dataEl ? JSON.parse(dataEl.textContent || "[]") : [];
        const ikaEl = document.getElementById("data-peta-ika");
        const ikuEl = document.getElementById("data-peta-iku");
        // Skor null/kosong sengaja dibuang agar kabupaten tanpa sampel tetap berwarna
        // "Tanpa data", bukan 0 (0 akan terbaca sebagai skor perlu perhatian).
        const toScoreMap = (el) => new Map(
            Object.entries(el ? JSON.parse(el.textContent || "{}") : {})
                .filter(([, value]) => value !== null && value !== "" && isFinite(Number(value)))
                .map(([key, value]) => [norm(key), Number(value)])
        );
        const scoreMaps = { ika: toScoreMap(ikaEl), iku: toScoreMap(ikuEl) };
        const hasChoropleth = scoreMaps.ika.size > 0 || scoreMaps.iku.size > 0;

        if (!rows.length && !hasChoropleth) return;

        const map = baseMap(mapEl);
        registry.petaSda = { map, bounds: null };

        const styleUrls = {
            Air: { fill: "#0EA5E9", label: "Stasiun Air" },
            Udara: { fill: "#F59E0B", label: "Stasiun Udara" },
        };

        const markersByJenis = { Air: [], Udara: [] };
        const choropleth = { ika: null, iku: null };
        let activeFilter = "all";
        let activeMode = "stasiun";
        let activeWilayah = "";
        let boundaryLayer = null;

        const scoreBuckets = [
            { min: 80, color: "#0e7c6b", label: "Baik" },
            { min: 60, color: "#7dbe8d", label: "Sedang" },
            { min: 40, color: "#f0a54a", label: "Rendah" },
            { min: 0.0001, color: "#c0503b", label: "Perlu perhatian" },
        ];
        const emptyColor = "#e2e8f0";
        const scoreColor = (value) => {
            const v = Number(value);
            if (!isFinite(v) || v <= 0) return emptyColor;
            for (const bucket of scoreBuckets) {
                if (v >= bucket.min) return bucket.color;
            }
            return emptyColor;
        };

        const subtitleEl = document.getElementById("petaSdaSubtitle");
        const subtitles = {
            stasiun: "Titik stasiun air & udara beserta kabupaten/kota-nya",
            ika: "Warna kabupaten = skor IKA, titik = stasiun pantau",
            iku: "Warna kabupaten = skor IKU, titik = stasiun pantau",
        };
        const setSubtitle = (mode) => {
            if (subtitleEl && subtitles[mode]) subtitleEl.textContent = subtitles[mode];
        };

        const pinSvg = (color, w = 20, h = 28) => `
            <svg width="${w}" height="${h}" viewBox="0 0 30 42" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <path fill-rule="evenodd" clip-rule="evenodd"
                    d="M15 0C6.716 0 0 6.716 0 15c0 11.2 15 27 15 27s15-15.8 15-27C30 6.716 23.284 0 15 0Zm0 8a7 7 0 1 0 0 14 7 7 0 0 0 0-14Z"
                    fill="${color}"/>
            </svg>`;

        const popupHtml = (row, note) => {
            const lines = [
                `<strong>${escapeHtml(row.nama)}</strong>`,
                `${escapeHtml(row.jenis)} &middot; ${escapeHtml(row.kabupaten)}`,
                `Status: ${row.aktif ? "Aktif" : "Tidak aktif"}`,
            ];

            const isUdara = row.jenis === "Udara";

            if (isUdara) {
                if (row.udara) {
                    lines.push(
                        `<span style="color:#b45309;font-weight:600">ISPU: ${escapeHtml(row.udara.status)}</span>` +
                        ` &middot; IKU ${fmt1(row.udara.skor)}`
                    );
                    lines.push(`<span style="color:#64748b">Pengukuran udara: ${escapeHtml(row.udara.tanggal || "-")}</span>`);
                } else {
                    lines.push('<span style="color:#94a3b8">Belum ada data pengukuran udara</span>');
                }
            } else {
                if (row.air) {
                    lines.push(
                        `<span style="color:#0e7c6b;font-weight:600">Mutu air: ${escapeHtml(row.air.status)}</span>` +
                        ` &middot; IKA ${fmt1(row.air.skor)}`
                    );
                    lines.push(`<span style="color:#64748b">Pengukuran air: ${escapeHtml(row.air.tanggal || "-")}</span>`);
                } else {
                    lines.push('<span style="color:#94a3b8">Belum ada data pengukuran air</span>');
                }
            }

            if (note) {
                lines.push(`<em style="color:#94a3b8;font-size:11px">${escapeHtml(note)}</em>`);
            }

            return lines.join("<br>");
        };

        const addMarker = (row, point, note) => {
            const jenis = row.jenis === "Udara" ? "Udara" : "Air";

            const marker = L.marker(point, {
                icon: L.divIcon({
                    className: "sda-pin-marker",
                    html: pinSvg(styleUrls[jenis].fill),
                    iconSize: [20, 28],
                    iconAnchor: [10, 28],
                    popupAnchor: [0, -25],
                }),
                riseOnHover: true,
                title: row.nama || "",
            });

            marker._jenis = jenis;
            marker._wilayahNorm = norm(row.kabupaten);
            marker.bindPopup(popupHtml(row, note));
            markersByJenis[jenis].push(marker);
        };

        // Titik stasiun memakai dua state yang sama di semua mode: filter jenis
        // (Semua/Air/Udara) dan kabupaten terpilih pada dropdown peta.
        const markerVisible = (marker) => {
            const allowed = activeFilter === "all" || activeFilter === marker._jenis;
            const inWilayah = !activeWilayah || marker._wilayahNorm === activeWilayah;

            return allowed && inWilayah;
        };

        const syncMarkers = () => {
            Object.keys(markersByJenis).forEach((jenis) => {
                markersByJenis[jenis].forEach((marker) => {
                    const show = markerVisible(marker);

                    if (show && !map.hasLayer(marker)) marker.addTo(map);
                    if (!show && map.hasLayer(marker)) map.removeLayer(marker);
                });
            });
        };

        const addLegend = () => {
            const legend = L.control({ position: "bottomright" });
            legend.onAdd = function () {
                const div = L.DomUtil.create("div", "sda-map-legend");
                div.id = "sdaMapLegend";
                return div;
            };
            legend.addTo(map);
        };

        const updateLegend = () => {
            const div = document.getElementById("sdaMapLegend");
            if (!div) return;

            const pinRows = `
                <div style="display:flex;align-items:center;gap:.4rem;">${pinSvg(styleUrls.Air.fill, 11, 15)} ${styleUrls.Air.label}</div>
                <div style="display:flex;align-items:center;gap:.4rem;">${pinSvg(styleUrls.Udara.fill, 11, 15)} ${styleUrls.Udara.label}</div>
            `;

            if (activeMode === "stasiun") {
                div.innerHTML = `
                    <div class="sda-map-legend-title">Jenis stasiun</div>
                    ${pinRows}
                `;
            } else {
                div.innerHTML = `
                    <div class="sda-map-legend-title">${activeMode === "ika" ? "Skor IKA" : "Skor IKU"}</div>
                    ${scoreBuckets.map((b) => `<div><span class="sda-map-legend-swatch" style="background:${b.color}"></span>${b.label}</div>`).join("")}
                    <div><span class="sda-map-legend-swatch" style="background:${emptyColor}"></span>Tanpa data</div>
                    <div class="mt-1 pt-1" style="border-top:1px solid #e2e8f0;">${pinRows}</div>
                `;
            }
        };

        const filterWrap = document.querySelector("[data-station-filters]");
        const mapWilayahFilter = document.getElementById("filterMapWilayah");

        // Gaya poligon dipakai bersama oleh layer choropleth dan saat mouseout,
        // supaya highlight kabupaten terpilih tidak hilang setelah hover.
        const polygonStyle = (feature) => {
            const nama = norm(feature && feature.properties && feature.properties.nama);
            const isSelected = Boolean(activeWilayah) && nama === activeWilayah;

            return {
                weight: isSelected ? 3 : 1.2,
                color: isSelected ? "#0f172a" : "rgba(255, 255, 255, .9)",
                fillOpacity: isSelected ? 0.95 : 0.82,
            };
        };

        const syncChoropleth = () => {
            ["ika", "iku"].forEach((key) => {
                const layer = choropleth[key];
                if (!layer) return;

                const show = activeMode === key;
                if (show && !map.hasLayer(layer)) layer.addTo(map);
                if (!show && map.hasLayer(layer)) map.removeLayer(layer);

                layer.eachLayer((polygon) => polygon.setStyle(polygonStyle(polygon.feature)));
            });
        };

        // Satu titik render untuk titik + poligon: mode, jenis stasiun, dan wilayah
        // selalu dihitung bersama sehingga tidak ada lapisan yang saling menimpa.
        const render = () => {
            syncMarkers();
            syncChoropleth();
        };

        const setFilter = (filter) => {
            activeFilter = filter || "all";

            if (filterWrap) {
                filterWrap.querySelectorAll("[data-station-filter]").forEach((btn) => {
                    btn.classList.toggle("is-active", (btn.dataset.stationFilter || "all") === activeFilter);
                });
            }
        };

        const applyMode = (mode) => {
            activeMode = mode;

            // Default jenis mengikuti mode: IKA tampil bersama stasiun air, IKU bersama
            // stasiun udara. Tombol Semua/Air/Udara tetap bisa menimpa pilihan ini.
            setFilter(mode === "ika" ? "Air" : mode === "iku" ? "Udara" : "all");

            render();
            updateLegend();
            setSubtitle(mode);
        };

        const modeWrap = document.querySelector("[data-map-mode]");
        if (modeWrap) {
            modeWrap.querySelectorAll("[data-map-mode]").forEach((button) => {
                button.addEventListener("click", () => {
                    const mode = button.dataset.mapMode || "stasiun";
                    if (mode === activeMode) return;

                    modeWrap.querySelectorAll("[data-map-mode]").forEach((btn) => {
                        btn.classList.toggle("is-active", btn === button);
                    });

                    applyMode(mode);
                });
            });
        }

        if (filterWrap) {
            filterWrap.querySelectorAll("[data-station-filter]").forEach((button) => {
                button.addEventListener("click", () => {
                    setFilter(button.dataset.stationFilter || "all");
                    render();
                });
            });
        }

        if (mapWilayahFilter) {
            mapWilayahFilter.addEventListener("change", () => {
                activeWilayah = norm(mapWilayahFilter.value);
                render();
            });
        }

        const drawRows = (land) => {
            rows.forEach((row) => {
                const lat = Number(row.lat);
                const lng = Number(row.lng);
                if (!isFinite(lat) || !isFinite(lng) || lat === 0 || lng === 0) return;

                const point = [lat, lng];
                let target = point;
                let note = null;

                if (land) {
                    if (!land.contains(point)) {
                        // Di luar daratan: tarik ke kabupaten pada label stasiun.
                        target = land.snap(row.kabupaten, point);
                        note = "Posisi disesuaikan ke daratan";
                    } else if (land.inKabupaten(row.kabupaten, point) === false) {
                        // Koordinat GPS jatuh di kabupaten lain daripada label desa stasiun.
                        // Pin ditarik ke kabupaten labelnya supaya tidak terbaca milik
                        // kabupaten lain (dan skornya tetap cocok dengan popup).
                        target = land.snap(row.kabupaten, point);
                        note = `Posisi disesuaikan ke ${row.kabupaten}`;
                    }
                }

                if (target[0] === point[0] && target[1] === point[1]) note = null;

                addMarker(row, target, note);
            });

            syncMarkers();
        };

        const buildChoropleth = (geojson, values, label) => L.geoJSON(geojson, {
            style: (feature) => Object.assign(polygonStyle(feature), {
                fillColor: scoreColor(values.get(norm(feature.properties && feature.properties.nama))),
            }),
            onEachFeature: (feature, layer) => {
                const nama = (feature.properties && feature.properties.nama) || "-";
                const raw = values.get(norm(nama));
                const v = raw === undefined || raw === null ? null : Number(raw);
                const txt = v === null || !isFinite(v) ? "Tanpa data" : fmt1(v) + " poin";

                layer.bindTooltip(`<strong>${escapeHtml(nama)}</strong><br>${label}: ${txt}`, { sticky: true });
                layer.on({
                    mouseover: (event) => {
                        event.target.setStyle({ weight: 2.5, color: "#0f172a", fillOpacity: 0.95 });
                        event.target.bringToFront();
                    },
                    mouseout: (event) => {
                        event.target.setStyle(polygonStyle(event.target.feature));
                    },
                });
            },
        });

        loadGeojson(geojsonUrl)
            .then((geojson) => {
                boundaryLayer = L.geoJSON(geojson, {
                    style: () => ({
                        color: "#0f9d8a",
                        weight: 1.2,
                        opacity: 0.85,
                        fillColor: "#86efac",
                        fillOpacity: 0.18,
                    }),
                    interactive: false,
                }).addTo(map);

                if (hasChoropleth) {
                    choropleth.ika = buildChoropleth(geojson, scoreMaps.ika, "IKA");
                    choropleth.iku = buildChoropleth(geojson, scoreMaps.iku, "IKU");
                }

                drawRows(buildLandIndex(geojson));

                const bounds = boundaryLayer.getBounds();
                map.fitBounds(bounds, { padding: [12, 12] });
                registry.petaSda.bounds = bounds;

                addLegend();
                applyMode(activeMode);
            })
            .catch((error) => {
                console.error("Peta kualitas gagal memuat batas wilayah:", error);

                drawRows(null);

                const points = [...markersByJenis.Air, ...markersByJenis.Udara].map((marker) => marker.getLatLng());
                if (points.length) {
                    const bounds = L.latLngBounds(points);
                    map.fitBounds(bounds, { padding: [30, 30], maxZoom: 10 });
                    registry.petaSda.bounds = bounds;
                }

                addLegend();
                applyMode(activeMode);
            });
    }

    function initTimbulan() {
        const mapEl = document.getElementById("petaTimbulan");
        const dataEl = document.getElementById("data-peta-volume");
        const geojsonUrl = mapEl ? mapEl.dataset.geojson : null;
        if (!mapEl || !dataEl || !geojsonUrl) return;

        const raw = JSON.parse(dataEl.textContent || "{}");
        const values = new Map(Object.entries(raw).map(([nama, nilai]) => [norm(nama), Number(nilai) || 0]));
        const maxValue = Math.max(0, ...values.values());

        const buckets = [
            { min: 0.66, color: "#0e6b63", label: "Tinggi" },
            { min: 0.33, color: "#4c9e91", label: "Sedang" },
            { min: 0.000001, color: "#a8d5cd", label: "Rendah" },
        ];
        const emptyColor = "#e2e8f0";

        const colorFor = (value) => {
            if (!value || value <= 0 || maxValue <= 0) return emptyColor;
            const ratio = value / maxValue;
            for (const bucket of buckets) {
                if (ratio >= bucket.min) return bucket.color;
            }
            return emptyColor;
        };

        const fmt = new Intl.NumberFormat("id-ID", { maximumFractionDigits: 2 });

        const map = baseMap(mapEl);
        registry.petaTimbulan = { map, bounds: null };

        loadGeojson(geojsonUrl)
            .then((geojson) => {
                const layer = L.geoJSON(geojson, {
                    style: (feature) => ({
                        color: "rgba(255, 255, 255, .9)",
                        weight: 1.2,
                        fillColor: colorFor(values.get(norm(feature.properties.nama))),
                        fillOpacity: 0.78,
                    }),
                    onEachFeature: (feature, lyr) => {
                        const nama = feature.properties.nama || "-";
                        const value = values.get(norm(nama)) || 0;

                        lyr.bindTooltip(
                            `<strong>${nama}</strong><br>Timbulan: ${fmt.format(value)} ton`,
                            { sticky: true }
                        );

                        lyr.on({
                            mouseover: (event) => {
                                event.target.setStyle({ weight: 3, color: "#0f172a", fillOpacity: 0.95 });
                                event.target.bringToFront();
                            },
                            mouseout: (event) => {
                                layer.resetStyle(event.target);
                            },
                        });
                    },
                }).addTo(map);

                map.fitBounds(layer.getBounds(), { padding: [10, 10] });
                registry.petaTimbulan.bounds = layer.getBounds();

                const legend = L.control({ position: "bottomright" });
                legend.onAdd = function () {
                    const div = L.DomUtil.create("div", "sda-map-legend");
                    div.innerHTML = `
                        <div class="sda-map-legend-title">Volume timbulan</div>
                        ${buckets.map((b) => `<div><span class="sda-map-legend-swatch" style="background:${b.color}"></span>${b.label}</div>`).join("")}
                        <div><span class="sda-map-legend-swatch" style="background:${emptyColor}"></span>Tanpa data</div>
                        <div class="mt-1 text-muted">Maks: ${fmt.format(maxValue)} ton</div>
                    `;
                    return div;
                };
                legend.addTo(map);
            })
            .catch((error) => console.error("Peta timbulan gagal dimuat:", error));
    }

    function initPerusahaan() {
        const mapEl = document.getElementById("petaPerusahaan");
        const dataEl = document.getElementById("data-peta-perusahaan");
        const geojsonUrl = mapEl ? mapEl.dataset.geojson : null;
        if (!mapEl || !dataEl || !geojsonUrl) return;

        const raw = JSON.parse(dataEl.textContent || "{}");
        const values = new Map(Object.entries(raw).map(([k, v]) => [norm(k), v || {}]));

        const map = baseMap(mapEl);
        registry.petaPerusahaan = { map, bounds: null };

        const filterJenisSelect = document.getElementById("filterJenisUsaha");
        const filterPerusahaanSelect = document.getElementById("filterPerusahaan");
        let activeJenis = "semua";
        let activePerusahaan = "";

        if (filterJenisSelect) {
            filterJenisSelect.addEventListener("change", () => {
                activeJenis = filterJenisSelect.value;
                // Update perusahaan dropdown based on selected bidang
                updatePerusahaanDropdown();
                activePerusahaan = "";
                if (filterPerusahaanSelect) filterPerusahaanSelect.value = "";
                renderMarkers();
            });
        }

        if (filterPerusahaanSelect) {
            filterPerusahaanSelect.addEventListener("change", () => {
                activePerusahaan = filterPerusahaanSelect.value;
                renderMarkers();
            });
        }

        function updatePerusahaanDropdown() {
            if (!filterPerusahaanSelect || !landIndex) return;
            
            const companies = new Set();
            values.forEach((item, namaNorm) => {
                const feature = landIndex.features.find((f) => f.nama === namaNorm);
                if (!feature) return;
                
                (item.items || []).forEach((company) => {
                    if (activeJenis === "semua" || company.bidang === activeJenis) {
                        companies.add(company.nama);
                    }
                });
            });
            
            const sortedCompanies = Array.from(companies).sort();
            filterPerusahaanSelect.innerHTML = '<option value="">Semua Perusahaan</option>' +
                sortedCompanies.map((c) => `<option value="${escapeHtml(c)}">${escapeHtml(c)}</option>`).join("");
            filterPerusahaanSelect.disabled = sortedCompanies.length === 0;
        }

        let markersLayer = L.layerGroup().addTo(map);
        let landIndex = null;

        function renderMarkers() {
            if (!landIndex) return;
            markersLayer.clearLayers();

            values.forEach((item, namaNorm) => {
                const feature = landIndex.features.find((f) => f.nama === namaNorm);
                if (!feature) return;

                const centroid = feature.polygons.length > 0
                    ? feature.polygons[0].reduce((acc, ring) => {
                        const c = centroidPoly(ring);
                        return c ? [acc[0] + c[0], acc[1] + c[1]] : acc;
                      }, [0, 0])
                    : null;
                if (!centroid) return;

                const count = Number(item.perusahaan) || 0;
                const items = item.items || [];
                if (count === 0 || items.length === 0) return;

                let filtered = activeJenis === "semua"
                    ? items
                    : items.filter((c) => c.bidang === activeJenis);
                
                // Filter by specific company if selected
                if (activePerusahaan) {
                    filtered = filtered.filter((c) => c.nama === activePerusahaan);
                }
                
                if (filtered.length === 0) return;

                const radius = 0.015;
                filtered.forEach((company, idx) => {
                    const angle = (2 * Math.PI * idx) / filtered.length;
                    const lat = centroid[0] + radius * Math.cos(angle);
                    const lng = centroid[1] + radius * Math.sin(angle);

                    const statusColor = company.expired ? "#c0503b" : "#0e7c6b";
                    const statusLabel = company.expired ? "Kadaluarsa" : "Aktif";

                    const marker = L.circleMarker([lat, lng], {
                        radius: 7,
                        fillColor: statusColor,
                        color: "#fff",
                        weight: 1.5,
                        opacity: 1,
                        fillOpacity: 0.9,
                    });

                    marker.bindTooltip(`
                        <strong>${escapeHtml(company.nama)}</strong><br>
                        Bidang: ${escapeHtml(company.bidang)}<br>
                        Kabupaten: ${escapeHtml(company.kabupaten)}<br>
                        Status: <span style="color:${statusColor};font-weight:600">${statusLabel}</span>
                    `, { sticky: true, direction: "top" });

                    markersLayer.addLayer(marker);
                });
            });
        }

        function centroidPoly(ring) {
            let area = 0, cx = 0, cy = 0;
            for (let i = 0; i < ring.length; i++) {
                const [y0, x0] = ring[i];
                const [y1, x1] = ring[(i + 1) % ring.length];
                const cross = x0 * y1 - x1 * y0;
                area += cross;
                cx += (x0 + x1) * cross;
                cy += (y0 + y1) * cross;
            }
            area *= 0.5;
            if (Math.abs(area) < 1e-12) return null;
            return [cy / (6 * area), cx / (6 * area)];
        }

        loadGeojson(geojsonUrl)
            .then((geojson) => {
                landIndex = buildLandIndex(geojson);

                const bidangSet = new Set();
                values.forEach((item) => {
                    (item.items || []).forEach((c) => bidangSet.add(c.bidang));
                });
                if (filterJenisSelect) {
                    const opts = ["semua", ...Array.from(bidangSet).sort()];
                    filterJenisSelect.innerHTML = opts.map((b) =>
                        `<option value="${escapeHtml(b)}">${escapeHtml(b === "semua" ? "Semua Jenis Usaha" : b)}</option>`
                    ).join("");
                }

                // Initialize perusahaan dropdown
                updatePerusahaanDropdown();

                renderMarkers();

                const bounds = L.geoJSON(geojson).getBounds();
                map.fitBounds(bounds, { padding: [20, 20] });
                registry.petaPerusahaan.bounds = bounds;

                const legend = L.control({ position: "bottomright" });
                legend.onAdd = function () {
                    const div = L.DomUtil.create("div", "sda-map-legend");
                    div.innerHTML = `
                        <div class="sda-map-legend-title">Perusahaan</div>
                        <div style="display:flex;align-items:center;gap:.4rem;">
                            <span style="width:10px;height:10px;border-radius:50%;background:#0e7c6b;display:inline-block;margin-right:.4rem"></span> Aktif
                        </div>
                        <div style="display:flex;align-items:center;gap:.4rem;">
                            <span style="width:10px;height:10px;border-radius:50%;background:#c0503b;display:inline-block;margin-right:.4rem"></span> Kadaluarsa
                        </div>
                    `;
                    return div;
                };
                legend.addTo(map);
            })
            .catch((error) => console.error("Peta perusahaan gagal dimuat:", error));
    }

    function initExpanders() {
        const buttons = document.querySelectorAll("[data-map-expand]");
        if (!buttons.length) return;

        let backdrop = null;
        let active = null;

        const close = () => {
            if (!active) return;

            const { card, btn, entry } = active;
            card.classList.remove("sda-card-expanded");
            document.body.classList.remove("sda-map-lock");
            btn.innerHTML = "<i class=\"bi bi-arrows-fullscreen\"></i>";
            btn.setAttribute("title", "Perbesar peta");
            btn.setAttribute("aria-label", "Perbesar peta");

            if (backdrop) {
                backdrop.remove();
                backdrop = null;
            }

            active = null;

            if (entry) {
                entry.map.scrollWheelZoom.disable();
                window.setTimeout(() => entry.map.invalidateSize(), 260);
            }
        };

        buttons.forEach((btn) => {
            btn.addEventListener("click", () => {
                const card = btn.closest(".sda-card");
                const entry = registry[btn.dataset.mapExpand];

                if (card.classList.contains("sda-card-expanded")) {
                    close();
                    return;
                }

                close();

                card.classList.add("sda-card-expanded");
                document.body.classList.add("sda-map-lock");
                btn.innerHTML = "<i class=\"bi bi-fullscreen-exit\"></i>";
                btn.setAttribute("title", "Tutup peta besar");
                btn.setAttribute("aria-label", "Tutup peta besar");

                backdrop = document.createElement("div");
                backdrop.className = "sda-map-backdrop";
                backdrop.addEventListener("click", close);
                document.body.appendChild(backdrop);

                active = { card, btn, entry };

                window.setTimeout(() => {
                    if (!entry) return;

                    entry.map.invalidateSize();
                    entry.map.scrollWheelZoom.enable();

                    if (entry.bounds) {
                        const isLatLngArray = Array.isArray(entry.bounds);
                        entry.map.fitBounds(entry.bounds, isLatLngArray
                            ? { padding: [50, 50], maxZoom: 11 }
                            : { padding: [30, 30] });
                    }
                }, 280);
            });
        });

        document.addEventListener("keydown", (event) => {
            if (event.key === "Escape" && active) close();
        });
    }

    function init() {
        if (typeof L === "undefined") return;
        initStasiun();
        initTimbulan();
        initPerusahaan();
        initExpanders();
    }

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", init);
    } else {
        init();
    }
})();