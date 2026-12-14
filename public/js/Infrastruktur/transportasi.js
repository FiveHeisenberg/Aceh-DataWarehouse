function renderTransport(assets) {
    const el = id => document.getElementById(id);
    const fmt = n => n == null ? '—' : Number(n).toLocaleString('id-ID');
    const add = (parent, tag, value, cls='') => {
        const node = document.createElement(tag);
        node.textContent = value ?? '—';
        node.className = cls;
        parent.append(node);
        return node;
    };
    const distinct = (rows,key) => [...new Set(rows.map(a=>a[key]))].sort();
    const group = (rows,key,label) => rows.filter(a=>a[key]===label);
    const online = a => a.status==='beroperasi';
    const offline = a => ['dalam renovasi','tutup sementara','tidak beroperasi'].includes(a.status);
    const capacity = rows => rows.length && rows.every(a=>a.capacity==null) ? null :
        rows.reduce((total,a)=>total+Number(a.capacity),0);
    const icons = {'terminal bus':'bus-front',pelabuhan:'water',bandara:'airplane',halte:'signpost',pool:'truck',dermaga:'tsunami'};
    const charts = {};
    let visible, inventory;

    function search() {
        const term = el('searchAsset').value.toLowerCase().trim();
        const rows = inventory.filter(a=>[a.name,a.kind,a.region].join(' ').toLowerCase().includes(term));
        const box = el('rows');
        box.replaceChildren();
        if (!rows.length) {
            box.textContent = 'Tidak ada fasilitas yang sesuai.';
            return;
        }
        const table = add(box,'table','');
        const head = table.createTHead().insertRow();
        ['Nama','Wilayah','Jenis','Status','Kondisi','Kapasitas','Dibangun','Renovasi','Anggaran (Rp)'].forEach(h=>add(head,'th',h));
        const body = table.createTBody();
        for (const a of rows) {
            const row = body.insertRow();
            [a.name,a.region,a.kind,a.status,a.kondisi,fmt(a.capacity),a.built,a.maintained,fmt(a.budget)].forEach(v=>add(row,'td',v));
        }
        linkAssetRows(rows);
    }

    function list(rows,label) {
        inventory = rows;
        el('listTitle').textContent = label+' · '+rows.length+' fasilitas';
        el('searchAsset').value = '';
        search();
        el('inventory').showModal();
    }

    function distribution(id,key,labels,colors) {
        const box = el(id);
        box.replaceChildren();
        if (!visible.length) {
            box.textContent = 'Tidak ada fasilitas yang sesuai.';
            return;
        }
        const bar = add(box,'div','','strip');
        [...new Set([...labels,...distinct(visible,key)])].forEach((label,i)=>{
            const rows = group(visible,key,label);
            const share = rows.length*100/visible.length;
            const color = colors[i] || '#6b7685';
            const segment = add(bar,'span',share>=10 ? Math.round(share)+'%' : '');
            segment.style.width = share+'%';
            segment.style.background = color;
            const button = add(box,'button','','key');
            add(button,'i','').style.background = color;
            button.append(label || 'Belum tercatat');
            add(button,'b',rows.length+' · '+Math.round(share)+'%');
            button.disabled = !rows.length;
            button.onclick = ()=>list(rows,label);
        });
    }

    function draw(id,type,labels,datasets) {
        const canvas = el(id);
        charts[id]?.destroy();
        const note = canvas.parentNode.querySelector('p') || add(canvas.parentNode,'p','');
        canvas.hidden = !labels.length || !window.Chart;
        note.textContent = !window.Chart ? 'Grafik gagal dimuat.' : !labels.length ? 'Tidak ada data untuk pilihan ini.' : '';
        if (canvas.hidden) return;
        const capacityLabels = {
            id:'capacityLabels',
            afterDatasetsDraw(chart) {
                const {ctx,chartArea} = chart;
                ctx.save();
                ctx.font = '600 11px system-ui';
                ctx.textAlign = 'center';
                chart.data.datasets.forEach((series,index)=>{
                    ctx.fillStyle = series.backgroundColor;
                    chart.getDatasetMeta(index).data.forEach((bar,i)=>{
                        const value = series.data[i];
                        if (!value || !chart.isDatasetVisible(index)) return;
                        const label = fmt(value);
                        const half = ctx.measureText(label).width/2;
                        const x = Math.min(chartArea.right-half,Math.max(chartArea.left+half,bar.x));
                        ctx.fillText(label,x,bar.y-6);
                    });
                });
                ctx.restore();
            }
        };
        charts[id] = new Chart(canvas,{
            type,data:{labels,datasets},
            plugins:type==='bar' ? [capacityLabels] : [],
            options:{
                responsive:true,maintainAspectRatio:false,animation:false,locale:'id-ID',
                plugins:{legend:{display:datasets.length>1,position:'bottom',labels:{boxWidth:10}}},
                scales:{x:{grid:{display:false}},y:{beginAtZero:true,grace:type==='bar'?'15%':0,ticks:{precision:0},grid:{color:'#edf1f6'}}}
            }
        });
    }

    function render() {
        visible = assets.filter(a=>a.built>=+el('from').value && a.built<=+el('until').value &&
            ['region','kind','kondisi','status'].every(key=>!el(key).value || el(key).value===a[key]));
        const active = visible.filter(online), closed = visible.filter(offline);
        const share = visible.length ? fmt(100*active.length/visible.length)+'%' : '—';
        const headline = el('headline');
        headline.replaceChildren();
        add(headline,'strong',share);
        headline.append(visible.length ? 'fasilitas beroperasi ('+active.length+' dari '+visible.length+')' : 'Tidak ada fasilitas yang sesuai');
        el('priority').textContent = 'Kapasitas tercatat yang tidak tersedia · '+(visible.length ? fmt(capacity(closed)) : '—')+' penumpang';
        const cards = [
            [visible.length,'fasilitas'],[fmt(capacity(visible)),'penumpang · nilai tercatat'],
            [share,active.length+' dari '+visible.length+' fasilitas'],[closed.length,'fasilitas']
        ];
        document.querySelectorAll('#kpis .kpi').forEach((card,i)=>{
            card.querySelector('strong').textContent = visible.length || !i ? cards[i][0] : '—';
            card.querySelector('span').textContent = visible.length ? cards[i][1] : 'Tidak ada catatan';
        });
        const kinds = distinct(visible,'kind');
        el('types').replaceChildren();
        if (!kinds.length) el('types').textContent = 'Tidak ada fasilitas yang sesuai.';
        for (const kind of kinds) {
            const rows = group(visible,'kind',kind);
            const button = add(el('types'),'button','');
            add(button,'i','','bi bi-'+(icons[kind] || 'buildings'));
            button.append(kind);
            add(button,'strong',rows.length);
            button.onclick = ()=>list(rows,kind);
        }
        distribution('conditions','kondisi',['baik','sedang','rusak'],['#548931','#d39129','#942d2d']);
        distribution('operations','status',['beroperasi','tutup sementara','dalam renovasi'],['#548931','#d39129','#428aa7']);
        const regions = distinct(visible,'region').map(label=>{
            const rows = group(closed,'region',label);
            return {label,rows,value:capacity(rows)};
        }).sort((a,b)=>b.value-a.value);
        el('districts').replaceChildren();
        if (!regions.length) el('districts').textContent = 'Tidak ada fasilitas yang sesuai.';
        for (const {label,rows,value} of regions.slice(0,5)) {
            const button = add(el('districts'),'button','','key');
            add(button,'span',label).style.width = '38%';
            const bar = add(button,'i','');
            bar.style.width = 40*value/Math.max(1,regions[0].value)+'%';
            bar.style.background = '#345582';
            add(button,'b',fmt(value));
            button.disabled = !rows.length;
            button.onclick = ()=>list(rows,label);
        }
        draw('capacity','bar',kinds,[active,closed].map((rows,i)=>({
            label:i?'Tidak tersedia':'Tersedia',backgroundColor:i?'#bb5529':'#345582',
            data:kinds.map(k=>capacity(group(rows,'kind',k)))
        })));
        const known = visible.filter(a=>a.maintained!=null);
        const years = known.map(a=>Number(a.maintained));
        const axis = [];
        for (let y=Math.min(...years);y<=Math.max(...years);y++) axis.push(y);
        el('coverage').textContent = 'Tahun renovasi terakhir tercatat pada '+known.length+' dari '+visible.length+' fasilitas.';
        draw('renovations','line',axis,[{label:'Fasilitas',borderColor:'#345582',backgroundColor:'#345582',
            data:axis.map(y=>years.filter(v=>v===y).length)}]);
    }
    el('filters').onchange = event=>{
        if (+el('from').value>+el('until').value) el(event.target.id==='from'?'until':'from').value = event.target.value;
        render();
    };
    el('filters').onreset = ()=>setTimeout(render,0);
    el('closeList').onclick = ()=>el('inventory').close();
    el('searchAsset').oninput = search;
    render();
}
