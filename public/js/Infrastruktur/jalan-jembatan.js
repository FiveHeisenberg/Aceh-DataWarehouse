function renderRoads(assets, regions) {
    const el = id => document.getElementById(id);
    const text = (id, value) => el(id).textContent = value;
    const fmt = n => n == null ? '—' : Number(n).toLocaleString('id-ID', {maximumFractionDigits:2});
    const pct = (n, total) => total ? Math.round(100*n/total)+'%' : '—';
    const sum = (rows, key) => rows.reduce((s,a) => s + Number(a[key]), 0);
    const distinct = (rows, key) => [...new Set(rows.map(a=>a[key]).filter(Boolean))].sort();
    const group = (rows, key, value) => rows.filter(a=>a[key]===value);
    const damaged = a => ['rusak ringan','rusak berat'].includes(a.kondisi);
    const coverage = (rows,key) => pct(rows.filter(a=>a[key]!=null).length,rows.length);
    const conditions = ['baik','sedang','rusak ringan','rusak berat'];
    const colors = ['#548931','#dba23d','#bf552b','#942d2d'];
    const main = assets.filter(a=>a.type!=='pengairan');
    const year = Number(distinct(main,'loaded').at(-1).slice(0,4));
    const cutoff = year-5;
    const years = main.map(a=>Number(a.built)).filter(Boolean);
    const range = (start,end) => Array.from({length:end-start+1},(_,i)=>start+i);
    const charts = {};
    let visible, inventory, metric = 0;

    function table(id, headings, rows) {
        const node = document.createElement('table');
        const header = node.createTHead().insertRow();
        headings.forEach(label=>header.appendChild(document.createElement('th')).textContent=label);
        const body = node.createTBody();
        rows.forEach(values=>{
            const row = body.insertRow();
            values.forEach(value=>row.insertCell().textContent=value ?? '—');
        });
        el(id).replaceChildren(node);
        return body;
    }

    function list(rows, title='Jalan & Jembatan') {
        inventory = rows;
        text('listTitle',title+' · '+rows.length+' catatan');
        el('searchAsset').value = '';
        search();
        el('inventory').showModal();
    }

    function search() {
        const query = el('searchAsset').value.toLowerCase();
        const matches = inventory.filter(a=>[a.name,a.region,a.kind].join(' ').toLowerCase().includes(query));
        if (!matches.length) return text('rows','Tidak ada aset yang sesuai.');
        table('rows',['Nama','Wilayah','Kelompok','Tipe','Panjang','Kondisi','Status','Dibangun','Pemeliharaan','Anggaran (Rp)'],
            matches.map(a=>[a.name,a.region,a.type,a.kind,a.km!=null ? fmt(a.km)+' km' : a.meters!=null ? fmt(a.meters)+' m' : '—',
                a.kondisi,a.status,a.built,a.maintained,fmt(a.budget)]));
        linkAssetRows(matches);
    }

    function rank(id, entries) {
        const peak = Math.max(1,...entries.map(item=>item.value));
        if (!entries.length) return text(id,'Tidak ada catatan yang sesuai.');
        el(id).replaceChildren(...entries.map(({label,value,display,rows})=>{
            const button = document.createElement('button');
            button.className = 'rank';
            button.append(label);
            const bar = button.appendChild(document.createElement('i'));
            bar.style.width = 100*value/peak+'%';
            button.appendChild(document.createElement('b')).textContent = display ?? fmt(value);
            button.disabled = !rows.length;
            button.onclick = ()=>list(rows,label);
            return button;
        }));
    }

    function regional() {
        [...el('metrics').children].forEach((button,i)=>{
            button.setAttribute('aria-pressed',String(metric===i));
            button.onclick = ()=>{metric=i; regional();};
        });
        const districts = regions.filter(r=>!el('region').value || r===el('region').value);
        rank('districts',districts.map(label=>{
            const all = group(visible,'region',label);
            const rows = metric===1 ? group(all,'type','jalan') : metric===2 ? all.filter(damaged) : all;
            const value = [all.length,sum(rows,'km'),rows.length,sum(rows,'budget')][metric];
            const missing = !all.length || (metric===1&&!rows.length) || (metric===3&&!rows.some(a=>a.budget!=null));
            const display = missing ? '—' : metric===3 ? 'Rp '+fmt(value/1e9)+' M' : fmt(value);
            return {label,rows,value,display};
        }).sort((a,b)=>b.value-a.value));
    }

    function plot(id,type,labels,datasets,scales={},plugins={}) {
        const canvas = el(id);
        charts[id]?.destroy();
        let message = canvas.parentElement.querySelector('p');
        if (!message) message = canvas.parentElement.appendChild(document.createElement('p'));
        const empty = !datasets.some(d=>d.data.some(Boolean));
        canvas.hidden = empty || !window.Chart;
        message.textContent = !window.Chart ? 'Grafik gagal dimuat.' : empty ? 'Tidak ada data untuk pilihan ini.' : '';
        if (canvas.hidden) return;
        charts[id] = new Chart(canvas,{type,data:{labels,datasets},options:{
            responsive:true, maintainAspectRatio:false, animation:false, locale:'id-ID',
            scales:{x:{grid:{display:false},...scales.x},y:{beginAtZero:true,grid:{color:'#eef1f5'},...scales.y}},
            plugins:{legend:{display:datasets.length>1,position:'bottom',labels:{boxWidth:10}},...plugins}
        }});
    }

    function graphs(roads,bridges) {
        const km = rows=>sum(rows,'km');
        plot('lengths','bar',conditions,[{label:'Panjang (km)',data:conditions.map(c=>km(group(roads,'kondisi',c))),backgroundColor:'#345582'}]);
        const dates = visible.flatMap(a=>[a.built,a.maintained]).filter(Boolean).map(Number);
        const axis = dates.length ? range(Math.min(...dates),Math.max(...dates)) : [];
        plot('timeline','line',axis,['built','maintained'].map((key,i)=>({
            label:i?'Pemeliharaan terakhir':'Dibangun',data:axis.map(y=>visible.filter(a=>Number(a[key])===y).length),
            borderColor:i?'#4894af':'#345582',borderWidth:2,pointRadius:3
        })),{y:{ticks:{precision:0}}});
        const start = +el('from').value, end = +el('until').value;
        const width = Math.ceil((end-start+1)/4);
        const bins = range(0,3).map(i=>start+i*width).filter(y=>y<=end);
        plot('age','bar',bins.map(y=>width===1?y:y+'–'+Math.min(y+width-1,end)),conditions.map((label,i)=>({
            label,backgroundColor:colors[i],data:bins.map(y=>km(roads.filter(a=>a.kondisi===label && a.built>=y && a.built<y+width)))
        })),{x:{stacked:true},y:{stacked:true}});
        plot('capacity','scatter',undefined,conditions.map((label,i)=>({
            label,backgroundColor:colors[i],pointRadius:5,
            data:group(bridges,'kondisi',label).filter(a=>a.tons!=null && a.built).map(a=>({x:year-a.built,y:Number(a.tons),name:a.name}))
        })),{x:{title:{display:true,text:'Usia (tahun)'},ticks:{precision:0}},y:{title:{display:true,text:'Kapasitas (ton)'}}},
        {tooltip:{callbacks:{label:ctx=>ctx.raw.name+' · '+ctx.raw.x+' tahun · '+fmt(ctx.raw.y)+' ton'}}});
    }

    function repair(rows, roads, bridges) {
        const severe = group(rows,'kondisi','rusak berat');
        el('gaps').replaceChildren(...['Rusak berat tanpa perbaikan','Rusak berat dan sedang diperbaiki'].map((title,i)=>{
            const items = severe.filter(a=>(a.status==='dalam perbaikan')===Boolean(i));
            const button = document.createElement('button');
            button.append(title);
            button.appendChild(document.createElement('strong')).textContent = items.length;
            button.onclick = ()=>list(items,title);
            return button;
        }));
        text('cutoff','Tanpa tahun pemeliharaan atau terakhir dipelihara pada '+cutoff+' atau sebelumnya (n/total).');
        text('missing',roads.filter(a=>!a.maintained).length+' ruas tanpa tahun pemeliharaan. Status pemeliharaannya belum dapat dipastikan.');
        rank('backlog',distinct(roads,'kind').map(label=>{
            const all = group(roads,'kind',label);
            const rows = all.filter(a=>!a.maintained || a.maintained<=cutoff);
            return {label,rows,value:rows.length/all.length,display:rows.length+'/'+all.length};
        }).sort((a,b)=>b.value-a.value));
        const matrix = distinct(bridges,'kind').map(kind=>[kind,...conditions.map(c=>bridges.filter(a=>a.kind===kind && a.kondisi===c).length)]);
        if (!matrix.length) return text('bridgeMatrix','Tidak ada jembatan untuk pilihan ini.');
        const body = table('bridgeMatrix',['Tipe',...conditions],matrix);
        const peak = Math.max(1,...matrix.flatMap(row=>row.slice(1)));
        for (const row of body.rows) {
            for (const cell of [...row.cells].slice(1)) {
                const ratio = Number(cell.textContent)/peak;
                cell.style.backgroundColor = 'rgba(45,75,120,'+(0.05+0.94*ratio)+')';
                if (ratio>.55) cell.style.color='white';
            }
        }
    }

    function render() {
        const filtered = assets.filter(a=>a.built>=+el('from').value && a.built<=+el('until').value &&
            (!el('region').value || a.region===el('region').value) &&
            (!el('condition').value || a.kondisi===el('condition').value) &&
            (!el('status').value || a.status===el('status').value));
        visible = filtered.filter(a=>a.type!=='pengairan');
        const roads = group(visible,'type','jalan'), bridges = group(visible,'type','jembatan');
        const broken = roads.filter(damaged), badBridges = bridges.filter(damaged);
        const total = sum(roads,'km'), damage = sum(broken,'km');
        const headline = el('headline');
        headline.replaceChildren();
        headline.appendChild(document.createElement('strong')).textContent = pct(damage,total);
        headline.append(total ? 'panjang jalan rusak ('+fmt(damage)+' dari '+fmt(total)+' km)' : 'Tidak ada panjang jalan tercatat');
        text('priority',(bridges.length ? 'Jembatan rusak · '+badBridges.length+' dari '+bridges.length+' ('+pct(badBridges.length,bridges.length)+')' :
            'Tidak ada jembatan tercatat')+'　·　Perubahan kondisi belum dapat dihitung tanpa data historis.');
        text('coverage','Tahun pemeliharaan terakhir terisi pada '+coverage(visible,'maintained')+' aset. Setiap aset hanya dihitung sekali per seri.');
        el('summary').replaceChildren(...[visible.length+' aset',distinct(visible,'region').length+' wilayah tercatat','Tahun pembangunan '+el('from').value+'–'+el('until').value].map(label=>{
            const span = document.createElement('span');
            span.textContent = label;
            return span;
        }));
        const cards = [
            ['Jumlah Ruas Jalan',roads.length,broken.length+' ruas rusak',roads,'signpost-split'],
            ['Total Panjang Jalan',total,'km · '+fmt(damage)+' km rusak',roads,'rulers'],
            ['Jumlah Jembatan',bridges.length,badBridges.length+' jembatan rusak',bridges,'diagram-3'],
            ['Total Panjang Jembatan',sum(bridges,'meters'),'meter · '+fmt(sum(badBridges,'meters'))+' m rusak',bridges,'rulers']
        ];
        el('kpis').replaceChildren(...cards.map(([title,value,detail,rows,icon],i)=>{
            const card = document.createElement('section');
            card.className = 'kpi';
            const badge = card.appendChild(document.createElement('i'));
            badge.className = 'bi bi-'+icon;
            badge.style.backgroundColor = ['#e6f5ed','#eaf1fa','#f1ecfa','#e6f5fa'][i];
            card.append(title);
            card.appendChild(document.createElement('strong')).textContent = rows.length ? fmt(value) : '—';
            card.append(rows.length ? detail : 'Tidak ada catatan');
            if (i===1 && roads.length) {
                const note = card.appendChild(document.createElement('span'));
                note.className = 'note';
                note.textContent = 'Tahun pemeliharaan terisi '+coverage(roads,'maintained');
            }
            return card;
        }));
        rank('topRoads',distinct(broken,'region').map(label=>{
            const rows = group(broken,'region',label);
            const value = sum(rows,'km');
            return {label,rows,value,display:fmt(value)+' km'};
        }).sort((a,b)=>b.value-a.value).slice(0,5));
        repair(filtered,roads,bridges);
        regional();
        graphs(roads,bridges);
    }

    for (const y of range(Math.min(...years),Math.max(...years))) {
        el('from').add(new Option(y,y,y===Math.min(...years),y===Math.min(...years)));
        el('until').add(new Option(y,y,y===Math.max(...years),y===Math.max(...years)));
    }
    for (const r of distinct(main,'region')) if (!regions.includes(r)) regions.push(r);
    regions.forEach(r=>el('region').add(new Option(r,r)));
    conditions.forEach(c=>el('condition').add(new Option(c,c)));
    distinct(main,'status').forEach(s=>el('status').add(new Option(s,s)));
    el('filters').onchange = event=>{
        if (+el('from').value>+el('until').value) el(event.target.id==='from'?'until':'from').value=event.target.value;
        render();
    };
    el('filters').onreset = ()=>{metric=0; setTimeout(render,0);};
    el('allAssets').onclick = ()=>list(visible);
    el('searchAsset').oninput = search;
    el('closeList').onclick = ()=>el('inventory').close();
    table('quality',['Sumber','Waktu muat terakhir','Catatan','Tahun pemeliharaan terisi','Anggaran terisi'],
        ['jalan','jembatan','pengairan'].map(type=>{
            const rows = group(assets,'type',type);
            return ['fact_'+type+(type==='pengairan'?' (celah perbaikan)':''),distinct(rows,'loaded').at(-1),rows.length,coverage(rows,'maintained'),coverage(rows,'budget')];
        }));
    render();
}
