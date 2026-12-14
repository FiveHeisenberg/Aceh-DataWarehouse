function renderInfrastructure(assets) {
    const el = id => document.getElementById(id);
    const html = (id, value) => el(id).innerHTML = value;
    const escape = value => {
        const node = document.createElement('span');
        node.textContent = value ?? '—';
        return node.innerHTML.replaceAll('"', '&quot;');
    };
    const number = n => n == null ? '—' : n.toLocaleString('id-ID', { maximumFractionDigits: 2 });
    const percent = (n, total) => total ? Math.round(n * 100 / total) + '%' : '—';
    const money = n => n == null ? '—' : 'Rp ' + number(n / 1e9) + ' M';
    const sum = (rows, key) => {
        const known = rows.filter(a => a[key] != null);
        return known.length ? known.reduce((s, a) => s + Number(a[key]), 0) : null;
    };
    const damaged = a => ['rusak ringan', 'rusak berat', 'rusak'].includes(a.kondisi);
    const count = rows => rows.filter(damaged).length;
    const rate = rows => percent(count(rows), rows.length);
    const types = ['jalan', 'jembatan', 'perumahan', 'pengairan', 'transportasi'];
    const names = ['Jalan', 'Jembatan', 'Perumahan', 'Pengairan', 'Transportasi'];
    const colors = ['#345582','#4894af','#8b64ac','#ce8a32','#639546'];
    const conditions = ['baik', 'sedang', 'rusak ringan', 'rusak berat'];
    const palette = ['#548931','#dba23d','#bf552b','#942d2d'];
    const table = (labels, rows) => '<table><thead><tr>' + labels.map(l => '<th>'+l+'</th>').join('') +
        '</tr></thead><tbody>' + rows.map(row => '<tr>'+row.map(v => '<td>'+v+'</td>').join('')+'</tr>').join('') + '</tbody></table>';
    const legend = (labels, shades) => '<div class="legend">' + labels.map((l,i) =>
        `<span><i style="background:${shades[i]}"></i>${l}</span>`).join('') + '</div>';
    const subset = (rows, type) => rows.filter(a => !type || a.type === type);
    const byRegion = (rows, region) => rows.filter(a => !region || a.region === region);
    const years = assets.map(a => Number(a.built)).filter(Boolean);
    const min = Math.min(...years), max = Math.max(...years);
    const range = (a,b) => Array.from({length:b-a+1}, (_,i) => a+i);
    const regions = [...new Set(assets.map(a => a.region))].sort();
    let filtered, inventory, map, shapes, category = '', metric = 0;
    for (const y of range(min,max)) {
        el('from').add(new Option(y,y,y===min,y===min));
        el('until').add(new Option(y,y,y===max,y===max));
    }
    for (const c of [...new Set(assets.map(a => a.kondisi).filter(Boolean))].sort()) {
        el('condition').add(new Option(c,c));
    }
    function regionOptions() {
        const selected = el('region').value;
        el('region').length = 1;
        regions.forEach(r => el('region').add(new Option(r,r,false,r===selected)));
    }
    regionOptions();

    function bars(id, groups, labels, shades) {
        html(id, groups.map(type => {
            const rows = subset(filtered,type);
            const segments = labels.map((label,i) => {
                const n = rows.filter(a => a.kondisi === label).length;
                return `<i title="${label} · ${n}" style="width:${100*n/(rows.length||1)}%;background:${shades[i]}"></i>`;
            });
            return `<div class="barrow">${names[types.indexOf(type)]}<div class="bar">${segments.join('')}</div>${rate(rows)}</div>`;
        }).join('') + legend(labels,shades));
    }

    function columns(id, groups, labels, shades, field) {
        const peak = Math.max(1,...groups.map(g => g.rows.length));
        const stacks = groups.map(({label,rows}) => {
            const parts = labels.map((l,i) => {
                const n = rows.filter(a => a[field] === l).length;
                return `<i title="${label} · ${l} · ${n}" style="background:${shades[i]};height:${n*92/peak}%"></i>`;
            });
            return `<div class="column"><b>${rows.length}</b>${parts.reverse().join('')}<span>${label}</span></div>`;
        });
        html(id, '<div class="columns">'+stacks.join('')+'</div>'+legend(field==='type'?names:labels,shades));
    }

    function render() {
        const from = +el('from').value, until = +el('until').value;
        const condition = el('condition').value, selected = el('region').value;
        filtered = byRegion(assets, selected).filter(a => a.built >= from && a.built <= until && (!condition || a.kondisi === condition));
        const roads = subset(filtered,'jalan');
        const km = sum(roads,'km'), broken = sum(roads.filter(damaged),'km') ?? 0;
        html('headline', km ? `<strong>${percent(broken,km)}</strong> panjang jalan berkondisi rusak (${number(broken)} dari ${number(km)} km)` :
            '<strong>—</strong> Tidak ada panjang jalan tercatat untuk filter ini');
        const districts = regions.filter(r => !selected || r===selected).map(r => {
            const rows = byRegion(filtered,r);
            return { r, rows, ratio: count(rows)/(rows.length||1) };
        }).sort((a,b) => b.ratio-a.ratio || b.rows.length-a.rows.length);
        const leaders = districts.filter(d => d.rows.length>=3).slice(0,5);
        el('priority').textContent = leaders.length ? 'Wilayah dengan persentase aset rusak tertinggi (min. 3 aset) · '+leaders[0].r+' · '+rate(leaders[0].rows) :
            'Belum ada wilayah dengan minimal tiga aset pada pilihan ini.';
        html('summary', `<span>${filtered.length} aset dan proyek</span><span>${districts.filter(d=>d.rows.length).length} wilayah tercatat</span><span>Tahun ${from}–${until}</span><span>Anggaran tercatat · ${money(sum(filtered,'budget'))}</span>`);
        html('ranking', leaders.map(({r,rows,ratio}) => `<button data-list="${escape(r)}">${escape(r)}<span class="bar"><i style="background:#345582;width:${ratio*100}%"></i></span>${rate(rows)}</button>`).join('') || 'Data belum cukup.');
        const icons = ['signpost-split','diagram-3','houses','droplet','bus-front'];
        const titles = ['Ruas Jalan','Jembatan','Proyek Perumahan','Aset Pengairan','Fasilitas Transportasi'];
        html('kpis', types.map((t,i) => {
            const rows = subset(filtered,t);
            const coverage = percent(rows.filter(a => a.maintained != null).length,rows.length);
            const detail = t==='perumahan' ? rows.filter(a=>a.status==='selesai').length+' selesai'
                : t==='jalan' ? percent(broken,km)+' panjang rusak' : rate(rows)+' rusak';
            return `<section class="kpi"><i class="bi bi-${icons[i]}" style="color:${colors[i]};background:${colors[i]}18"></i>
                ${titles[i]}<strong>${rows.length}</strong>${rows.length ? detail : 'Tidak ada catatan'}<br>
                ${i===0 && rows.length ? '<span class="note">Tahun pemeliharaan terisi '+coverage+'</span>' : ''}
                <button data-list="" data-type="${t}">Lihat aset ›</button></section>`;
        }).join(''));
        bars('four',['jalan','jembatan','pengairan'],conditions,palette);
        bars('three',['perumahan','transportasi'],['baik','sedang','rusak'],[palette[0],palette[1],palette[3]]);
        const maintained = filtered.filter(a => ['jalan','jembatan','pengairan'].includes(a.type));
        const year = Number(assets.map(a => a.loaded).sort().at(-1).slice(0,4));
        html('current',table(['Indikator','Nilai'],[
            ...types.map((t,i) => [names[i]+' rusak (aset)',rate(subset(filtered,t))]),
            ['Pemeliharaan terakhir > 5 tahun',maintained.filter(a=>a.maintained && year-a.maintained>5).length],
            ['Tahun pemeliharaan kosong',maintained.filter(a=>!a.maintained).length],
            ['Anggaran tercatat',money(sum(filtered,'budget'))]
        ])+'<p>Pemeliharaan mencakup jalan, jembatan dan pengairan hingga tahun muat '+year+'. M = miliar.</p>');
        const step = Math.ceil((until-from+1)/4);
        columns('ages',range(0,3).map(i=>from+i*step).filter(y=>y<=until).map(y=>({
            label:y+'–'+Math.min(until,y+step-1), rows:maintained.filter(a=>a.built>=y && a.built<y+step)
        })),conditions,palette,'kondisi');
        columns('years',range(from,until).map(y=>({label:y,rows:filtered.filter(a=>+a.built===y)})),types,colors,'type');
        html('matrix',table(['Wilayah',...names],districts.map(({r,rows})=>[escape(r),...types.map(t=>{
            const group = subset(rows,t);
            if (!group.length) return '<div class="empty">—</div>';
            const ratio = count(group)/group.length;
            return `<button data-list="${escape(r)}" data-type="${t}" style="background:rgba(158,40,34,${0.05+ratio*.88});color:${ratio>.6?'white':'#182232'}">${group.length} · ${rate(group)}</button>`;
        })])));
        paintMap();
    }

    function showRows() {
        const term = el('searchAsset').value.toLowerCase();
        const matches = inventory.filter(a => [a.name,a.region].join(' ').toLowerCase().includes(term));
        html('rows',matches.length ? table(['Aset','Kelompok','Wilayah','Tahun','Kondisi','Status','Anggaran (Rp)'],
            matches.map(a=>[escape(a.name),names[types.indexOf(a.type)],escape(a.region),escape(a.built),escape(a.kondisi),escape(a.status),a.budget==null?'—':number(+a.budget)])) :
            'Tidak ada aset yang sesuai.');
        linkAssetRows(matches);
    }
    function openList(region,type) {
        inventory = byRegion(subset(filtered,type),region);
        el('listTitle').textContent = [region || el('region').value || 'Semua wilayah',names[types.indexOf(type)] || 'Semua kelompok',inventory.length+' catatan'].join(' · ');
        el('searchAsset').value = '';
        showRows();
        el('inventory').showModal();
    }
    el('searchAsset').oninput = showRows;
    el('closeList').onclick = () => el('inventory').close();
    el('infra').addEventListener('click',event=>{
        const button = event.target.closest('[data-list]');
        if (button) openList(button.dataset.list,button.dataset.type);
    });
    el('openList').onclick = () => browseAssets(category || 'overview');
    el('filters').onchange = event => {
        if (+el('from').value > +el('until').value) {
            el(event.target.id==='from'?'until':'from').value = event.target.value;
        }
        render();
    };
    el('filters').onreset = () => {
        category = '';
        metric = 0;
        setTimeout(()=>{render(); fitMap();},0);
    };
    html('quality',table(['Sumber','Waktu muat terakhir','Catatan','Anggaran terisi','Tahun pemeliharaan / renovasi terisi'],
        types.map(t=>{
            const rows = subset(assets,t);
            return ['fact_'+t,escape(rows.map(a=>a.loaded).sort().at(-1)),rows.length,
                percent(rows.filter(a=>a.budget!=null).length,rows.length),
                t==='perumahan'?'Tidak berlaku':percent(rows.filter(a=>a.maintained!=null).length,rows.length)];
        })));

    const metrics = ['% aset rusak','Aset rusak','Jumlah aset','Anggaran tercatat'];
    function tabs(id,labels,index,change) {
        el(id).replaceChildren(...labels.map((label,i)=>{
            const button = document.createElement('button');
            button.textContent = label;
            button.setAttribute('aria-pressed',String(i===index));
            button.onclick = () => {change(i); paintMap(); el(id).children[i].focus();};
            return button;
        }));
    }
    function paintMap() {
        tabs('categories',['Semua',...names],types.indexOf(category)+1,i=>category=types[i-1]||'');
        tabs('metrics',metrics,metric,i=>metric=i);
        if (!shapes) return;
        const rows = subset(filtered,category);
        const values = new Map(regions.map(r=>{
            const group = byRegion(rows,r);
            return [r,group.length ? [100*count(group)/group.length,count(group),group.length,sum(group,'budget')][metric] : null];
        }));
        const peak = Math.max(0,...values.values());
        const format = n => metric===3 ? money(n) : number(n)+(metric===0?'%':'');
        shapes.eachLayer(layer=>{
            const r = layer.feature.properties.name;
            const n = values.get(r);
            const color = n==null ? '#d6dce2' : 'hsl(173 61% '+(89-66*n/(peak||1))+'%)';
            layer.setStyle({fillColor:color,fillOpacity:1,color:'white',weight:1});
            layer.unbindTooltip().bindTooltip(escape(r)+' · '+(n==null?'Tidak ada data':metrics[metric]+' '+format(n)));
        });
        html('scale',metrics[metric]+'　0 <i></i> '+format(peak)+'　Abu-abu · Tidak ada data. Klik wilayah untuk melihat aset.');
    }
    function fitMap() {
        if (shapes) map.invalidateSize().fitBounds(shapes.getBounds(),{padding:[10,10]});
    }
    el('expand').onclick = () => {
        const expanded = el('mapPanel').classList.toggle('expanded');
        el('expand').textContent = expanded?'Perkecil peta':'Perluas peta';
        fitMap();
    };
    render();
    fetch(el('map').dataset.url).then(response=>response.json()).then(geo=>{
        for (const feature of geo.features) {
            const region = feature.properties.name;
            if (!regions.includes(region)) regions.push(region);
        }
        regions.sort();
        regionOptions();
        render();
        map = L.map('map',{scrollWheelZoom:false,zoomSnap:0.1});
        shapes = L.geoJSON(geo,{onEachFeature:(feature,layer)=>{
            layer.on('click',()=>openList(feature.properties.name,category));
        }}).addTo(map);
        const reset = L.control({position:'topleft'});
        reset.onAdd = () => {
            const button = L.DomUtil.create('button');
            button.textContent = 'Atur ulang peta';
            L.DomEvent.disableClickPropagation(button);
            button.onclick = fitMap;
            return button;
        };
        reset.addTo(map);
        fitMap();
        paintMap();
    }).catch(()=>{
        el('map').textContent = 'Peta gagal dimuat. Gunakan tabel wilayah di bawah.';
        el('expand').disabled = true;
    });
}
