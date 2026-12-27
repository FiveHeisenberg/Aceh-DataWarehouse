/**
 * Peta choropleth kab/kota Aceh untuk dashboard Dinas Sosial.
 * Data: array {kode: '11.71', nama: 'Banda Aceh', jumlah: 12, ...}
 * GeoJSON: public/js/Penduduk/aceh-kabupaten.geojson (properti kode & nama Kemendagri).
 */
(function () {
    const PALET = ['#fdf0d5', '#f6c87a', '#e9a23b', '#c27a12', '#8a5203'];

    const normalNama = (n) => String(n || '').replace(/^(Kabupaten|Kab\.|Kota)\s+/i, '').trim().toLowerCase();
    const normalKode = (k) => String(k || '').replace(/\./g, '');
    const angka = (v, desimal = 0) => Number(v || 0).toLocaleString('id-ID', { maximumFractionDigits: desimal });

    async function renderPetaDinsos(elementId, data, opsi = {}) {
        const el = document.getElementById(elementId);
        if (!el || typeof L === 'undefined') return;

        const label = opsi.label || 'Jumlah';
        const satuan = opsi.satuan || '';
        const desimal = opsi.desimal || 0;
        const tooltipExtra = opsi.tooltip || (() => '');

        const byKode = new Map();
        const byNama = new Map();
        data.forEach((d) => {
            if (d.kode) byKode.set(normalKode(d.kode), d);
            byNama.set(normalNama(d.nama), d);
        });
        const cari = (p) => byKode.get(normalKode(p.kode)) || byNama.get(normalNama(p.nama));

        const maks = Math.max(0, ...data.map((d) => Number(d.jumlah || 0)));
        const warna = (v) => {
            if (!v || maks === 0) return '#e5e7eb';
            const i = Math.min(PALET.length - 1, Math.floor((v / maks) * PALET.length - 1e-9));
            return PALET[i];
        };

        const map = L.map(el, { scrollWheelZoom: false, zoomControl: true, attributionControl: false });
        const geojson = await fetch(el.dataset.geojson).then((r) => {
            if (!r.ok) throw new Error('GeoJSON gagal dimuat');
            return r.json();
        });

        const layer = L.geoJSON(geojson, {
            style: (f) => {
                const d = cari(f.properties || {});
                return { color: '#ffffff', weight: 1.2, fillColor: warna(Number(d?.jumlah || 0)), fillOpacity: 0.9 };
            },
            onEachFeature: (f, lyr) => {
                const d = cari(f.properties || {});
                const nama = f.properties?.nama || '-';
                lyr.bindTooltip(
                    `<strong>${nama}</strong><br>${label}: ${d ? angka(d.jumlah, desimal) : 'belum ada data'}${satuan}` +
                    (d ? tooltipExtra(d) : ''),
                    { sticky: true }
                );
                lyr.on({
                    mouseover: (e) => e.target.setStyle({ weight: 2.5, color: '#111827' }),
                    mouseout: (e) => layer.resetStyle(e.target),
                });
            },
        }).addTo(map);
        map.fitBounds(layer.getBounds(), { padding: [10, 10] });

        // legenda
        const legenda = L.control({ position: 'bottomleft' });
        legenda.onAdd = () => {
            const div = L.DomUtil.create('div', 'bg-white p-2 rounded shadow-sm small');
            const langkah = PALET.map((c, i) => {
                const a = (maks * i) / PALET.length, b = (maks * (i + 1)) / PALET.length;
                return `<div><span style="display:inline-block;width:14px;height:10px;background:${c};margin-right:6px"></span>${angka(a, desimal)} - ${angka(b, desimal)}</div>`;
            }).join('');
            div.innerHTML = `<strong>${label}</strong>${langkah}<div><span style="display:inline-block;width:14px;height:10px;background:#e5e7eb;margin-right:6px"></span>Belum ada data</div>`;
            return div;
        };
        legenda.addTo(map);
    }

    window.renderPetaDinsos = renderPetaDinsos;
    window.formatAngkaDinsos = angka;
})();
