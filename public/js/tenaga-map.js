function laborMap(data, geoUrl, listUrl) {
    const panel = document.getElementById('tk-map-panel');
    const indicator = document.getElementById('tk-indicator');
    const rank = document.getElementById('tk-rank');
    const link = name => {
        const url = new URL(listUrl);
        url.searchParams.set('wilayah', name);
        return url.href;
    };
    let refresh = () => {};
    function update() {
        const values = Object.entries(data).map(([name, counts]) => [name, counts[indicator.selectedIndex]]);
        rank.replaceChildren();
        values.sort((a,b) => b[1]-a[1]).slice(0,5).forEach(([name,n]) => {
            if (!n) return;
            const row = document.createElement('a');
            row.href = link(name);
            row.className = 'tk-between';
            row.textContent = name;
            const count = document.createElement('b');
            count.textContent = n;
            row.append(count);
            rank.append(row);
        });
        if (!rank.children.length) rank.textContent = 'Belum ada catatan.';
        refresh(Math.max(1,...values.map(v=>v[1])));
    }
    indicator.onchange = update;
    update();
    fetch(geoUrl).then(response => response.json()).then(geo => {
        const map = L.map('tk-map',{attributionControl:false,scrollWheelZoom:false});
        const layer = L.geoJSON(geo, {
            onEachFeature(feature, area) {
                const name = feature.properties.name;
                area.on('click', () => { location.href = link(name); });
            }
        }).addTo(map);
        refresh = max => layer.eachLayer(area => {
            const name = area.feature.properties.name;
            const n = data[name]?.[indicator.selectedIndex] || 0;
            area.setStyle({color:'white',weight:1.4,fillOpacity:1,
                fillColor:n ? 'hsl(173,68%,'+(90-65*n/max)+'%)' : '#dce2e8'});
            area.bindTooltip(name+' · '+n);
        });
        function reset() {
            map.invalidateSize();
            map.fitBounds(layer.getBounds(),{padding:[8,8],maxZoom:10});
        }
        document.getElementById('tk-expand').onclick = event => {
            const full = panel.classList.toggle('expanded');
            event.target.textContent = full ? 'Perkecil peta' : 'Perluas peta';
            reset();
        };
        document.getElementById('tk-reset').onclick = reset;
        update();
        reset();
    }).catch(() => { document.getElementById('tk-map').textContent = 'Peta tidak dapat dimuat.'; });
}
