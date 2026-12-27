function renderIrrigation(assets) {
    const el = id => document.getElementById(id);
    const fmt = n => n == null ? '—' : Number(n).toLocaleString('id-ID',{maximumFractionDigits:2});
    const add = (parent,tag,text,cls='') => {
        const node = document.createElement(tag);
        node.textContent = text ?? '—';
        node.className = cls;
        parent.append(node);
        return node;
    };
    const known = (rows,key) => rows.filter(a=>a[key]!=null);
    function sum(rows,key) {
        const records = known(rows,key);
        if (rows.length && !records.length) return null;
        return records.reduce((s,a)=>s+Number(a[key]),0);
    }
    const offline = a => ['tidak beroperasi','dalam perbaikan'].includes(a.status);
    const groups = (rows,key) => [...new Set(rows.map(a=>a[key]))].map(label=>({
        label,rows:rows.filter(a=>a[key]===label)
    }));
    const conditions = ['baik','sedang','rusak ringan','rusak berat'];
    const palette = ['#548931','#d39129','#bf552b','#942d2d'];
    const year = Number(assets.map(a=>a.loaded).sort().at(-1).slice(0,4));
    const cutoff = year-5;
    const dates = assets.map(a=>Number(a.built)).filter(Boolean);
    const first = Math.min(...dates), last = Math.max(...dates);
    let visible, inventory, chart;

    function search() {
        const query = el('searchAsset').value.trim().toLowerCase();
        const matches = inventory.filter(a=>[a.name,a.region,a.kind].join(' ').toLowerCase().includes(query));
        el('rows').replaceChildren();
        if (!matches.length) {
            el('rows').textContent = 'Tidak ada aset yang sesuai.';
            return;
        }
        const table = add(el('rows'),'table','');
        const head = table.createTHead().insertRow();
        ['Nama','Wilayah','Jenis','Kondisi','Status','Layanan (ha)','Saluran (km)','Dibangun','Pemeliharaan','Anggaran (Rp)']
            .forEach(title=>add(head,'th',title));
        const body = table.createTBody();
        for (const a of matches) {
            const tr = body.insertRow();
            [a.name,a.region,a.kind,a.kondisi,a.status,fmt(a.hectares),fmt(a.channel_km),a.built,a.maintained,fmt(a.budget)]
                .forEach(value=>add(tr,'td',value));
        }
        linkAssetRows(matches);
    }

    function list(rows,label) {
        inventory = rows;
        el('listTitle').textContent = label+' · '+rows.length+' aset';
        el('searchAsset').value = '';
        search();
        el('inventory').showModal();
    }

    function rank(id,items,limit=items.length) {
        const box = el(id);
        box.replaceChildren();
        if (!items.length) box.textContent = 'Tidak ada aset yang sesuai.';
        const peak = Math.max(1,...items.map(item=>item.value));
        items.sort((a,b)=>b.value-a.value).slice(0,limit).forEach(({label,rows,value,display})=>{
            const button = add(box,'button','','rank');
            add(button,'span',label);
            add(add(button,'div',''),'i','').style.width = 100*value/peak+'%';
            add(button,'b',display ?? fmt(value));
            button.disabled = !rows.length;
            button.onclick = ()=>list(rows,label);
        });
    }

    function distribution(id,key,labels,colors) {
        const box = el(id);
        box.replaceChildren();
        if (!visible.length) {
            box.textContent = 'Tidak ada aset yang sesuai.';
            return;
        }
        const bar = add(box,'div','','segments');
        const categories = new Set([...labels,...visible.map(a=>a[key])]);
        [...categories].forEach((label,i)=>{
            const rows = visible.filter(a=>a[key]===label);
            const share = 100*rows.length/visible.length;
            const color = colors[i] || '#728299';
            const segment = add(bar,'span',share>=10 ? Math.round(share)+'%' : '');
            segment.style.width = share+'%';
            segment.style.background = color;
            segment.title = (label || 'Belum tercatat')+' · '+fmt(share)+'%';
            const button = add(box,'button','','key');
            add(button,'i','').style.background = color;
            button.append(label || 'Belum tercatat');
            add(button,'b',rows.length+' · '+Math.round(share)+'%');
            button.disabled = !rows.length;
            button.onclick = ()=>list(rows,label);
        });
    }

    function ageChart() {
        chart?.destroy();
        const canvas = el('ages');
        const note = canvas.parentNode.querySelector('p') || add(canvas.parentNode,'p','');
        canvas.hidden = !window.Chart || !visible.length;
        note.textContent = !window.Chart ? 'Grafik gagal dimuat.' : !visible.length ? 'Tidak ada aset yang sesuai.' : '';
        if (canvas.hidden) return;
        const start = +el('from').value, end = +el('until').value;
        const step = Math.ceil((end-start+1)/4);
        const bins = [];
        for (let y=start;y<=end;y+=step) bins.push({start:y,end:Math.min(end,y+step-1)});
        chart = new Chart(canvas,{
            type:'bar',
            data:{
                labels:bins.map(b=>b.start===b.end ? b.start : b.start+'–'+b.end),
                datasets:conditions.map((label,i)=>({
                    label,backgroundColor:palette[i],
                    data:bins.map(b=>visible.filter(a=>a.kondisi===label && a.built>=b.start && a.built<=b.end).length)
                }))
            },
            options:{
                responsive:true,maintainAspectRatio:false,animation:false,
                plugins:{legend:{position:'bottom',labels:{boxWidth:10}}},
                scales:{x:{stacked:true,grid:{display:false}},y:{stacked:true,beginAtZero:true,ticks:{precision:0}}}
            }
        });
    }

    function render() {
        visible = assets.filter(a=>a.built>=+el('from').value && a.built<=+el('until').value &&
            ['region','kind','kondisi','status'].every(key=>!el(key).value || a[key]===el(key).value));
        const active = visible.filter(a=>a.status==='beroperasi').length;
        const affected = visible.filter(offline);
        const overdue = visible.filter(a=>a.maintained!=null && a.maintained<cutoff);
        const area = visible.length ? sum(affected,'hectares') : null;
        const share = visible.length ? fmt(100*active/visible.length)+'%' : '—';
        const headline = el('headline');
        headline.replaceChildren();
        add(headline,'strong',share);
        headline.append(visible.length ? 'aset berstatus beroperasi ('+active+' dari '+visible.length+')' : 'Tidak ada aset yang sesuai');
        el('priority').textContent = 'Luas layanan terganggu · '+fmt(area)+' ha';
        el('summary').replaceChildren();
        const regions = groups(visible,'region');
        [visible.length+' aset',regions.length+' wilayah tercatat','Tahun pembangunan '+el('from').value+'–'+el('until').value]
            .forEach(label=>add(el('summary'),'span',label));

        const cards = [
            [visible.length,'aset'],
            [fmt(sum(visible,'hectares')),'hektare (ha)'],
            [fmt(sum(visible,'channel_km')),'km · '+known(visible,'channel_km').length+' aset dengan data panjang'],
            [share,active+' dari '+visible.length+' aset']
        ];
        document.querySelectorAll('#kpis .kpi:not(.pending)').forEach((card,i)=>{
            card.querySelector('strong').textContent = visible.length || i===0 ? cards[i][0] : '—';
            card.querySelector('span').textContent = visible.length ? cards[i][1] : 'Tidak ada catatan';
        });

        const types = groups(visible,'kind');
        rank('types',types.map(item=>({...item,value:item.rows.length})));
        distribution('conditions','kondisi',conditions,palette);
        distribution('operations','status',['beroperasi','dalam perbaikan','tidak beroperasi'],[palette[0],palette[1],palette[3]]);
        el('affected').querySelector('strong').textContent = fmt(area)+' ha';
        el('affected').onclick = ()=>list(affected,'Layanan terganggu');
        el('overdue').querySelector('strong').textContent = visible.length ? overdue.length : '—';
        el('overdue').onclick = ()=>list(overdue,'Pemeliharaan terakhir > 5 tahun');
        rank('districts',regions.map(({label,rows})=>{
            const items = rows.filter(offline);
            const value = sum(items,'hectares');
            return {label,rows:items,value,display:fmt(value)+' ha'};
        }),5);
        ageChart();

        el('cutoff').textContent = 'Tahun pemeliharaan kosong atau terakhir dipelihara pada '+cutoff+' atau sebelumnya (jumlah/total).';
        rank('backlog',types.map(({label,rows})=>{
            const items = rows.filter(a=>a.maintained==null || a.maintained<=cutoff);
            return {label,rows:items,value:items.length/rows.length,display:items.length+'/'+rows.length};
        }));
        const missing = visible.filter(a=>a.maintained==null).length;
        el('missing').textContent = missing+' aset tanpa tahun pemeliharaan perlu verifikasi. Indikator > 5 tahun hanya mencakup tahun tercatat sebelum '+cutoff+'.';
    }

    for (let y=first;y<=last;y++) {
        el('from').add(new Option(y,y,y===first,y===first));
        el('until').add(new Option(y,y,y===last,y===last));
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
