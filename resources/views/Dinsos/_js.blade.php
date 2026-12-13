{{-- Library + helper JS bersama. Ditulis inline supaya tidak tergantung file JS lama yang ter-cache. --}}
<script src="https://cdn.jsdelivr.net/npm/apexcharts@3.54.1/dist/apexcharts.min.js"></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(function () {
    const angka = (v, d = 0) => Number(v || 0).toLocaleString('id-ID', { maximumFractionDigits: d });
    const rupiah = (v) => 'Rp ' + angka(v);
    const rupiahRingkas = (v) => {
        v = Number(v) || 0;
        const f = (x) => x.toLocaleString('id-ID', { maximumFractionDigits: 1 });
        if (Math.abs(v) >= 1e12) return 'Rp ' + f(v / 1e12) + ' T';
        if (Math.abs(v) >= 1e9) return 'Rp ' + f(v / 1e9) + ' M';
        if (Math.abs(v) >= 1e6) return 'Rp ' + f(v / 1e6) + ' jt';
        return rupiah(v);
    };

    // Palet resmi dashboard (navy-teal-emas) dan warna status
    const PALET = ['#0a4b78', '#0f766e', '#d4a017', '#2563eb', '#dc2626', '#7c3aed', '#0891b2', '#65a30d', '#db2777', '#ea580c'];
    const STATUS = { Disalurkan: '#16a34a', Valid: '#2563eb', Pending: '#f59e0b', Gagal: '#dc2626' };

    if (typeof ApexCharts !== 'undefined') {
        window.Apex = {
            chart: { fontFamily: 'inherit', toolbar: { show: false }, animations: { speed: 500 } },
            grid: { borderColor: '#eef2f7', strokeDashArray: 4 },
            dataLabels: { style: { fontWeight: 600 } },
            tooltip: { theme: 'light' },
            legend: { fontSize: '12px', markers: { radius: 12 } },
            noData: { text: 'Belum ada data untuk pilihan ini', style: { color: '#64748b' } },
        };
    }

    // Peta choropleth kab/kota Aceh. data: [{kode:'11.71', nama:'Kota Banda Aceh', jumlah: 12, ...}]
    const SKALA = ['#fef3c7', '#fcd34d', '#f59e0b', '#dc2626', '#7f1d1d'];
    const KOSONG = '#cbd5e1';
    const normalNama = (n) => String(n || '').replace(/^(Kabupaten|Kab\.|Kota)\s+/i, '').trim().toLowerCase();
    const normalKode = (k) => String(k || '').replace(/\./g, '');

    async function peta(elementId, data, opsi = {}) {
        const el = document.getElementById(elementId);
        if (!el) return;
        if (typeof L === 'undefined') { el.innerHTML = '<div class="p-4 text-muted small">Library peta (Leaflet) gagal dimuat. Periksa koneksi internet.</div>'; return; }
        const label = opsi.label || 'Jumlah', satuan = opsi.satuan || '', desimal = opsi.desimal || 0;
        const skala = opsi.skala || SKALA;
        const baris = opsi.tooltip || (() => '');

        const byKode = new Map(), byNama = new Map();
        data.forEach((d) => { if (d.kode) byKode.set(normalKode(d.kode), d); byNama.set(normalNama(d.nama), d); });
        const cari = (p) => byKode.get(normalKode(p.kode)) || byNama.get(normalNama(p.nama));

        const nilai = data.map((d) => Number(d.jumlah || 0)).filter((v) => v > 0);
        const maks = Math.max(0, ...nilai);
        // titik awal skala = nilai terendah bila datanya cukup banyak, selain itu 0
        const min = nilai.length >= 5 ? Math.min(...nilai) : 0;
        const rentang = maks - min;
        const warna = (v) => {
            if (!v || maks === 0) return KOSONG;
            const r = rentang > 0 ? (v - min) / rentang : 1;
            return skala[Math.min(skala.length - 1, Math.floor(r * skala.length))];
        };

        const map = L.map(el, { scrollWheelZoom: false });
        L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
            attribution: 'Tiles &copy; Esri', maxZoom: 19,
        }).addTo(map);

        let geojson;
        try {
            const r = await fetch(el.dataset.geojson);
            if (!r.ok) throw new Error(r.status);
            geojson = await r.json();
        } catch (e) {
            el.insertAdjacentHTML('beforeend', '<div class="p-3 text-danger small" style="position:relative;z-index:500">GeoJSON wilayah gagal dimuat.</div>');
            return;
        }

        const layer = L.geoJSON(geojson, {
            style: (f) => {
                const d = cari(f.properties || {});
                return { color: '#ffffff', weight: 1.4, fillColor: warna(Number(d?.jumlah || 0)), fillOpacity: 0.85 };
            },
            onEachFeature: (f, lyr) => {
                const d = cari(f.properties || {});
                const nama = d?.nama || f.properties?.nama || '-';
                lyr.bindTooltip(
                    `<div class="rs-popup"><div class="rs-popup-title">${nama}</div><table>` +
                    `<tr><th>${label}</th><td>${d ? angka(d.jumlah, desimal) + satuan : 'Belum ada data'}</td></tr>` +
                    (d ? baris(d) : '') + '</table></div>', { sticky: true });
                lyr.on({
                    mouseover: (e) => { e.target.setStyle({ weight: 3, color: '#0f172a', fillOpacity: 0.95 }); e.target.bringToFront(); },
                    mouseout: (e) => layer.resetStyle(e.target),
                });
            },
        }).addTo(map);
        map.fitBounds(layer.getBounds(), { padding: [12, 12] });

        const legenda = L.control({ position: 'bottomright' });
        legenda.onAdd = () => {
            const div = L.DomUtil.create('div', 'rs-map-legend');
            const langkah = rentang / skala.length;
            const item = skala.map((w, i) => {
                const a = min + langkah * i, b = i === skala.length - 1 ? maks : min + langkah * (i + 1);
                return `<div class="rs-map-legend-item"><span class="rs-dot" style="background:${w}"></span>${angka(a, desimal)} – ${angka(b, desimal)}${satuan}</div>`;
            }).join('');
            div.innerHTML = `<div class="rs-map-legend-title">${label}</div>${item}` +
                `<div class="rs-map-legend-item"><span class="rs-dot" style="background:${KOSONG}"></span>Belum ada data</div>`;
            return div;
        };
        legenda.addTo(map);
    }

    // Membuat grafik dengan aman: bila ApexCharts gagal dimuat, tampilkan pesan.
    function grafik(selector, opsi) {
        const el = document.querySelector(selector);
        if (!el) return;
        if (typeof ApexCharts === 'undefined') { el.innerHTML = '<div class="p-4 text-muted small">Library grafik (ApexCharts) gagal dimuat. Periksa koneksi internet.</div>'; return; }
        try { new ApexCharts(el, opsi).render(); }
        catch (e) { console.error(e); el.innerHTML = '<div class="p-4 text-danger small">Grafik gagal ditampilkan: ' + e.message + '</div>'; }
    }

    window.DS = { angka, rupiah, rupiahRingkas, PALET, STATUS, peta, grafik,
        pendek: (n) => String(n || '').replace(/^(Kabupaten|Kota)\s+/, '') };
})();
</script>
