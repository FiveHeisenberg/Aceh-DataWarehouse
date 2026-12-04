(function () {
    'use strict';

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
            zoomSnap: 0.1,
        }).setView([4.7, 96.8], 8);

        L.tileLayer(
            'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
            {
                attribution: 'Tiles &copy; Esri',
                maxZoom: 19,
            }
        ).addTo(map);

        return map;
    }

    // ------------------------------------------------------------------
    // 1. Peta sebaran stasiun pantau (marker)
    // ------------------------------------------------------------------
    function initStasiun() {
        const mapEl = document.getElementById('petaSda');
        const dataEl = document.getElementById('data-stasiun');
        if (!mapEl || !dataEl) return;

        const rows = JSON.parse(dataEl.textContent || '[]');
        if (!rows.length) return;

        const map = baseMap(mapEl);

        const styleUrls = {
            Air: { fill: '#2f6fed', label: 'Stasiun Air' },
            Udara: { fill: '#f97316', label: 'Stasiun Udara' },
        };

        const bounds = [];

        rows.forEach((row) => {
            const lat = Number(row.lat);
            const lng = Number(row.lng);
            if (!isFinite(lat) || !isFinite(lng) || lat === 0 || lng === 0) return;

            const style = styleUrls[row.jenis] || styleUrls.Air;

            L.circleMarker([lat, lng], {
                radius: 7,
                color: '#ffffff',
                weight: 2,
                fillColor: style.fill,
                fillOpacity: 0.95,
            })
                .addTo(map)
                .bindPopup(
                    `<strong>${row.nama || '-'}</strong><br>` +
                    `${row.jenis} &middot; ${row.kabupaten || '-'}<br>` +
                    `Status: ${row.aktif ? 'Aktif' : 'Tidak aktif'}`
                );

            bounds.push([lat, lng]);
        });

        if (bounds.length) {
            map.fitBounds(bounds, { padding: [30, 30], maxZoom: 10 });
        }

        const legend = L.control({ position: 'bottomright' });
        legend.onAdd = function () {
            const div = L.DomUtil.create('div', 'sda-map-legend');
            div.innerHTML = `
                <div class="sda-map-legend-title">Jenis stasiun</div>
                <div><span class="sda-map-legend-swatch" style="background:${styleUrls.Air.fill}"></span>${styleUrls.Air.label}</div>
                <div><span class="sda-map-legend-swatch" style="background:${styleUrls.Udara.fill}"></span>${styleUrls.Udara.label}</div>
            `;
            return div;
        };
        legend.addTo(map);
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

    function init() {
        if (typeof L === 'undefined') return;
        initStasiun();
        initTimbulan();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
