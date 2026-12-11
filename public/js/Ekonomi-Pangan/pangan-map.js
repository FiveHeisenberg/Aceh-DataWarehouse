(function () {
    'use strict';

    function init() {
        if (typeof L === 'undefined') return;

        const mapEl = document.getElementById('petaRasio');
        const dataEl = document.getElementById('data-peta-rasio');
        const filterEl = document.getElementById('selKomRasio');

        if (!mapEl || !dataEl) return;

        const data = JSON.parse(dataEl.textContent || '{}');
        const geojsonUrl = mapEl.dataset.geojson;
        const fmt = new Intl.NumberFormat('id-ID', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        });

        const norm = (value) => String(value || '')
            .replace(/^Kabupaten\s+/i, '')
            .replace(/^Kota\s+/i, '')
            .trim()
            .toLowerCase()
            .replace(/^bireun$/, 'bireuen');

        const byWilayah = {};

        Object.keys(data).forEach((komoditas) => {
            byWilayah[komoditas] = new Map(
                Object.entries(data[komoditas] || {})
                    .map(([wilayah, nilai]) => [norm(wilayah), nilai])
            );
        });

        let komoditas = filterEl ? filterEl.value : (Object.keys(data)[0] || '');
        let geoLayer = null;

        const map = L.map(mapEl, {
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

        function rowFor(props) {
            const row = (byWilayah[komoditas] || new Map()).get(norm(props.nama));

            if (!row || (!row.produksi && !row.stok && !row.kebutuhan)) return null;

            return { nama: props.nama || '-', ...row };
        }

        function colorFor(row) {
            if (!row) return '#d1d5db';

            return Number(row.surplus) >= 0 ? '#0f9d8a' : '#dc2626';
        }

        function styleFor(feature) {
            return {
                color: 'rgba(255, 255, 255, .9)',
                weight: 1.2,
                fillColor: colorFor(rowFor(feature.properties)),
                fillOpacity: 0.75,
            };
        }

        function tooltipFor(feature) {
            const nama = feature.properties.nama || '-';
            const row = rowFor(feature.properties);

            if (!row) {
                return `<strong>${nama}</strong><br>Tanpa data`;
            }

            const surplus = Number(row.surplus) || 0;
            const status = surplus >= 0 ? 'Surplus' : 'Defisit';
            const warna = surplus >= 0 ? '#065f46' : '#991b1b';
            const rasio = Number(row.rasio) > 0 ? fmt.format(row.rasio) : '-';

            return `<div class="rasio-map-tip-inner">
                <strong>${nama}</strong><br>
                Status: <strong style="color:${warna}">${status}</strong><br>
                Produksi: ${fmt.format(row.produksi || 0)} ton<br>
                Stok: ${fmt.format(row.stok || 0)} ton<br>
                Kebutuhan: ${fmt.format(row.kebutuhan || 0)} ton<br>
                Surplus/Defisit: <strong>${surplus >= 0 ? '+' : ''}${fmt.format(surplus)} ton</strong><br>
                Rasio: ${rasio}
            </div>`;
        }

        const legend = L.control({ position: 'bottomright' });

        legend.onAdd = function () {
            const div = L.DomUtil.create('div', 'rasio-map-legend');
            div.id = 'rasioMapLegend';
            return div;
        };
        legend.addTo(map);

        function updateLegend() {
            const div = document.getElementById('rasioMapLegend');
            if (!div) return;

            div.innerHTML = `
                <div class="rasio-map-legend-title">Status ketersediaan</div>
                <div class="rasio-map-legend-item"><span class="rasio-map-swatch" style="background:#0f9d8a"></span>Surplus</div>
                <div class="rasio-map-legend-item"><span class="rasio-map-swatch" style="background:#dc2626"></span>Defisit</div>
                <div class="rasio-map-legend-item"><span class="rasio-map-swatch" style="background:#d1d5db"></span>Tanpa data</div>
            `;
        }

        function refreshMap() {
            if (!geoLayer) return;

            geoLayer.eachLayer((layer) => {
                layer.setStyle(styleFor(layer.feature));
                layer.setTooltipContent(tooltipFor(layer.feature));
            });

            updateLegend();
        }

        updateLegend();

        if (!geojsonUrl) return;

        fetch(geojsonUrl)
            .then((response) => {
                if (!response.ok) throw new Error('Gagal memuat GeoJSON');
                return response.json();
            })
            .then((geojson) => {
                geoLayer = L.geoJSON(geojson, {
                    style: styleFor,
                    onEachFeature: (feature, layer) => {
                        layer.bindTooltip(tooltipFor(feature), {
                            sticky: true,
                            className: 'rasio-map-tip',
                        });

                        layer.on({
                            mouseover: (event) => {
                                event.target.setStyle({
                                    weight: 3,
                                    color: '#0f172a',
                                    fillOpacity: 0.95,
                                });
                                event.target.bringToFront();
                            },
                            mouseout: (event) => {
                                geoLayer.resetStyle(event.target);
                            },
                        });
                    },
                }).addTo(map);

                map.fitBounds(geoLayer.getBounds(), { padding: [10, 10] });
                refreshMap();
            })
            .catch((error) => console.error('Peta surplus/defisit gagal dimuat:', error));

        if (filterEl) {
            filterEl.addEventListener('change', function () {
                komoditas = this.value;
                refreshMap();
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
