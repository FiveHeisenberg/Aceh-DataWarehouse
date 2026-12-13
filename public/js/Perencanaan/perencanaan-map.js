(function () {
    "use strict";

    // Design tokens (selaras mockup Perencanaan / SDA & Lingkungan)
    var COLORS = {
        sangatTinggi: "#0D7A5F", // > 85
        tinggi: "#2A9D8F",       // 70 - 85
        sedang: "#F59E0B",       // 60 - <70
        rendah: "#E06D53",       // < 60
        noData: "#CBD5E1",
    };

    // Samakan dengan norm() di sda-map.js agar join ke GeoJSON konsisten.
    var norm = function (value) {
        return String(value || "")
            .replace(/^Kabupaten\s+/i, "")
            .replace(/^Kota\s+/i, "")
            .replace(/^Kab\.\s+/i, "")
            .trim()
            .toLowerCase()
            .replace(/^bireun$/, "bireuen");
    };

    var fmt1 = function (value) {
        return Number(value).toLocaleString("id-ID", {
            minimumFractionDigits: 1,
            maximumFractionDigits: 1,
        });
    };

    var escapeHtml = function (value) {
        return String(value == null ? "" : value).replace(/[&<>"']/g, function (ch) {
            return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[ch];
        });
    };

    function scoreColor(score) {
        if (score == null || !isFinite(score)) return COLORS.noData;
        if (score > 85) return COLORS.sangatTinggi;
        if (score >= 70) return COLORS.tinggi;
        if (score >= 60) return COLORS.sedang;
        return COLORS.rendah;
    }

    // Terima array of { nama_kabupaten_kota, skor }.
    // Fallback nama/nilai agar toleran terhadap penamaan controller.
    function readRows(el) {
        var sourceId = el.getAttribute("data-source");
        var sourceEl = sourceId ? document.getElementById(sourceId) : null;
        if (!sourceEl) return [];

        try {
            var parsed = JSON.parse(sourceEl.textContent || "[]");
            if (Array.isArray(parsed)) return parsed;
            if (parsed && Array.isArray(parsed.data)) return parsed.data;
        } catch (err) {
            console.error("[Perencanaan] Data skor bukan JSON valid:", err);
        }
        return [];
    }

    function rowName(row) {
        return row.nama_kabupaten_kota || row.nama || row.name || "";
    }

    function rowScore(row) {
        var raw = row.skor != null ? row.skor : row.nilai != null ? row.nilai : row.value;
        return raw == null || raw === "" ? NaN : Number(raw);
    }

    // --- Mode perbesar peta (fullscreen in-place, tanpa clone) ---
    var activeCard = null;
    var activeMapEl = null;
    var activeBtn = null;

    function initExpandButtons() {
        document.querySelectorAll('[data-map-expand]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var mapId = this.getAttribute('data-map-expand');
                var mapEl = document.getElementById(mapId);
                if (!mapEl) return;

                var card = mapEl.closest('.prc-map-card');
                if (!card) return;

                if (card.classList.contains('is-fullscreen')) {
                    exitFullscreen();
                    return;
                }

                enterFullscreen(card, mapEl, btn);
            });
        });
    }

    function refreshMap(el) {
        if (el && el._prcMap) {
            setTimeout(function () {
                el._prcMap.invalidateSize();
            }, 150);
        }
    }

    function enterFullscreen(card, mapEl, btn) {
        if (activeCard) exitFullscreen();

        card.classList.add('is-fullscreen');
        document.body.classList.add('prc-map-lock');

        btn.innerHTML = '<i class="bi bi-fullscreen-exit"></i>';
        btn.title = 'Kecilkan peta';
        btn.setAttribute('aria-label', 'Kecilkan peta');

        activeCard = card;
        activeMapEl = mapEl;
        activeBtn = btn;

        refreshMap(mapEl);
    }

    function exitFullscreen() {
        if (!activeCard) return;

        var card = activeCard;
        var mapEl = activeMapEl;
        var btn = activeBtn;

        card.classList.remove('is-fullscreen');
        document.body.classList.remove('prc-map-lock');

        if (btn) {
            btn.innerHTML = '<i class="bi bi-arrows-fullscreen"></i>';
            btn.title = 'Perbesar peta';
            btn.setAttribute('aria-label', 'Perbesar peta');
        }

        activeCard = null;
        activeMapEl = null;
        activeBtn = null;

        refreshMap(mapEl);
    }

    // Tutup fullscreen dengan tombol Esc
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && activeCard) {
            exitFullscreen();
        }
    });

    function initMap(el) {
        if (!window.L) {
            console.error("[Perencanaan] Leaflet belum dimuat.");
            return;
        }

        var geojsonUrl = el.getAttribute("data-geojson");
        if (!geojsonUrl) return;

        var values = new Map();
        readRows(el).forEach(function (row) {
            var name = rowName(row);
            if (name) values.set(norm(name), rowScore(row));
        });

        var map = L.map(el, {
            scrollWheelZoom: false,
            zoomSnap: 1,
        }).setView([4.7, 96.8], 8);

        L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
            attribution: "&copy; OpenStreetMap",
            maxZoom: 20,
        }).addTo(map);

        fetch(geojsonUrl)
            .then(function (response) {
                if (!response.ok) throw new Error("Gagal memuat GeoJSON");
                return response.json();
            })
            .then(function (geojson) {
                var layer = L.geoJSON(geojson, {
                    style: function (feature) {
                        var nama = feature.properties && feature.properties.nama;
                        return {
                            color: "rgba(255, 255, 255, .9)",
                            weight: 1.2,
                            fillColor: scoreColor(values.get(norm(nama))),
                            fillOpacity: 0.82,
                        };
                    },
                    onEachFeature: function (feature, layerItem) {
                        var nama = (feature.properties && feature.properties.nama) || "-";
                        var value = values.get(norm(nama));
                        var text = isFinite(value) ? fmt1(value) + " poin" : "Tanpa data";

                        layerItem.bindTooltip(
                            "<strong>" + escapeHtml(nama) + "</strong><br>Skor: " + text,
                            { sticky: true }
                        );

                        layerItem.on({
                            mouseover: function (event) {
                                event.target.setStyle({
                                    weight: 2.5,
                                    color: "#0f172a",
                                    fillOpacity: 0.95,
                                });
                                event.target.bringToFront();
                            },
                            mouseout: function (event) {
                                event.target.setStyle({
                                    weight: 1.2,
                                    color: "rgba(255, 255, 255, .9)",
                                    fillOpacity: 0.82,
                                });
                            },
                        });
                    },
                }).addTo(map);

                // Store map reference for expand
                el._prcMap = map;
                el._prcLayer = layer;

                // View awal: fit ke seluruh Aceh lalu zoom-in sedikit (bukan terlalu jauh).
                function applyHomeView() {
                    try {
                        map.invalidateSize();
                        var b = layer.getBounds();
                        var padding = L.point(10, 10);
                        var fitZoom = map.getBoundsZoom(b, false, padding);
                        // Asal fit ~6 pada kartu normal; +1 agar Aceh tampil lebih besar.
                        var target = Math.min(fitZoom + 1, 7);
                        map.setView(b.getCenter(), Math.max(target, 6));
                    } catch (err) {
                        // Bounds kosong: biarkan center default.
                    }
                }

                applyHomeView();
                setTimeout(applyHomeView, 200);
            })
            .catch(function (err) {
                console.error("[Perencanaan] Gagal memuat peta:", err);
            });
    }

    function init() {
        document.querySelectorAll("[data-prc-map]").forEach(initMap);
        initExpandButtons();
    }

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", init);
    } else {
        init();
    }
})();