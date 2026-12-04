(function () {
    'use strict';

    // Peta yang sudah dibuat, dipakai fitur perbesar (invalidateSize + refit).
    const registry = {};

    const fmt1 = (value) => Number(value).toLocaleString('id-ID', {
        minimumFractionDigits: 1,
        maximumFractionDigits: 1,
    });

    const escapeHtml = (value) => String(value == null ? '' : value)
        .replace(/[&<>"']/g, (ch) => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
        }[ch]));

    const norm = (value) => String(value || '')
        .replace(/^Kabupaten\s+/i, '')
        .replace(/^Kota\s+/i, '')
        .trim()
        .toLowerCase()
        .replace(/^bireun$/, 'bireuen');

    function loadGeojson(url) {
        return fetch(url)
            .then((response) => {
                if (!response.ok) throw new Error('Gagal memuat GeoJSON');
                return response.json();
            });
    }

    function baseMap(el) {
        const map = L.map(el, {
            scrollWheelZoom: false,
            // Zoom integer: zoom pecahan membuat Leaflet memuat tile dari level
            // berbeda dan memunculkan "seam" persegi di basemap.
            zoomSnap: 1,
        }).setView([4.7, 96.8], 8);

        // Basemap sama dengan peta modul Dispenda/Pendapatan Daerah.
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap',
            maxZoom: 20,
        }).addTo(map);

        return map;
    }

    // ------------------------------------------------------------------
    // Indeks daratan: cek titik di dalam poligon + snap ke centroid kabupaten.
    // ------------------------------------------------------------------
    function buildLandIndex(geojson) {
        const toLatLng = (ring) => ring.map(([lng, lat]) => [lat, lng]);

        const features = (geojson.features || []).map((feature) => {
            const geom = feature.geometry || {};
            const polygons = geom.type === 'MultiPolygon' ? geom.coordinates : [geom.coordinates];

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
                if (pointInRing(point, rings[i])) return false; // lubang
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

        // Cari titik yang dijamin berada di dalam daratan poligon.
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

        const snap = (kabupaten, point) => {
            const key = norm(kabupaten);
            const feature = features.find((item) => item.nama === key)
                || features.find((item) => item.nama && key && (item.nama.includes(key) || key.includes(item.nama)));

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

        return { contains, snap };
    }

    // ------------------------------------------------------------------
    // 1. Peta sebaran stasiun pantau (circle marker + filter)
    // ------------------------------------------------------------------
    function initStasiun() {
        const mapEl = document.getElementById('petaSda');
        const dataEl = document.getElementById('data-stasiun');
        const geojsonUrl = mapEl ? mapEl.dataset.geojson : null;
        if (!mapEl || !dataEl || !geojsonUrl) return;

        const rows = JSON.parse(dataEl.textContent || '[]');
        if (!rows.length) return;

        const map = baseMap(mapEl);
        registry.petaSda = { map, bounds: null };

        const styleUrls = {
            Air: { fill: '#0EA5E9', label: 'Stasiun Air' },
            Udara: { fill: '#F59E0B', label: 'Stasiun Udara' },
        };

        const markersByJenis = { Air: [], Udara: [] };
        let activeFilter = 'all';

        const applyFilter = () => {
            Object.keys(markersByJenis).forEach((jenis) => {
                markersByJenis[jenis].forEach((marker) => {
                    const visible = activeFilter === 'all' || activeFilter === jenis;

                    if (visible && !map.hasLayer(marker)) marker.addTo(map);
                    if (!visible && map.hasLayer(marker)) map.removeLayer(marker);
                });
            });
        };

        // Tombol filter cepat di header kartu peta.
        const filterWrap = document.querySelector('[data-station-filters]');
        if (filterWrap) {
            filterWrap.querySelectorAll('[data-station-filter]').forEach((button) => {
                button.addEventListener('click', () => {
                    filterWrap.querySelectorAll('[data-station-filter]').forEach((btn) => {
                        btn.classList.toggle('is-active', btn === button);
                    });

                    activeFilter = button.dataset.stationFilter || 'all';
                    applyFilter();
                });
            });
        }

        const popupHtml = (row, snapped) => {
            const lines = [
                `<strong>${escapeHtml(row.nama)}</strong>`,
                `${escapeHtml(row.jenis)} &middot; ${escapeHtml(row.kabupaten)}`,
                `Status: ${row.aktif ? 'Aktif' : 'Tidak aktif'}`,
            ];

            if (row.air) {
                lines.push(
                    `<span style="color:#0e7c6b;font-weight:600">Mutu air: ${escapeHtml(row.air.status)}</span>` +
                    ` &middot; IKA ${fmt1(row.air.skor)}`
                );
                lines.push(`<span style="color:#64748b">Pengukuran: ${escapeHtml(row.air.tanggal || '-')}</span>`);
            }

            if (row.udara) {
                lines.push(
                    `<span style="color:#b45309;font-weight:600">ISPU: ${escapeHtml(row.udara.status)}</span>` +
                    ` &middot; IKU ${fmt1(row.udara.skor)}`
                );
                lines.push(`<span style="color:#64748b">Pengukuran: ${escapeHtml(row.udara.tanggal || '-')}</span>`);
            }

            if (!row.air && !row.udara) {
                lines.push('<span style="color:#94a3b8">Belum ada data pengukuran</span>');
            }

            if (snapped) {
                lines.push('<em style="color:#94a3b8;font-size:11px">Posisi disesuaikan ke daratan</em>');
            }

            return lines.join('<br>');
        };

        // Pin tear-drop dengan lubang di tengah (bentuk mengikuti referensi mark).
        const pinSvg = (color, w = 20, h = 28) => `
            <svg width="${w}" height="${h}" viewBox="0 0 30 42" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <path fill-rule="evenodd" clip-rule="evenodd"
                    d="M15 0C6.716 0 0 6.716 0 15c0 11.2 15 27 15 27s15-15.8 15-27C30 6.716 23.284 0 15 0Zm0 8a7 7 0 1 0 0 14 7 7 0 0 0 0-14Z"
                    fill="${color}"/>
            </svg>`;

        const addMarker = (row, point, snapped) => {
            const jenis = row.jenis === 'Udara' ? 'Udara' : 'Air';

            const marker = L.marker(point, {
                icon: L.divIcon({
                    className: 'sda-pin-marker',
                    html: pinSvg(styleUrls[jenis].fill),
                    iconSize: [20, 28],
                    iconAnchor: [10, 28],
                    popupAnchor: [0, -25],
                }),
                riseOnHover: true,
                title: row.nama || '',
            });

            marker.bindPopup(popupHtml(row, snapped));
            marker.addTo(map);
            markersByJenis[jenis].push(marker);
        };

        const addLegend = () => {
            const legend = L.control({ position: 'bottomright' });
            legend.onAdd = function () {
                const div = L.DomUtil.create('div', 'sda-map-legend');
                div.innerHTML = `
                    <div class="sda-map-legend-title">Jenis stasiun</div>
                    <div style="display:flex;align-items:center;gap:.4rem;">${pinSvg(styleUrls.Air.fill, 11, 15)} ${styleUrls.Air.label}</div>
                    <div style="display:flex;align-items:center;gap:.4rem;">${pinSvg(styleUrls.Udara.fill, 11, 15)} ${styleUrls.Udara.label}</div>
                `;
                return div;
            };
            legend.addTo(map);
        };

        const drawRows = (land) => {
            rows.forEach((row) => {
                const lat = Number(row.lat);
                const lng = Number(row.lng);
                if (!isFinite(lat) || !isFinite(lng) || lat === 0 || lng === 0) return;

                const inside = land ? land.contains([lat, lng]) : true;
                const point = inside ? [lat, lng] : land.snap(row.kabupaten, [lat, lng]);

                addMarker(row, point, !inside);
            });

            applyFilter();
        };

        loadGeojson(geojsonUrl)
            .then((geojson) => {
                // Batas wilayah di bawah marker: fill hijau muda + garis jelas.
                const boundary = L.geoJSON(geojson, {
                    style: () => ({
                        color: '#0f9d8a',
                        weight: 1.2,
                        opacity: 0.85,
                        fillColor: '#86efac',
                        fillOpacity: 0.18,
                    }),
                    interactive: false,
                }).addTo(map);

                drawRows(buildLandIndex(geojson));

                const bounds = boundary.getBounds();
                map.fitBounds(bounds, { padding: [12, 12] });
                registry.petaSda.bounds = bounds;

                addLegend();
            })
            .catch((error) => {
                console.error('Peta stasiun gagal memuat batas wilayah:', error);

                drawRows(null);

                const points = [...markersByJenis.Air, ...markersByJenis.Udara].map((marker) => marker.getLatLng());
                if (points.length) {
                    const bounds = L.latLngBounds(points);
                    map.fitBounds(bounds, { padding: [30, 30], maxZoom: 10 });
                    registry.petaSda.bounds = bounds;
                }

                addLegend();
            });
    }

    // ------------------------------------------------------------------
    // 2. Peta choropleth volume timbulan per kabupaten/kota
    // ------------------------------------------------------------------
    function initTimbulan() {
        const mapEl = document.getElementById('petaTimbulan');
        const dataEl = document.getElementById('data-peta-volume');
        const geojsonUrl = mapEl ? mapEl.dataset.geojson : null;
        if (!mapEl || !dataEl || !geojsonUrl) return;

        const raw = JSON.parse(dataEl.textContent || '{}');
        const values = new Map(Object.entries(raw).map(([nama, nilai]) => [norm(nama), Number(nilai) || 0]));
        const maxValue = Math.max(0, ...values.values());

        const buckets = [
            { min: 0.66, color: '#0e6b63', label: 'Tinggi' },
            { min: 0.33, color: '#4c9e91', label: 'Sedang' },
            { min: 0.000001, color: '#a8d5cd', label: 'Rendah' },
        ];
        const emptyColor = '#e2e8f0';

        const colorFor = (value) => {
            if (!value || value <= 0 || maxValue <= 0) return emptyColor;
            const ratio = value / maxValue;
            for (const bucket of buckets) {
                if (ratio >= bucket.min) return bucket.color;
            }
            return emptyColor;
        };

        const fmt = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });

        const map = baseMap(mapEl);
        registry.petaTimbulan = { map, bounds: null };

        loadGeojson(geojsonUrl)
            .then((geojson) => {
                const layer = L.geoJSON(geojson, {
                    style: (feature) => ({
                        color: 'rgba(255, 255, 255, .9)',
                        weight: 1.2,
                        fillColor: colorFor(values.get(norm(feature.properties.nama))),
                        fillOpacity: 0.78,
                    }),
                    onEachFeature: (feature, lyr) => {
                        const nama = feature.properties.nama || '-';
                        const value = values.get(norm(nama)) || 0;

                        lyr.bindTooltip(
                            `<strong>${nama}</strong><br>Timbulan: ${fmt.format(value)} ton`,
                            { sticky: true }
                        );

                        lyr.on({
                            mouseover: (event) => {
                                event.target.setStyle({ weight: 3, color: '#0f172a', fillOpacity: 0.95 });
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

                const legend = L.control({ position: 'bottomright' });
                legend.onAdd = function () {
                    const div = L.DomUtil.create('div', 'sda-map-legend');
                    div.innerHTML = `
                        <div class="sda-map-legend-title">Volume timbulan</div>
                        ${buckets.map((b) => `<div><span class="sda-map-legend-swatch" style="background:${b.color}"></span>${b.label}</div>`).join('')}
                        <div><span class="sda-map-legend-swatch" style="background:${emptyColor}"></span>Tanpa data</div>
                        <div class="mt-1 text-muted">Maks: ${fmt.format(maxValue)} ton</div>
                    `;
                    return div;
                };
                legend.addTo(map);
            })
            .catch((error) => console.error('Peta timbulan gagal dimuat:', error));
    }

    // ------------------------------------------------------------------
    // 3. Tombol perbesar peta (fullscreen di dalam halaman)
    // ------------------------------------------------------------------
    function initExpanders() {
        const buttons = document.querySelectorAll('[data-map-expand]');
        if (!buttons.length) return;

        let backdrop = null;
        let active = null;

        const close = () => {
            if (!active) return;

            const { card, btn, entry } = active;
            card.classList.remove('sda-card-expanded');
            document.body.classList.remove('sda-map-lock');
            btn.innerHTML = '<i class="bi bi-arrows-fullscreen"></i>';
            btn.setAttribute('title', 'Perbesar peta');
            btn.setAttribute('aria-label', 'Perbesar peta');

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
            btn.addEventListener('click', () => {
                const card = btn.closest('.sda-card');
                const entry = registry[btn.dataset.mapExpand];

                if (card.classList.contains('sda-card-expanded')) {
                    close();
                    return;
                }

                close();

                card.classList.add('sda-card-expanded');
                document.body.classList.add('sda-map-lock');
                btn.innerHTML = '<i class="bi bi-fullscreen-exit"></i>';
                btn.setAttribute('title', 'Tutup peta besar');
                btn.setAttribute('aria-label', 'Tutup peta besar');

                backdrop = document.createElement('div');
                backdrop.className = 'sda-map-backdrop';
                backdrop.addEventListener('click', close);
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

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && active) close();
        });
    }

    function init() {
        if (typeof L === 'undefined') return;
        initStasiun();
        initTimbulan();
        initExpanders();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
